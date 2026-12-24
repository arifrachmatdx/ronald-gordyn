<?php

namespace App\Filament\Resources\Productions\Schemas;

use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialStock;
use App\Models\MaterialSubCategory;
use App\Support\MaterialCategoryFields;
use App\Support\MaterialStockAvailability;
use App\Support\NumericFormInput;
use App\Support\ProductionPriceRecommendation;
use App\Support\RepeaterOptionFilter;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class ProductionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Hidden::make('is_restock_production')
                    ->default(false)
                    ->dehydrated(),
                Section::make('Gorden Barang Jadi')
                    ->description(fn (Get $get): string => $get('is_restock_production')
                        ? 'Data mengikuti restock yang dipilih. Komposisi bahan diambil dari produksi sebelumnya.'
                        : 'Langkah 1: tulis nama gorden, berapa unit diproduksi, dan berapa meter kain per 1 unit (berlaku untuk semua bahan di form ini).')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('product_name')
                            ->label('Nama / Jenis Gorden')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Nama ini juga dipakai di katalog Barang Jadi.')
                            ->disabled(fn (Get $get): bool => (bool) $get('is_restock_production'))
                            ->dehydrated()
                            ->columnSpanFull(),
                        TextInput::make('quantity')
                            ->label('Jumlah Diproduksi')
                            ->required()
                            ->positiveInteger()
                            ->default(1)
                            ->suffix('unit')
                            ->live()
                            ->rules([
                                fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    $items = self::itemsWithSharedQuantity($get);

                                    if ($items === []) {
                                        return;
                                    }

                                    $quantity = max(1, (int) $value);

                                    if (! MaterialStockAvailability::hasShortfalls($items, $quantity)) {
                                        return;
                                    }

                                    $fail(MaterialStockAvailability::failureMessage($items, $quantity));
                                },
                            ]),
                        TextInput::make('quantity_per_unit')
                            ->label('Jumlah Kain per 1 Unit')
                            ->helperText('Diisi sekali di awal. Semua bahan kain di form ini memakai jumlah yang sama.')
                            ->required(fn (Get $get): bool => ! $get('is_restock_production'))
                            ->nonNegativeDecimal()
                            ->minValue(0.01)
                            ->default(1)
                            ->suffix('m')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                                self::syncSharedQuantityToItems($set, $get, $state);
                            })
                            ->hidden(fn (Get $get): bool => (bool) $get('is_restock_production'))
                            ->dehydrated(fn (Get $get): bool => ! $get('is_restock_production')),
                        Textarea::make('notes')
                            ->label('Catatan Produksi')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpan(1),
                Section::make('Harga Barang Jadi')
                    ->description(fn (Get $get): string => $get('is_restock_production')
                        ? 'Harga mengikuti restock / produksi sebelumnya.'
                        : 'Otomatis dari akumulasi harga komposisi bahan (sama seperti pemesanan custom).')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->iconColor('primary')
                    ->schema([
                        Hidden::make('unit_selling_price')
                            ->default(0)
                            ->dehydrated()
                            ->dehydrateStateUsing(function (Get $get, mixed $state): float {
                                if ($get('is_restock_production')) {
                                    return round((float) ($state ?: 0), 2);
                                }

                                return ProductionPriceRecommendation::fromItems(self::itemsWithSharedQuantity($get));
                            }),
                        Placeholder::make('unit_selling_price_display')
                            ->label('Harga per Unit')
                            ->content(function (Get $get): string {
                                $unitPrice = self::resolvedUnitSellingPrice($get);

                                return $unitPrice > 0
                                    ? ProductionPriceRecommendation::formatRupiah($unitPrice)
                                    : '— Pilih bahan & isi jumlah kain dulu';
                            })
                            ->extraAttributes(['class' => 'text-lg font-semibold text-primary-600 dark:text-primary-400']),
                        Placeholder::make('total_selling_price')
                            ->label('Total Harga Produksi')
                            ->content(function (Get $get): string {
                                $unitPrice = self::resolvedUnitSellingPrice($get);
                                $quantity = max(1, (int) ($get('quantity') ?: 1));

                                if ($unitPrice <= 0) {
                                    return '—';
                                }

                                return ProductionPriceRecommendation::formatRupiah($unitPrice * $quantity)
                                    . " untuk {$quantity} unit";
                            })
                            ->extraAttributes(['class' => 'text-base font-semibold text-gray-700 dark:text-gray-200']),
                    ])
                    ->columns(1)
                    ->columnSpan(1),
                Section::make('Komposisi Bahan')
                    ->description(fn (Get $get): string => $get('is_restock_production')
                        ? 'Komposisi mengikuti produksi sebelumnya untuk barang jadi ini.'
                        : 'Langkah 3: pilih bahan dari kategori Kain Gorden atau Perlengkapan. Saring sub-kategori / merek / warna / motif, lalu lihat spesifikasi sebelum menyimpan.')
                    ->icon(Heroicon::OutlinedCube)
                    ->iconColor('primary')
                    ->schema([
                        View::make('filament.components.material-shortage-alert')
                            ->viewData(fn (Get $get): array => [
                                'shortfalls' => MaterialStockAvailability::shortfalls(
                                    self::itemsWithSharedQuantity($get),
                                    max(1, (int) ($get('quantity') ?: 1)),
                                ),
                            ])
                            ->key(fn (Get $get): string => 'shortage-' . md5(json_encode([
                                self::itemsWithSharedQuantity($get),
                                $get('quantity'),
                            ])))
                            ->columnSpanFull(),
                        View::make('filament.components.price-breakdown-table')
                            ->viewData(fn (Get $get): array => [
                                'breakdown' => ProductionPriceRecommendation::breakdownFromItems(self::itemsWithSharedQuantity($get)),
                                'quantity' => max(1, (int) ($get('quantity') ?: 1)),
                            ])
                            ->key(fn (Get $get): string => 'restock-' . md5(json_encode([
                                self::itemsWithSharedQuantity($get),
                                $get('quantity'),
                            ])))
                            ->visible(fn (Get $get): bool => (bool) $get('is_restock_production'))
                            ->columnSpanFull(),
                        Repeater::make('items')
                            ->label('Daftar Bahan Produksi')
                            ->helperText('Kategori: Kain Gorden dan Perlengkapan. Jumlah per unit mengikuti isian di langkah 1.')
                            ->live()
                            ->hidden(fn (Get $get): bool => (bool) $get('is_restock_production'))
                            ->schema([
                                Select::make('spec_category_id')
                                    ->label('Kategori')
                                    ->options(fn (): array => self::productionCategoryOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->dehydrated(false)
                                    ->placeholder('Semua kategori produksi')
                                    ->helperText('Kain Gorden atau Perlengkapan.')
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('spec_sub_category_id', null);
                                        $set('spec_brand', null);
                                        $set('spec_color', null);
                                        $set('spec_pattern', null);
                                        $set('material_stock_id', null);
                                    }),
                                Select::make('spec_sub_category_id')
                                    ->label('Sub-kategori')
                                    ->options(fn (Get $get): array => self::productionSubCategoryOptions($get))
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->dehydrated(false)
                                    ->placeholder('Semua sub-kategori')
                                    ->visible(fn (Get $get): bool => self::productionSubCategoryOptions($get) !== [])
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('spec_brand', null);
                                        $set('spec_color', null);
                                        $set('spec_pattern', null);
                                        $set('material_stock_id', null);
                                    }),
                                Select::make('spec_brand')
                                    ->label('Merek')
                                    ->options(fn (Get $get): array => self::productionSpecFilterOptions($get, 'brand'))
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->dehydrated(false)
                                    ->placeholder('Semua merek')
                                    ->visible(fn (Get $get): bool => self::productionSpecFilterOptions($get, 'brand') !== [])
                                    ->afterStateUpdated(fn (Set $set): mixed => $set('material_stock_id', null)),
                                Select::make('spec_color')
                                    ->label('Warna')
                                    ->options(fn (Get $get): array => self::productionSpecFilterOptions($get, 'color'))
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->dehydrated(false)
                                    ->placeholder('Semua warna')
                                    ->visible(fn (Get $get): bool => self::productionSpecFilterOptions($get, 'color') !== [])
                                    ->afterStateUpdated(fn (Set $set): mixed => $set('material_stock_id', null)),
                                Select::make('spec_pattern')
                                    ->label('Motif')
                                    ->options(fn (Get $get): array => self::productionSpecFilterOptions($get, 'pattern'))
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->dehydrated(false)
                                    ->placeholder('Semua motif')
                                    ->visible(fn (Get $get): bool => self::productionSpecFilterOptions($get, 'pattern') !== [])
                                    ->afterStateUpdated(fn (Set $set): mixed => $set('material_stock_id', null)),
                                Select::make('material_stock_id')
                                    ->label('Bahan')
                                    ->options(fn (Get $get): array => self::productionMaterialStockOptions($get))
                                    ->searchable()
                                    ->required()
                                    ->validationMessages([
                                        'required' => 'Pilih bahan produksi.',
                                    ])
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                                        self::syncSpecFiltersFromStock($set, $state);
                                        $set(
                                            'quantity_per_unit',
                                            NumericFormInput::normalizeDecimal($get('../../quantity_per_unit') ?? null),
                                        );
                                    })
                                    ->belowContent(function (Get $get): ?HtmlString {
                                        if (blank($get('material_stock_id'))) {
                                            return null;
                                        }

                                        return new HtmlString(
                                            view('filament.components.material-stock-specs', [
                                                'stockId' => $get('material_stock_id'),
                                            ])->render()
                                        );
                                    })
                                    ->columnSpanFull(),
                                Hidden::make('quantity_per_unit')
                                    ->dehydrated()
                                    ->default(fn (Get $get) => NumericFormInput::normalizeDecimal($get('../../quantity_per_unit') ?? null)),
                                Placeholder::make('shared_qty_note')
                                    ->label('Jumlah per 1 Unit')
                                    ->content(function (Get $get): string {
                                        $qty = NumericFormInput::normalizeDecimal($get('../../quantity_per_unit') ?? null);

                                        if ($qty === null || $qty <= 0) {
                                            return 'Isi “Jumlah Kain per 1 Unit” di langkah 1. Nilai itu dipakai untuk semua bahan di form ini.';
                                        }

                                        $stockId = $get('material_stock_id');
                                        $unit = 'm';
                                        $lines = [
                                            MaterialCategoryFields::formatMeasure($qty) . " {$unit} (sama untuk semua bahan di form ini)",
                                        ];

                                        if (filled($stockId)) {
                                            $helper = self::materialHelperText($get, $qty);

                                            if (filled($helper)) {
                                                $lines[] = $helper;
                                            }
                                        }

                                        return implode("\n", $lines);
                                    })
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->grid(2)
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel('Tambah Bahan')
                            ->itemLabel(fn (array $state): ?string => self::materialItemLabel($state))
                            ->columnSpanFull(),
                        View::make('filament.components.price-breakdown-table')
                            ->viewData(fn (Get $get): array => [
                                'title' => 'Harga dari Komposisi Bahan',
                                'breakdown' => ProductionPriceRecommendation::breakdownFromItems(self::itemsWithSharedQuantity($get)),
                                'quantity' => max(1, (int) ($get('quantity') ?: 1)),
                            ])
                            ->key(fn (Get $get): string => md5(json_encode([
                                self::itemsWithSharedQuantity($get),
                                $get('quantity'),
                            ])))
                            ->visible(fn (Get $get): bool => ! $get('is_restock_production'))
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Terapkan jumlah kain per unit yang diisi di awal ke semua baris bahan.
     *
     * @return list<array{material_stock_id: int|string|null, quantity_per_unit: float|null}>
     */
    public static function itemsWithSharedQuantity(Get $get): array
    {
        $sharedQty = NumericFormInput::normalizeDecimal($get('quantity_per_unit') ?? null);

        return collect($get('items') ?? [])
            ->map(function (mixed $item) use ($sharedQty): ?array {
                if (! is_array($item)) {
                    return null;
                }

                return [
                    'material_stock_id' => $item['material_stock_id'] ?? null,
                    'quantity_per_unit' => $sharedQty ?? NumericFormInput::normalizeDecimal($item['quantity_per_unit'] ?? null),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    public static function resolvedUnitSellingPrice(Get $get): float
    {
        if ($get('is_restock_production')) {
            $stored = (float) ($get('unit_selling_price') ?: 0);

            if ($stored > 0) {
                return $stored;
            }
        }

        return ProductionPriceRecommendation::fromItems(self::itemsWithSharedQuantity($get));
    }

    protected static function syncSharedQuantityToItems(Set $set, Get $get, mixed $state): void
    {
        $qty = NumericFormInput::normalizeDecimal($state);

        $items = collect($get('items') ?? [])
            ->map(function (mixed $item) use ($qty): array {
                $row = is_array($item) ? $item : [];
                $row['quantity_per_unit'] = $qty;

                return $row;
            })
            ->values()
            ->all();

        $set('items', $items);
    }

    protected static function materialItemLabel(array $state): ?string
    {
        $stockId = (int) ($state['material_stock_id'] ?? 0);

        if ($stockId < 1) {
            return 'Bahan baru';
        }

        $stock = MaterialStock::query()
            ->with('material.unit')
            ->find($stockId);

        return $stock?->material?->name ?? 'Bahan';
    }

    protected static function materialHelperText(Get $get, float $perUnit): ?string
    {
        $stockId = $get('material_stock_id');
        $productionQuantity = max(1, (int) ($get('../../quantity') ?: 1));

        if (blank($stockId)) {
            return null;
        }

        $stock = MaterialStock::query()
            ->with('material.unit')
            ->find($stockId);

        if (! $stock) {
            return null;
        }

        $unit = $stock->material?->unit?->code ?? 'm';
        $lines = ['Stok tersedia: ' . MaterialCategoryFields::formatMeasure($stock->stock) . " {$unit}"];

        if ($perUnit > 0) {
            $totalNeeded = round($perUnit * $productionQuantity, 2);
            $lines[] = 'Dibutuhkan: ' . MaterialCategoryFields::formatMeasure($totalNeeded) . " {$unit}";

            if ((float) $stock->stock < $totalNeeded) {
                $shortfall = round($totalNeeded - (float) $stock->stock, 2);
                $lines[] = '⚠️ Kurang ' . MaterialCategoryFields::formatMeasure($shortfall) . " {$unit} — restock bahan terlebih dahulu.";
            }

            $lines[] = 'Biaya/unit: ' . ProductionPriceRecommendation::formatRupiah($perUnit * (float) $stock->selling_price);
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<int|string, string>
     */
    protected static function productionCategoryOptions(): array
    {
        return MaterialCategory::query()
            ->where('is_active', true)
            ->whereIn('slug', MaterialCategoryFields::PRODUCTION_CATEGORY_SLUGS)
            ->whereHas('materials', function ($query): void {
                $query->where('is_active', true)
                    ->whereHas('materialStock');
            })
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int|string, string>
     */
    protected static function productionSubCategoryOptions(Get $get): array
    {
        $query = MaterialSubCategory::query()
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->whereIn('slug', MaterialCategoryFields::PRODUCTION_CATEGORY_SLUGS));

        if (filled($get('spec_category_id'))) {
            $query->where('material_category_id', (int) $get('spec_category_id'));
        }

        // Tampilkan juga sub-kategori kosong (mis. Kain Keras baru) supaya bisa dipilih setelah stok diisi.
        return $query
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected static function productionSpecFilterOptions(Get $get, string $field): array
    {
        if (! in_array($field, ['brand', 'color', 'pattern'], true)) {
            return [];
        }

        $query = Material::query()
            ->where('is_active', true)
            ->whereNotNull($field)
            ->where($field, '!=', '')
            ->whereHas('category', fn ($query) => $query->whereIn('slug', MaterialCategoryFields::PRODUCTION_CATEGORY_SLUGS));

        if (filled($get('spec_category_id'))) {
            $query->where('material_category_id', (int) $get('spec_category_id'));
        }

        if (filled($get('spec_sub_category_id'))) {
            $query->where('material_sub_category_id', (int) $get('spec_sub_category_id'));
        }

        foreach (['brand', 'color', 'pattern'] as $otherField) {
            if ($otherField === $field) {
                continue;
            }

            $value = $get('spec_' . $otherField);

            if (filled($value)) {
                $query->where($otherField, $value);
            }
        }

        return $query
            ->orderBy($field)
            ->pluck($field, $field)
            ->all();
    }

    /**
     * @return array<int|string, string>
     */
    protected static function productionMaterialStockOptions(Get $get): array
    {
        $query = MaterialStock::query()
            ->with(['material.unit', 'material.category'])
            ->whereHas('material', function ($query) use ($get): void {
                $query->where('is_active', true)
                    ->whereHas('category', fn ($query) => $query->whereIn('slug', MaterialCategoryFields::PRODUCTION_CATEGORY_SLUGS));

                if (filled($get('spec_category_id'))) {
                    $query->where('material_category_id', (int) $get('spec_category_id'));
                }

                if (filled($get('spec_sub_category_id'))) {
                    $query->where('material_sub_category_id', (int) $get('spec_sub_category_id'));
                }

                if (filled($get('spec_brand'))) {
                    $query->where('brand', $get('spec_brand'));
                }

                if (filled($get('spec_color'))) {
                    $query->where('color', $get('spec_color'));
                }

                if (filled($get('spec_pattern'))) {
                    $query->where('pattern', $get('spec_pattern'));
                }
            });

        $allOptions = $query
            ->get()
            ->mapWithKeys(function (MaterialStock $stock): array {
                $unit = $stock->material?->unit?->code ?? '';
                $stockLabel = 'Stok: ' . MaterialCategoryFields::formatMeasure($stock->stock)
                    . ($unit !== '' ? " {$unit}" : '');

                return [
                    $stock->id => MaterialCategoryFields::materialLabelWithFabricDimensions(
                        $stock->material,
                        $stockLabel,
                    ),
                ];
            })
            ->all();

        return RepeaterOptionFilter::excludeSelected(
            $allOptions,
            $get('../../items') ?? [],
            'material_stock_id',
            $get('material_stock_id'),
        );
    }

    protected static function syncSpecFiltersFromStock(Set $set, mixed $stockId): void
    {
        $id = (int) ($stockId ?: 0);

        if ($id < 1) {
            return;
        }

        $material = MaterialStock::query()
            ->with('material')
            ->find($id)
            ?->material;

        if (! $material) {
            return;
        }

        $set('spec_category_id', $material->material_category_id);
        $set('spec_sub_category_id', $material->material_sub_category_id);
        $set('spec_brand', $material->brand);
        $set('spec_color', $material->color);
        $set('spec_pattern', $material->pattern);
    }
}
