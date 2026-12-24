<?php

namespace App\Support;

use App\Models\FinishedGoodStock;
use App\Models\MaterialStock;
use App\Models\Production;
use App\Models\ProductionItem;
use App\Models\ProductionReport;
use App\Models\ProductionStockReduction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionFlow
{
    /**
     * Mengambil komposisi bahan dari produksi selesai terakhir untuk stok barang jadi tertentu.
     *
     * @return array<int, array{material_stock_id: int, quantity_per_unit: int}>
     */
    public static function referenceItemsForFinishedGoodStock(int|FinishedGoodStock $stock): array
    {
        $stockId = $stock instanceof FinishedGoodStock ? $stock->id : $stock;

        $production = Production::query()
            ->where('finished_good_stock_id', $stockId)
            ->where('status', Production::STATUS_COMPLETED)
            ->with(['items.materialStock.material.unit'])
            ->latest('produced_at')
            ->first();

        if (! $production || $production->items->isEmpty()) {
            return [];
        }

        return $production->items
            ->map(fn (ProductionItem $item): array => [
                'material_stock_id' => $item->material_stock_id,
                'quantity_per_unit' => $item->quantity_per_unit,
            ])
            ->all();
    }

    /**
     * Menyimpan daftar bahan rencana produksi dan memvalidasi ketersediaan stok.
     *
     * @param  array<int, array{material_stock_id: int|string, quantity_per_unit: int|string}>  $items
     */
    public static function attachPlannedItems(Production $production, array $items): void
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu bahan harus dipilih untuk produksi.',
            ]);
        }

        $productionQuantity = max(1, (int) $production->quantity);

        MaterialStockAvailability::validate($items, $productionQuantity);

        DB::transaction(function () use ($production, $items, $productionQuantity): void {
            $production->items()->delete();

            $stockIds = collect($items)->pluck('material_stock_id')->map(fn ($id) => (int) $id);

            if ($stockIds->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Bahan yang sama tidak boleh dipilih lebih dari sekali. Gabungkan jumlahnya dalam satu baris.',
                ]);
            }

            foreach ($items as $index => $item) {
                $stockId = (int) $item['material_stock_id'];
                $quantityPerUnit = NumericFormInput::normalizeDecimal($item['quantity_per_unit'] ?? null) ?? 0;

                if ($quantityPerUnit <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity_per_unit" => 'Jumlah pemakaian per unit harus lebih dari 0.',
                    ]);
                }

                if (! MaterialStock::query()->whereKey($stockId)->exists()) {
                    throw ValidationException::withMessages([
                        "items.{$index}.material_stock_id" => 'Bahan stok tidak ditemukan.',
                    ]);
                }

                ProductionItem::query()->create([
                    'production_id' => $production->id,
                    'material_stock_id' => $stockId,
                    'quantity_per_unit' => $quantityPerUnit,
                    'quantity_used' => round($quantityPerUnit * $productionQuantity, 2),
                ]);
            }
        });
    }

    /**
     * Mengajukan laporan permintaan produksi baru untuk disetujui.
     */
    public static function submitReport(Production $production, ?string $notes = null): ProductionReport
    {
        if (! $production->canSubmitReport()) {
            throw ValidationException::withMessages([
                'production' => 'Produksi ini tidak dapat diajukan saat ini.',
            ]);
        }

        return ProductionReport::query()->create([
            'code' => ProductionReportCodeGenerator::generate(),
            'type' => ProductionReport::TYPE_REQUEST,
            'production_id' => $production->id,
            'status' => ProductionReport::STATUS_PENDING,
            'notes' => $notes,
            'submitted_by' => Auth::id(),
        ]);
    }

    /**
     * Menyetujui laporan produksi, baik permintaan awal maupun laporan penyelesaian.
     */
    public static function approveReport(ProductionReport $report, ?int $reviewedBy): void
    {
        if ($report->isCompletion()) {
            self::approveCompletionReport($report, $reviewedBy);

            return;
        }

        self::approveRequestReport($report, $reviewedBy);
    }

    /**
     * Menolak laporan produksi dengan alasan penolakan.
     */
    public static function rejectReport(ProductionReport $report, ?int $reviewedBy, string $reason): void
    {
        if ($report->isCompletion()) {
            self::rejectCompletionReport($report, $reviewedBy, $reason);

            return;
        }

        self::rejectRequestReport($report, $reviewedBy, $reason);
    }

    /**
     * Menyetujui laporan permintaan produksi dan mengubah status produksi menjadi disetujui.
     */
    public static function approveRequestReport(ProductionReport $report, ?int $reviewedBy): void
    {
        $production = $report->production;

        if (! $production || ! $report->isPending()) {
            return;
        }

        $production->loadMissing('items');

        $items = $production->items
            ->map(fn (ProductionItem $item): array => [
                'material_stock_id' => $item->material_stock_id,
                'quantity_per_unit' => $item->quantity_per_unit,
            ])
            ->all();

        MaterialStockAvailability::validate($items, (int) $production->quantity);

        $report->update([
            'status' => ProductionReport::STATUS_APPROVED,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $production->update([
            'status' => Production::STATUS_APPROVED,
            'work_status' => Production::WORK_QUEUED,
            'work_notes' => null,
            'confirmed_by' => null,
            'confirmed_at' => null,
            'rejection_reason' => null,
        ]);

        ActivityLogger::logProduction(
            ActivityLogger::PRODUCTION_APPROVED,
            $production->fresh() ?? $production,
            "Produksi {$production->product_name} disetujui dan masuk antrian.",
            ['report_code' => $report->code],
            $reviewedBy,
        );
    }

    /**
     * Menyetujui laporan penyelesaian, mengurangi stok bahan, dan menambah stok barang jadi.
     */
    public static function approveCompletionReport(ProductionReport $report, ?int $reviewedBy): void
    {
        $production = $report->production;

        if (! $production || ! $report->isPending()) {
            return;
        }

        DB::transaction(function () use ($report, $production, $reviewedBy): void {
            $report->update([
                'status' => ProductionReport::STATUS_APPROVED,
                'reviewed_by' => $reviewedBy,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            self::consumeStockFromPlannedItems($production, $reviewedBy);
            self::receiveFinishedGoods($production);

            $production->update([
                'status' => Production::STATUS_COMPLETED,
                'produced_by' => $reviewedBy,
                'produced_at' => now(),
            ]);
        });

        $production->refresh();

        ActivityLogger::logProduction(
            ActivityLogger::PRODUCTION_COMPLETED,
            $production,
            "Hasil produksi {$production->product_name} diterima ({$production->quantity} unit).",
            ['report_code' => $report->code],
            $reviewedBy,
        );
    }

    /**
     * Menolak laporan permintaan produksi dan mencatat alasan penolakan.
     */
    public static function rejectRequestReport(ProductionReport $report, ?int $reviewedBy, string $reason): void
    {
        $production = $report->production;

        if (! $production || ! $report->isPending()) {
            return;
        }

        $report->update([
            'status' => ProductionReport::STATUS_REJECTED,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        if ($production->status !== Production::STATUS_PENDING) {
            return;
        }

        $production->update([
            'rejection_reason' => $reason,
        ]);

        ActivityLogger::logProduction(
            ActivityLogger::PRODUCTION_REJECTED,
            $production->fresh() ?? $production,
            "Produksi {$production->product_name} ditolak: {$reason}",
            ['report_code' => $report->code, 'reason' => $reason],
            $reviewedBy,
        );
    }

    /**
     * Menolak laporan penyelesaian produksi tanpa mengubah stok.
     */
    public static function rejectCompletionReport(ProductionReport $report, ?int $reviewedBy, string $reason): void
    {
        if (! $report->isPending()) {
            return;
        }

        $report->update([
            'status' => ProductionReport::STATUS_REJECTED,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        if ($report->production) {
            ActivityLogger::logProduction(
                ActivityLogger::PRODUCTION_REJECTED,
                $report->production,
                "Laporan hasil produksi ditolak: {$reason}",
                ['report_code' => $report->code, 'reason' => $reason, 'type' => 'completion'],
                $reviewedBy,
            );
        }
    }

    /**
     * Menambahkan hasil produksi ke stok barang jadi dan memperbarui harga jual jika ada.
     */
    public static function receiveFinishedGoods(Production $production): void
    {
        $stock = FinishedGoodRestockFlow::resolveFinishedGoodStock($production);

        $stock->increment('stock', (int) $production->quantity);

        if ((float) $production->unit_selling_price > 0) {
            $stock->update(['unit_selling_price' => $production->unit_selling_price]);
        }

        if (! $production->finished_good_stock_id) {
            $production->update(['finished_good_stock_id' => $stock->id]);
        }
    }

    /**
     * Mengurangi stok bahan sesuai rencana produksi dan mencatat riwayat pengurangan.
     */
    public static function consumeStockFromPlannedItems(Production $production, ?int $reducedBy = null): void
    {
        $items = $production->items()->with(['materialStock.material.unit'])->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Tidak ada bahan yang direncanakan untuk produksi ini.',
            ]);
        }

        $stockIds = $items->pluck('material_stock_id');

        $stocks = MaterialStock::query()
            ->with(['material.unit'])
            ->whereIn('id', $stockIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $index => $item) {
            $stock = $stocks->get($item->material_stock_id);

            if (! $stock) {
                throw ValidationException::withMessages([
                    "items.{$index}.material_stock_id" => 'Bahan stok tidak ditemukan.',
                ]);
            }

            if ($stock->stock < $item->quantity_used) {
                $materialName = $stock->material?->name ?? 'Bahan';
                $unit = $stock->material?->unit?->code ?? '';

                throw ValidationException::withMessages([
                    'items' => "Stok {$materialName} tidak mencukupi. Dibutuhkan {$item->quantity_used} {$unit}, tersedia: {$stock->stock} {$unit}.",
                ]);
            }

            $stockBefore = $stock->stock;
            $stock->decrement('stock', $item->quantity_used);

            ProductionStockReduction::query()->create([
                'production_id' => $production->id,
                'production_item_id' => $item->id,
                'material_stock_id' => $stock->id,
                'quantity_reduced' => $item->quantity_used,
                'stock_before' => $stockBefore,
                'stock_after' => $stockBefore - $item->quantity_used,
                'reduced_by' => $reducedBy,
                'reduced_at' => now(),
            ]);
        }
    }
}
