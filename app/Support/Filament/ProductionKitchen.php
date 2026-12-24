<?php

namespace App\Support\Filament;

use App\Models\CustomOrderReport;
use App\Models\FinishedGoodRestock;
use App\Models\Production;
use App\Support\FinishedGoodRestockRecommendation;
use App\Support\MaterialCategoryFields;
use App\Support\PanelAccess;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\Layout\View as LayoutView;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProductionKitchen
{
    /**
     * @return list<array{key: string, label: string}>
     */
    public static function stages(): array
    {
        return [
            ['key' => 'queued', 'label' => 'Antrian'],
            ['key' => 'cutting', 'label' => 'Potong'],
            ['key' => 'sewing', 'label' => 'Jahit'],
            ['key' => 'finishing', 'label' => 'Finishing'],
            ['key' => 'ready', 'label' => 'Siap'],
        ];
    }

    public static function shouldUseKitchenLayout(): bool
    {
        return PanelAccess::isBagianProduksi();
    }

    /**
     * @param  list<string>  $searchableColumns
     */
    public static function applyKitchenLayout(Table $table, string $view, array $searchableColumns = []): Table
    {
        if (! self::shouldUseKitchenLayout()) {
            return $table;
        }

        $hiddenSearchColumns = collect($searchableColumns)
            ->map(fn (string $column): TextColumn => TextColumn::make($column)
                ->searchable()
                ->sortable()
                ->hidden())
            ->all();

        return $table
            ->contentGrid([
                'md' => 1,
                'xl' => 2,
            ])
            ->columns([
                Stack::make([
                    LayoutView::make($view),
                ]),
                ...$hiddenSearchColumns,
            ]);
    }

    /**
     * @return list<string>
     */
    public static function productionIngredients(Production $production): array
    {
        $production->loadMissing(['items.materialStock.material.unit', 'items.materialStock.material.category']);

        return $production->items
            ->map(function ($item): string {
                $material = $item->materialStock?->material;
                $name = $material?->name ?? 'Bahan';
                $qty = MaterialCategoryFields::formatMeasure(
                    $item->quantity_used > 0 ? $item->quantity_used : $item->quantity_per_unit,
                );
                $unit = $material?->unit?->code ?? '';
                $dims = MaterialCategoryFields::formatFabricDimensions($material);

                $line = "{$name} · {$qty}" . ($unit !== '' ? " {$unit}" : '');

                if (filled($dims)) {
                    $line .= " · {$dims}";
                }

                return $line;
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array{label: string, materials: list<string>}>
     */
    public static function customOrderWindows(CustomOrderReport $report): array
    {
        $order = $report->customerOrder;

        if (! $order) {
            return [];
        }

        return collect($order->materialsByWindowSummary())
            ->map(fn (array $row): array => [
                'label' => $row['label'],
                'materials' => $row['materials'],
            ])
            ->all();
    }

    /**
     * @return array{
     *     kind: string,
     *     eyebrow: string,
     *     title: string,
     *     code: string,
     *     meta: list<string>,
     *     stage: ?string,
     *     status: string,
     *     workLabel: string,
     *     ingredients: list<string>,
     *     windows: list<array{label: string, materials: list<string>}>,
     *     notes: ?string
     * }
     */
    public static function cardData(Model $record): array
    {
        if ($record instanceof Production) {
            return [
                'kind' => 'production',
                'eyebrow' => 'Resep Produksi',
                'title' => $record->product_name,
                'code' => $record->code,
                'meta' => [
                    MaterialCategoryFields::formatMeasure($record->quantity) . ' unit',
                    $record->status_label,
                ],
                'stage' => $record->work_status,
                'status' => $record->status_label,
                'workLabel' => $record->work_status_label,
                'ingredients' => self::productionIngredients($record),
                'windows' => [],
                'notes' => $record->work_notes,
            ];
        }

        if ($record instanceof CustomOrderReport) {
            $order = $record->customerOrder;

            return [
                'kind' => 'custom',
                'eyebrow' => 'Resep Pesanan Custom',
                'title' => $order?->product_name ?: 'Pesanan Custom',
                'code' => $order?->code ?? (string) ($record->code ?? ''),
                'meta' => array_values(array_filter([
                    $order?->customer?->name,
                    $order ? ((int) $order->quantity) . ' jendela' : null,
                    $record->status_label,
                ])),
                'stage' => $record->work_status,
                'status' => $record->status_label,
                'workLabel' => $record->work_status_label,
                'ingredients' => [],
                'windows' => self::customOrderWindows($record),
                'notes' => $record->notes ?: $order?->notes,
            ];
        }

        if ($record instanceof FinishedGoodRestock) {
            $qty = $record->status === FinishedGoodRestock::STATUS_PENDING
                ? FinishedGoodRestockRecommendation::forRestock($record)
                : (int) $record->quantity_needed;

            return [
                'kind' => 'restock',
                'eyebrow' => 'Resep Restock Barang Jadi',
                'title' => $record->finishedGoodStock?->product_name ?? 'Barang Jadi',
                'code' => $record->code,
                'meta' => [
                    "Produksi {$qty} unit",
                    $record->stock_condition_label,
                    $record->status_label,
                ],
                'stage' => $record->work_status,
                'status' => $record->status_label,
                'workLabel' => $record->work_status_label,
                'ingredients' => [
                    'Stok sekarang: ' . MaterialCategoryFields::formatMeasure($record->stock_snapshot)
                        . ' / min ' . MaterialCategoryFields::formatMeasure($record->minimum_stock_snapshot),
                    'Target produksi: ' . $qty . ' unit',
                ],
                'windows' => [],
                'notes' => $record->work_notes,
            ];
        }

        return [
            'kind' => 'unknown',
            'eyebrow' => 'Resep',
            'title' => 'Tugas Produksi',
            'code' => '',
            'meta' => [],
            'stage' => null,
            'status' => '',
            'workLabel' => '',
            'ingredients' => [],
            'windows' => [],
            'notes' => null,
        ];
    }
}
