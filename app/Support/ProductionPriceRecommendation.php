<?php

namespace App\Support;

use App\Models\MaterialStock;

class ProductionPriceRecommendation
{
    /**
     * Menghitung total harga produksi dari daftar bahan dan jumlah per unit.
     *
     * @param  array<int, array{material_stock_id?: int|string|null, quantity_per_unit?: int|string|null}>  $items
     */
    public static function fromItems(array $items): float
    {
        return round(collect(self::breakdownFromItems($items))->sum('subtotal'), 2);
    }

    /**
     * Rekomendasi harga jual per meter dari total biaya bahan ÷ total jendela pesanan.
     */
    public static function recommendedPricePerMeter(array $items, float|int|string|null $windows): float
    {
        $windowCount = max(0, (int) round(NumericFormInput::normalizeDecimal($windows) ?? 0));
        $materialCost = self::fromItems($items);

        if ($windowCount <= 0 || $materialCost <= 0) {
            return 0;
        }

        return round($materialCost / $windowCount, 2);
    }

    /**
     * Menyusun rincian harga per bahan dari daftar item produksi.
     *
     * @param  array<int, array{material_stock_id?: int|string|null, quantity_per_unit?: int|string|null}>  $items
     * @return list<array{name: string, quantity_per_unit: int, unit_price: float, subtotal: float, unit: string}>
     */
    public static function breakdownFromItems(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $stockIds = collect($items)
            ->pluck('material_stock_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        if ($stockIds->isEmpty()) {
            return [];
        }

        $stocks = MaterialStock::query()
            ->with(['material.unit'])
            ->whereIn('id', $stockIds)
            ->get()
            ->keyBy('id');

        $breakdown = [];

        foreach ($items as $item) {
            $stockId = (int) ($item['material_stock_id'] ?? 0);
            $quantityPerUnit = NumericFormInput::normalizeDecimal($item['quantity_per_unit'] ?? null) ?? 0;

            if ($stockId < 1 || $quantityPerUnit <= 0) {
                continue;
            }

            $stock = $stocks->get($stockId);

            if (! $stock) {
                continue;
            }

            $unitPrice = (float) $stock->selling_price;
            $breakdown[] = [
                'name' => $stock->material?->name ?? 'Bahan',
                'quantity_per_unit' => $quantityPerUnit,
                'unit_price' => $unitPrice,
                'subtotal' => round($quantityPerUnit * $unitPrice, 2),
                'unit' => $stock->material?->unit?->code ?? '',
            ];
        }

        return $breakdown;
    }

    /** Memformat nominal ke mata uang Rupiah (Rp). */
    public static function formatRupiah(float|int $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    /**
     * Merender tabel HTML rincian harga produksi untuk tampilan form Filament.
     *
     * @param  array<int, array{material_stock_id?: int|string|null, quantity_per_unit?: int|string|null}>  $items
     */
    public static function breakdownTableHtml(array $items, ?int $quantity = null): string
    {
        return view('filament.components.price-breakdown-table', [
            'breakdown' => self::breakdownFromItems($items),
            'quantity' => $quantity,
        ])->render();
    }
}
