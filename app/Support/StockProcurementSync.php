<?php

namespace App\Support;

use App\Models\MaterialStock;
use App\Models\StockProcurement;
use App\Support\ProcurementRecommendation;
use Illuminate\Support\Facades\DB;

class StockProcurementSync
{
    /**
     * Menyinkronkan semua stok material yang memerlukan pengadaan.
     * Membatalkan pengadaan aktif yang stoknya sudah kembali di atas minimum.
     */
    public static function syncAll(): int
    {
        $synced = 0;

        MaterialStock::query()
            ->with(['material.category', 'material.unit'])
            ->requiringProcurement()
            ->each(function (MaterialStock $materialStock) use (&$synced): void {
                if (self::syncFromMaterialStock($materialStock)) {
                    $synced++;
                }
            });

        self::cancelResolvedProcurements();

        return $synced;
    }

    /**
     * Menyinkronkan record pengadaan dari satu stok material.
     * Membuat pengadaan baru atau memperbarui snapshot stok yang sudah ada.
     */
    public static function syncFromMaterialStock(MaterialStock $materialStock): bool
    {
        if (! $materialStock->requiresProcurement()) {
            return false;
        }

        $existing = StockProcurement::query()
            ->where('material_stock_id', $materialStock->id)
            ->whereIn('status', [
                StockProcurement::STATUS_PENDING,
                StockProcurement::STATUS_APPROVED,
                StockProcurement::STATUS_PROCESSING,
            ])
            ->first();

        $attributes = self::buildSnapshotAttributes($materialStock);

        if ($existing) {
            $update = $attributes;

            if ($existing->status === StockProcurement::STATUS_PENDING) {
                $update['quantity_needed'] = ProcurementRecommendation::forMaterialStock($materialStock);
            }

            $existing->update($update);

            return false;
        }

        StockProcurement::query()->create([
            'code' => self::generateCode(),
            'material_stock_id' => $materialStock->id,
            'quantity_needed' => ProcurementRecommendation::forMaterialStock($materialStock),
            ...$attributes,
        ]);

        return true;
    }

    /** Membatalkan pengadaan aktif untuk stok material yang sudah tidak di bawah minimum. */
    public static function cancelResolvedProcurements(): void
    {
        StockProcurement::query()
            ->whereIn('status', [
                StockProcurement::STATUS_PENDING,
                StockProcurement::STATUS_APPROVED,
                StockProcurement::STATUS_PROCESSING,
            ])
            ->whereHas('materialStock', fn ($query) => $query->whereColumn('stock', '>', 'minimum_stock'))
            ->update([
                'status' => StockProcurement::STATUS_CANCELLED,
            ]);
    }

    /**
     * Membangun atribut snapshot stok dan kondisi stok untuk record pengadaan.
     *
     * @return array<string, mixed>
     */
    public static function buildSnapshotAttributes(MaterialStock $materialStock): array
    {
        return [
            'stock_snapshot' => $materialStock->stock,
            'minimum_stock_snapshot' => $materialStock->minimum_stock,
            'stock_condition' => $materialStock->isOutOfStock()
                ? StockProcurement::CONDITION_OUT_OF_STOCK
                : StockProcurement::CONDITION_LOW_STOCK,
        ];
    }

    /**
     * Membangun atribut lengkap pengadaan termasuk rekomendasi jumlah kebutuhan.
     *
     * @return array<string, mixed>
     */
    public static function buildAttributes(MaterialStock $materialStock): array
    {
        return [
            ...self::buildSnapshotAttributes($materialStock),
            'quantity_needed' => ProcurementRecommendation::forMaterialStock($materialStock),
        ];
    }

    /** Membuat kode unik pengadaan stok dengan format PROC-XXXX. */
    public static function generateCode(): string
    {
        return DB::transaction(function (): string {
            $lastNumber = StockProcurement::query()
                ->where('code', 'like', 'PROC-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('code');

            $next = 1;

            if (is_string($lastNumber) && preg_match('/PROC-(\d+)$/', $lastNumber, $matches)) {
                $next = (int) $matches[1] + 1;
            }

            return 'PROC-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
