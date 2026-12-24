<?php

namespace App\Support;

use App\Models\FinishedGoodRestock;
use App\Models\FinishedGoodRestockStockReduction;
use App\Models\MaterialStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinishedGoodRestockMaterialFlow
{
    /**
     * Mengambil komposisi bahan referensi dari produksi terakhir barang jadi terkait.
     *
     * @return array<int, array{material_stock_id: int, quantity_per_unit: int}>
     */
    public static function referenceItems(FinishedGoodRestock $restock): array
    {
        $stockId = $restock->finished_good_stock_id;

        if (! $stockId) {
            return [];
        }

        return ProductionFlow::referenceItemsForFinishedGoodStock($stockId);
    }

    /**
     * Memastikan komposisi bahan tersedia sebelum restock dapat diproses.
     */
    public static function ensureHasComposition(FinishedGoodRestock $restock): void
    {
        if (self::referenceItems($restock) !== []) {
            return;
        }

        throw ValidationException::withMessages([
            'composition' => 'Komposisi bahan belum tersedia. Barang jadi ini belum pernah diproduksi — buat produksi awal terlebih dahulu.',
        ]);
    }

    /**
     * Menghitung kebutuhan bahan untuk jumlah restock berdasarkan komposisi referensi.
     *
     * @return array<int, array{
     *     material_stock_id: int,
     *     quantity_per_unit: int,
     *     quantity_used: int,
     *     material_stock: MaterialStock
     * }>
     */
    public static function plannedUsage(FinishedGoodRestock $restock, int $quantity): array
    {
        self::ensureHasComposition($restock);

        $quantity = max(1, $quantity);
        $reference = self::referenceItems($restock);

        $stocks = MaterialStock::query()
            ->with(['material.unit'])
            ->whereIn('id', collect($reference)->pluck('material_stock_id'))
            ->get()
            ->keyBy('id');

        $items = [];

        foreach ($reference as $index => $ref) {
            $stock = $stocks->get((int) $ref['material_stock_id']);

            if (! $stock) {
                throw ValidationException::withMessages([
                    "items.{$index}.material_stock_id" => 'Bahan stok tidak ditemukan.',
                ]);
            }

            $quantityPerUnit = NumericFormInput::normalizeDecimal($ref['quantity_per_unit'] ?? null) ?? 0;

            $items[] = [
                'material_stock_id' => $stock->id,
                'quantity_per_unit' => $quantityPerUnit,
                'quantity_used' => $quantityPerUnit * $quantity,
                'material_stock' => $stock,
            ];
        }

        return $items;
    }

    /**
     * Memvalidasi ketersediaan stok bahan untuk jumlah restock yang diminta.
     */
    public static function validateAvailability(FinishedGoodRestock $restock, int $quantity): void
    {
        $items = self::referenceItems($restock);

        if (! MaterialStockAvailability::hasShortfalls($items, $quantity)) {
            return;
        }

        $message = MaterialStockAvailability::failureMessage($items, $quantity);

        throw ValidationException::withMessages([
            'materials' => $message,
            'quantity' => $message,
        ]);
    }

    /**
     * Mengembalikan daftar bahan yang stoknya tidak mencukupi untuk restock.
     */
    public static function shortfalls(FinishedGoodRestock $restock, int $quantity): array
    {
        try {
            self::ensureHasComposition($restock);
        } catch (ValidationException) {
            return [];
        }

        return MaterialStockAvailability::shortfalls(self::referenceItems($restock), $quantity);
    }

    /**
     * Mengurangi stok bahan sesuai rencana restock dan mencatat riwayat pengurangan.
     */
    public static function consume(FinishedGoodRestock $restock, int $quantity, ?int $reducedBy): void
    {
        DB::transaction(function () use ($restock, $quantity, $reducedBy): void {
            $items = self::plannedUsage($restock, $quantity);

            $stocks = MaterialStock::query()
                ->with(['material.unit'])
                ->whereIn('id', collect($items)->pluck('material_stock_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $index => $item) {
                $stock = $stocks->get($item['material_stock_id']);

                if (! $stock) {
                    throw ValidationException::withMessages([
                        "items.{$index}.material_stock_id" => 'Bahan stok tidak ditemukan.',
                    ]);
                }

                if ($stock->stock < $item['quantity_used']) {
                    $materialName = $stock->material?->name ?? 'Bahan';
                    $unit = $stock->material?->unit?->code ?? '';

                    throw ValidationException::withMessages([
                        'materials' => "Stok {$materialName} tidak mencukupi. Dibutuhkan {$item['quantity_used']} {$unit}, tersedia: {$stock->stock} {$unit}.",
                    ]);
                }
            }

            foreach ($items as $item) {
                $stock = $stocks->get($item['material_stock_id']);
                $stockBefore = $stock->stock;
                $stock->decrement('stock', $item['quantity_used']);

                FinishedGoodRestockStockReduction::query()->create([
                    'finished_good_restock_id' => $restock->id,
                    'material_stock_id' => $stock->id,
                    'quantity_per_unit' => $item['quantity_per_unit'],
                    'quantity_reduced' => $item['quantity_used'],
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockBefore - $item['quantity_used'],
                    'reduced_by' => $reducedBy,
                    'reduced_at' => now(),
                ]);
            }
        });
    }
}
