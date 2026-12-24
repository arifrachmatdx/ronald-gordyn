<?php

namespace App\Support;

use Filament\Schemas\Components\Utilities\Get;

class RepeaterOptionFilter
{
    /**
     * Menyaring opsi repeater dengan mengecualikan nilai yang sudah dipilih di baris lain.
     *
     * @param  array<int|string, string>  $allOptions
     * @param  array<int, array<string, mixed>>  $siblingItems
     * @return array<int|string, string>
     */
    public static function excludeSelected(array $allOptions, array $siblingItems, string $field, mixed $currentValue): array
    {
        $currentId = (int) ($currentValue ?: 0);

        $selectedElsewhere = collect($siblingItems)
            ->pluck($field)
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === $currentId)
            ->unique()
            ->values();

        return collect($allOptions)
            ->reject(fn (string $label, int|string $id): bool => $selectedElsewhere->contains((int) $id))
            ->all();
    }

    /**
     * Menyusun opsi stok material untuk repeater form, mengecualikan bahan yang sudah dipilih.
     *
     * @return array<int|string, string>
     */
    public static function materialStockOptions(Get $get, bool $onlyInStock = false, string $siblingItemsPath = '../../items'): array
    {
        $query = \App\Models\MaterialStock::query()
            ->with(['material.unit', 'material.category'])
            ->whereHas('material', fn ($query) => $query->where('is_active', true));

        if ($onlyInStock) {
            $query->where('stock', '>', 0);
        }

        $allOptions = $query
            ->get()
            ->mapWithKeys(function (\App\Models\MaterialStock $stock): array {
                $unit = $stock->material?->unit?->code ?? '';
                $stockLabel = "Stok: {$stock->stock} {$unit}";

                return [
                    $stock->id => MaterialCategoryFields::materialLabelWithFabricDimensions(
                        $stock->material,
                        $stockLabel,
                    ),
                ];
            })
            ->all();

        return self::excludeSelected(
            $allOptions,
            $get($siblingItemsPath) ?? [],
            'material_stock_id',
            $get('material_stock_id'),
        );
    }
}
