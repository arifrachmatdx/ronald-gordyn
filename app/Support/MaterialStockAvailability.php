<?php

namespace App\Support;

use App\Models\MaterialStock;
use Illuminate\Validation\ValidationException;

class MaterialStockAvailability
{
    /**
     * Menghitung daftar bahan yang stoknya tidak mencukupi untuk jumlah produksi.
     *
     * @param  array<int, array{material_stock_id: int|string, quantity_per_unit: int|string|float}>  $items
     * @return list<array{
     *     material_stock_id: int,
     *     material_name: string,
     *     unit: string,
     *     quantity_needed: float,
     *     quantity_available: float,
     *     shortfall: float,
     * }>
     */
    public static function shortfalls(array $items, int $productionQuantity): array
    {
        $productionQuantity = max(1, $productionQuantity);
        $shortfalls = [];

        if ($items === []) {
            return [];
        }

        $stockIds = collect($items)
            ->pluck('material_stock_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $stocks = MaterialStock::query()
            ->with(['material.unit'])
            ->whereIn('id', $stockIds)
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $stockId = (int) ($item['material_stock_id'] ?? 0);
            $perUnit = NumericFormInput::normalizeDecimal($item['quantity_per_unit'] ?? null) ?? 0;

            if ($stockId < 1 || $perUnit <= 0) {
                continue;
            }

            $stock = $stocks->get($stockId);

            if (! $stock) {
                continue;
            }

            $quantityNeeded = round($perUnit * $productionQuantity, 2);
            $available = (float) $stock->stock;

            if ($available >= $quantityNeeded) {
                continue;
            }

            $shortfalls[] = [
                'material_stock_id' => $stockId,
                'material_name' => $stock->material?->name ?? 'Bahan',
                'unit' => $stock->material?->unit?->code ?? '',
                'quantity_needed' => $quantityNeeded,
                'quantity_available' => $available,
                'shortfall' => round($quantityNeeded - $available, 2),
            ];
        }

        return $shortfalls;
    }

    /**
     * Mengecek apakah ada bahan yang stoknya tidak mencukupi.
     *
     * @param  array<int, array{material_stock_id: int|string, quantity_per_unit: int|string|float}>  $items
     */
    public static function hasShortfalls(array $items, int $productionQuantity): bool
    {
        return self::shortfalls($items, $productionQuantity) !== [];
    }

    /**
     * Membuat pesan error yang menjelaskan kekurangan stok bahan secara rinci.
     */
    public static function failureMessage(array $items, int $productionQuantity): string
    {
        $shortfalls = self::shortfalls($items, $productionQuantity);

        $details = collect($shortfalls)
            ->map(function (array $item): string {
                $needed = MaterialCategoryFields::formatMeasure($item['quantity_needed']);
                $available = MaterialCategoryFields::formatMeasure($item['quantity_available']);

                return "{$item['material_name']}: butuh {$needed} {$item['unit']}, tersedia {$available} {$item['unit']}";
            })
            ->implode('; ');

        return 'Stok bahan tidak mencukupi. Restock bahan terlebih dahulu sebelum mengajukan produksi.'
            . ($details !== '' ? " ({$details})" : '');
    }

    /**
     * Memvalidasi ketersediaan stok bahan dan melempar exception jika tidak mencukupi.
     *
     * @param  array<int, array{material_stock_id: int|string, quantity_per_unit: int|string|float}>  $items
     */
    public static function validate(array $items, int $productionQuantity): void
    {
        if (! self::hasShortfalls($items, $productionQuantity)) {
            return;
        }

        $message = self::failureMessage($items, $productionQuantity);

        throw ValidationException::withMessages([
            'quantity' => $message,
            'data.quantity' => $message,
        ]);
    }
}
