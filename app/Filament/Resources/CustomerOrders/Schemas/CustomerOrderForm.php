<?php

namespace App\Filament\Resources\CustomerOrders\Schemas;

use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\FinishedGoodStock;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialStock;
use App\Models\MaterialSubCategory;
use App\Support\CustomerCodeGenerator;
use App\Support\CustomerOrderPayment;
use App\Support\MaterialCategoryFields;
use App\Support\NumericFormInput;
use App\Support\ProductionPriceRecommendation;
use App\Support\RepeaterOptionFilter;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class CustomerOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Informasi Pesanan')
                    ->description('Pilih pelanggan dan jenis pesanan (barang jadi atau custom).')
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->iconColor('primary')
                    ->schema([
                        Select::make('customer_id')
                            ->label('Pelanggan')
                            ->helperText('Wajib. Gunakan tombol + jika pelanggan belum terdaftar.')
                            ->relationship(
                                name: 'customer',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn ($query) => $query->where('is_active', true),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Customer $record): string => $record->name)
                            ->searchable(['code', 'name', 'phone'])
                            ->preload()
                            ->required()
                            ->validationMessages([
                                'required' => 'Pilih pelanggan terlebih dahulu.',
                            ])
                            ->native(false)
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nama Pelanggan')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('phone')
                                    ->label('Telepon')
                                    ->tel()
                                    ->maxLength(255),
                                TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->maxLength(255),
                                Textarea::make('address')
                                    ->label('Alamat')
                                    ->rows(2),
                                TextInput::make('city')
                                    ->label('Kota')
                                    ->maxLength(255),
                            ])
                            ->createOptionModalHeading('Tambah Pelanggan Baru')
                            ->createOptionUsing(function (array $data): int {
                                $customer = Customer::query()->create([
                                    'code' => CustomerCodeGenerator::generate(),
                                    'name' => $data['name'],
                                    'phone' => $data['phone'] ?? null,
                                    'email' => $data['email'] ?? null,
                                    'address' => $data['address'] ?? null,
                                    'city' => $data['city'] ?? null,
                                    'is_active' => true,
                                ]);

                                return $customer->getKey();
                            })
                            ->createOptionAction(
                                fn (Action $action): Action => $action->visible(
                                    fn (): bool => Auth::user()?->can('Create:Customer') ?? false,
                                ),
                            )
                            ->columnSpanFull(),
                        ToggleButtons::make('order_type')
                            ->label('Jenis Pesanan')
                            ->options([
                                CustomerOrder::TYPE_READY_MADE => 'Barang Jadi',
                                CustomerOrder::TYPE_CUSTOM => 'Custom',
                            ])
                            ->icons([
                                CustomerOrder::TYPE_READY_MADE => Heroicon::OutlinedSparkles,
                                CustomerOrder::TYPE_CUSTOM => Heroicon::OutlinedPencilSquare,
                            ])
                            ->tooltips([
                                CustomerOrder::TYPE_READY_MADE => 'Ambil dari stok barang jadi yang tersedia',
                                CustomerOrder::TYPE_CUSTOM => 'Buat sesuai ukuran & bahan pilihan pelanggan',
                            ])
                            ->helperText('Pilih Custom untuk gorden sesuai ukuran jendela pelanggan.')
                            ->required()
                            ->validationMessages([
                                'required' => 'Pilih jenis pesanan: Barang Jadi atau Custom.',
                            ])
                            ->inline()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if ($state === CustomerOrder::TYPE_READY_MADE) {
                                    $set('payment_type', CustomerOrder::PAYMENT_TYPE_FULL);
                                }
                            })
                            ->disabled(fn (?CustomerOrder $record): bool => $record !== null && ! $record->isPending())
                            ->dehydrated()
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Catatan Pesanan')
                            ->helperText('Opsional. Contoh: warna favorit, waktu pasang, catatan khusus.')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                View::make('filament.components.custom-order-guide')
                    ->viewData(fn (Get $get): array => self::customOrderGuideState($get))
                    ->visible(fn (Get $get): bool => $get('order_type') === CustomerOrder::TYPE_CUSTOM)
                    ->key(fn (Get $get): string => 'guide-' . md5(json_encode([
                        $get('product_name'),
                        $get('window_dimensions'),
                        $get('payment_type'),
                        self::calculateOrderTotal($get),
                    ])))
                    ->columnSpanFull(),
                Section::make('Pilih Barang Jadi')
                    ->description('Pilih barang jadi dari stok (hasil produksi kain & perlengkapan). Bisa lebih dari satu. Lihat spesifikasi komposisi di bawah pilihan.')
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->iconColor('primary')
                    ->visible(fn (Get $get): bool => $get('order_type') === CustomerOrder::TYPE_READY_MADE)
                    ->schema([
                        Repeater::make('ready_made_items')
                            ->label('Daftar Barang Jadi')
                            ->live()
                            ->schema([
                                Select::make('finished_good_stock_id')
                                    ->label('Barang Jadi')
                                    ->options(fn (Get $get): array => self::availableFinishedGoodOptions($get))
                                    ->searchable()
                                    ->required()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set): void {
                                        if (blank($state)) {
                                            $set('unit_selling_price', 0);

                                            return;
                                        }

                                        $stock = FinishedGoodStock::query()->find($state);
                                        $set('unit_selling_price', (float) ($stock?->unit_selling_price ?? 0));
                                    })
                                    ->belowContent(function (Get $get): ?HtmlString {
                                        if (blank($get('finished_good_stock_id'))) {
                                            return null;
                                        }

                                        return new HtmlString(
                                            view('filament.components.finished-good-stock-specs', [
                                                'stockId' => $get('finished_good_stock_id'),
                                            ])->render()
                                        );
                                    })
                                    ->columnSpanFull(),
                                TextInput::make('quantity')
                                    ->label('Jumlah')
                                    ->required()
                                    ->positiveInteger()
                                    ->default(1)
                                    ->suffix('unit')
                                    ->live(),
                                TextInput::make('unit_selling_price')
                                    ->label('Harga / Unit')
                                    ->required()
                                    ->nonNegativeMoney()
                                    ->prefix('Rp')
                                    ->live()
                                    ->helperText('Mengikuti harga jual barang jadi di stok.'),
                                Hidden::make('kind')
                                    ->default('finished_good')
                                    ->dehydrated(false),
                            ])
                            ->columns(2)
                            ->grid(1)
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel('Tambah Barang Jadi')
                            ->itemLabel(fn (array $state): ?string => self::readyMadeItemLabel($state))
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(1),
                Section::make('Ringkasan Pesanan')
                    ->description('Total dari barang jadi + bahan tambahan (hook/ring, batang, aksesoris).')
                    ->icon(Heroicon::OutlinedCalculator)
                    ->iconColor('primary')
                    ->visible(fn (Get $get): bool => $get('order_type') === CustomerOrder::TYPE_READY_MADE)
                    ->schema([
                        View::make('filament.components.ready-made-order-table')
                            ->viewData(fn (Get $get): array => [
                                'items' => self::readyMadeSummaryItems($get),
                            ])
                            ->key(fn (Get $get): string => 'rm-' . md5(json_encode([
                                $get('ready_made_items'),
                                $get('ready_made_addons'),
                            ])))
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(1),
                Section::make('Tambah Bahan (Opsional)')
                    ->description('Tambahkan hook & ring, batang, atau aksesoris dari stok bahan. Bukan bagian komposisi jahit barang jadi.')
                    ->icon(Heroicon::OutlinedCube)
                    ->iconColor('primary')
                    ->visible(fn (Get $get): bool => $get('order_type') === CustomerOrder::TYPE_READY_MADE)
                    ->schema([
                        Repeater::make('ready_made_addons')
                            ->label('Daftar Bahan Tambahan')
                            ->live()
                            ->schema([
                                Select::make('spec_category_id')
                                    ->label('Kategori')
                                    ->options(fn (): array => self::readyMadeAddonCategoryOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->dehydrated(false)
                                    ->placeholder('Semua kategori')
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('spec_sub_category_id', null);
                                        $set('material_stock_id', null);
                                        $set('unit_selling_price', 0);
                                    }),
                                Select::make('spec_sub_category_id')
                                    ->label('Sub-kategori')
                                    ->options(fn (Get $get): array => self::readyMadeAddonSubCategoryOptions($get))
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->dehydrated(false)
                                    ->placeholder('Semua sub-kategori')
                                    ->visible(fn (Get $get): bool => self::readyMadeAddonSubCategoryOptions($get) !== [])
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('material_stock_id', null);
                                        $set('unit_selling_price', 0);
                                    }),
                                Select::make('material_stock_id')
                                    ->label('Bahan')
                                    ->options(fn (Get $get): array => self::readyMadeAddonMaterialOptions($get))
                                    ->searchable()
                                    ->required()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set): void {
                                        $stock = filled($state)
                                            ? MaterialStock::query()->with('material.unit')->find($state)
                                            : null;
                                        $set('unit_selling_price', (float) ($stock?->selling_price ?? 0));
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
                                TextInput::make('quantity')
                                    ->label('Jumlah')
                                    ->required()
                                    ->nonNegativeDecimal()
                                    ->minValue(0.01)
                                    ->default(1)
                                    ->live()
                                    ->suffix(fn (Get $get): string => self::unitCodeForStockId($get('material_stock_id'))),
                                TextInput::make('unit_selling_price')
                                    ->label('Harga / Unit')
                                    ->required()
                                    ->nonNegativeMoney()
                                    ->prefix('Rp')
                                    ->live()
                                    ->helperText('Mengikuti harga jual stok bahan.'),
                            ])
                            ->columns(2)
                            ->grid(1)
                            ->defaultItems(0)
                            ->addActionLabel('Tambah Bahan')
                            ->itemLabel(fn (array $state): ?string => self::readyMadeAddonItemLabel($state))
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Section::make('Detail Pesanan Custom')
                    ->description('Langkah 1–3 — Isi model, ukuran jendela, bahan, lalu cek bon estimasi di bawah.')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconColor('primary')
                    ->visible(fn (Get $get): bool => $get('order_type') === CustomerOrder::TYPE_CUSTOM)
                    ->schema([
                        TextInput::make('product_name')
                            ->label('Model Gorden')
                            ->placeholder('Contoh: Gorden Blackout Ruang Tamu')
                            ->helperText('Langkah 1: beri nama model sesuai permintaan pelanggan.')
                            ->required()
                            ->validationMessages([
                                'required' => 'Isi model gorden terlebih dahulu.',
                            ])
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('quantity')
                            ->label('Total Jendela')
                            ->helperText('Jumlah jendela yang diukur. Baris spesifikasi di bawah menyesuaikan otomatis.')
                            ->required()
                            ->positiveInteger()
                            ->default(1)
                            ->minValue(1)
                            ->maxValue(50)
                            ->suffix('jendela')
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                                self::syncWindowDimensionRows($set, $get, (int) ($state ?: 1));
                                self::syncCustomPricingFromWindows($set, $get);
                            }),
                        Repeater::make('window_dimensions')
                            ->label('Spesifikasi per Jendela')
                            ->helperText('Langkah 2: buka tiap jendela → isi lebar → pilih bahan. Untuk kain, jumlah terpakai otomatis (lebar × 2). Bahan lain (rel, hook, dll.) isi jumlahnya manual.')
                            ->schema([
                                TextInput::make('width')
                                    ->label('Lebar Jendela')
                                    ->placeholder('Contoh: 2.5')
                                    ->helperText('Wajib. Dipakai untuk menghitung penghabisan kain.')
                                    ->required()
                                    ->validationMessages([
                                        'required' => 'Isi lebar jendela.',
                                        'min' => 'Lebar jendela minimal 0,01 m.',
                                    ])
                                    ->nonNegativeDecimal()
                                    ->minValue(0.01)
                                    ->suffix('m')
                                    ->live(onBlur: true),
                                TextInput::make('height')
                                    ->label('Tinggi Jendela')
                                    ->placeholder('Opsional')
                                    ->helperText('Opsional, untuk catatan ukuran saja.')
                                    ->nonNegativeDecimal()
                                    ->minValue(0.01)
                                    ->suffix('m'),
                                Repeater::make('materials')
                                    ->label('Bahan untuk jendela ini')
                                    ->helperText('Urutan saran: pilih Kategori → Sub-kategori → (opsional) merek/warna → Bahan. Minimal 1 bahan per jendela.')
                                    ->live()
                                    ->schema([
                                        Select::make('spec_category_id')
                                            ->label('Kategori')
                                            ->options(fn (): array => self::materialCategoryOptions())
                                            ->searchable()
                                            ->native(false)
                                            ->live()
                                            ->dehydrated(false)
                                            ->placeholder('Semua kategori')
                                            ->helperText('Saring dulu agar daftar bahan lebih pendek.')
                                            ->afterStateUpdated(function (Set $set): void {
                                                $set('spec_sub_category_id', null);
                                                $set('spec_brand', null);
                                                $set('spec_color', null);
                                                $set('spec_pattern', null);
                                                $set('material_stock_id', null);
                                            }),
                                        Select::make('spec_sub_category_id')
                                            ->label('Sub-kategori')
                                            ->options(fn (Get $get): array => self::materialSubCategoryOptions($get))
                                            ->searchable()
                                            ->native(false)
                                            ->live()
                                            ->dehydrated(false)
                                            ->placeholder('Semua sub-kategori')
                                            ->visible(fn (Get $get): bool => self::materialSubCategoryOptions($get) !== [])
                                            ->afterStateUpdated(function (Set $set): void {
                                                $set('spec_brand', null);
                                                $set('spec_color', null);
                                                $set('spec_pattern', null);
                                                $set('material_stock_id', null);
                                            }),
                                        Select::make('spec_brand')
                                            ->label('Merek')
                                            ->options(fn (Get $get): array => self::specFilterOptions($get, 'brand'))
                                            ->searchable()
                                            ->native(false)
                                            ->live()
                                            ->dehydrated(false)
                                            ->placeholder('Semua merek')
                                            ->visible(fn (Get $get): bool => self::specFilterOptions($get, 'brand') !== [])
                                            ->afterStateUpdated(function (Set $set): void {
                                                $set('material_stock_id', null);
                                            }),
                                        Select::make('spec_color')
                                            ->label('Warna')
                                            ->options(fn (Get $get): array => self::specFilterOptions($get, 'color'))
                                            ->searchable()
                                            ->native(false)
                                            ->live()
                                            ->dehydrated(false)
                                            ->placeholder('Semua warna')
                                            ->visible(fn (Get $get): bool => self::specFilterOptions($get, 'color') !== [])
                                            ->afterStateUpdated(function (Set $set): void {
                                                $set('material_stock_id', null);
                                            }),
                                        Select::make('spec_pattern')
                                            ->label('Motif')
                                            ->options(fn (Get $get): array => self::specFilterOptions($get, 'pattern'))
                                            ->searchable()
                                            ->native(false)
                                            ->live()
                                            ->dehydrated(false)
                                            ->placeholder('Semua motif')
                                            ->visible(fn (Get $get): bool => self::specFilterOptions($get, 'pattern') !== [])
                                            ->afterStateUpdated(function (Set $set): void {
                                                $set('material_stock_id', null);
                                            }),
                                        Select::make('material_stock_id')
                                            ->label('Bahan')
                                            ->options(fn (Get $get): array => self::availableWindowMaterialStockOptions($get))
                                            ->searchable()
                                            ->required()
                                            ->validationMessages([
                                                'required' => 'Pilih bahan untuk jendela ini.',
                                            ])
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function ($state, Set $set): void {
                                                self::syncSpecFiltersFromStock($set, $state);

                                                if (self::isFabricStockId($state)) {
                                                    $set('quantity_used', null);
                                                }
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
                                        Placeholder::make('fabric_usage_note')
                                            ->label('Jumlah Terpakai')
                                            ->content(function (Get $get): string {
                                                $width = NumericFormInput::normalizeDecimal($get('../width') ?? null);

                                                if ($width === null || $width <= 0) {
                                                    return 'Otomatis: lebar jendela × 2. Isi lebar jendela di atas dulu.';
                                                }

                                                $qty = round($width * 2, 2);

                                                return 'Otomatis (lebar × 2): '
                                                    . MaterialCategoryFields::formatMeasure($qty) . ' m — tidak perlu diisi manual.';
                                            })
                                            ->visible(fn (Get $get): bool => self::isFabricStockId($get('material_stock_id')))
                                            ->columnSpanFull(),
                                        TextInput::make('quantity_used')
                                            ->label('Jumlah Terpakai')
                                            ->required(fn (Get $get): bool => filled($get('material_stock_id'))
                                                && ! self::isFabricStockId($get('material_stock_id')))
                                            ->validationMessages([
                                                'required' => 'Isi jumlah terpakai untuk bahan non-kain (rel, hook, dll.).',
                                                'min' => 'Jumlah terpakai minimal 0,01.',
                                            ])
                                            ->nonNegativeDecimal()
                                            ->minValue(0.01)
                                            ->live(onBlur: true)
                                            ->suffix(fn (Get $get): string => self::unitCodeForStockId($get('material_stock_id')))
                                            ->helperText('Wajib untuk bahan non-kain. Contoh: 1 pcs rel, 20 pcs hook.')
                                            ->visible(fn (Get $get): bool => filled($get('material_stock_id'))
                                                && ! self::isFabricStockId($get('material_stock_id')))
                                            ->dehydrated(fn (Get $get): bool => filled($get('material_stock_id'))
                                                && ! self::isFabricStockId($get('material_stock_id')))
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->defaultItems(1)
                                    ->minItems(1)
                                    ->addActionLabel('Tambah Bahan')
                                    ->itemLabel(fn (array $state): ?string => self::customMaterialItemLabel($state))
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->defaultItems(1)
                            ->minItems(1)
                            ->maxItems(50)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->collapsible()
                            ->collapsed(false)
                            ->itemLabel(function (array $state): string {
                                $width = NumericFormInput::normalizeDecimal($state['width'] ?? null);
                                $height = NumericFormInput::normalizeDecimal($state['height'] ?? null);
                                $materialCount = collect($state['materials'] ?? [])
                                    ->filter(fn ($m) => filled($m['material_stock_id'] ?? null))
                                    ->count();
                                $label = 'Jendela';

                                if ($width !== null && $width > 0) {
                                    $label .= ' · L ' . MaterialCategoryFields::formatMeasure($width) . ' m';
                                } else {
                                    $label .= ' · belum isi lebar';
                                }

                                if ($height !== null && $height > 0) {
                                    $label .= ' × T ' . MaterialCategoryFields::formatMeasure($height) . ' m';
                                }

                                if ($materialCount > 0) {
                                    $label .= " · {$materialCount} bahan";
                                } else {
                                    $label .= ' · belum pilih bahan';
                                }

                                return $label;
                            })
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                                $count = count($state ?? []);

                                if ($count > 0) {
                                    $set('quantity', $count);
                                }

                                self::syncCustomPricingFromWindows($set, $get);
                            })
                            ->columnSpanFull(),
                        View::make('filament.components.custom-order-bon-summary')
                            ->viewData(fn (Get $get): array => self::buildCustomOrderBonSummary($get))
                            ->key(fn (Get $get): string => 'custom-bon-' . md5(json_encode([
                                $get('product_name'),
                                $get('window_dimensions'),
                                $get('quantity'),
                            ])))
                            ->columnSpanFull(),
                        Hidden::make('unit_selling_price')
                            ->default(0)
                            ->dehydrated(fn (Get $get): bool => $get('order_type') === CustomerOrder::TYPE_CUSTOM)
                            ->dehydrateStateUsing(fn (Get $get): float => self::buildCustomOrderBonSummary($get)['unitSellingPrice']),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
                Section::make('Pembayaran')
                    ->description(fn (Get $get): string => $get('order_type') === CustomerOrder::TYPE_READY_MADE
                        ? 'Langkah terakhir — Simpan pesanan, lalu cetak bon langsung (tanpa unggah bukti).'
                        : 'Langkah 4 — Pilih cara bayar. Simpan pesanan untuk langsung cetak bon (DP atau lunas), tanpa unggah bukti.')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->iconColor('primary')
                    ->visible(fn (Get $get): bool => filled($get('order_type')) && self::calculateOrderTotal($get) > 0)
                    ->schema([
                        View::make('filament.components.order-payment-summary')
                            ->viewData(function (Get $get): array {
                                $total = self::calculateOrderTotal($get);

                                return [
                                    'total' => $total,
                                    'paymentType' => $get('order_type') === CustomerOrder::TYPE_READY_MADE
                                        ? CustomerOrder::PAYMENT_TYPE_FULL
                                        : ($get('payment_type') ?? CustomerOrder::PAYMENT_TYPE_FULL),
                                    'downPayment' => CustomerOrderPayment::requiredDownPayment($total),
                                    'remaining' => $total - CustomerOrderPayment::requiredDownPayment($total),
                                    'orderType' => $get('order_type'),
                                ];
                            })
                            ->key(fn (Get $get): string => 'pay-' . md5(json_encode([
                                $get('order_type'),
                                $get('ready_made_items'),
                                $get('ready_made_addons'),
                                $get('unit_selling_price'),
                                $get('quantity'),
                                $get('window_dimensions'),
                                $get('payment_type'),
                            ])))
                            ->columnSpanFull(),
                        ToggleButtons::make('payment_type')
                            ->label('Cara Pembayaran')
                            ->options(fn (Get $get): array => $get('order_type') === CustomerOrder::TYPE_READY_MADE
                                ? [CustomerOrder::PAYMENT_TYPE_FULL => 'Lunas']
                                : [
                                    CustomerOrder::PAYMENT_TYPE_FULL => 'Lunas',
                                    CustomerOrder::PAYMENT_TYPE_INSTALLMENT => 'Dicicil (DP 50%)',
                                ])
                            ->icons([
                                CustomerOrder::PAYMENT_TYPE_FULL => Heroicon::OutlinedCheckCircle,
                                CustomerOrder::PAYMENT_TYPE_INSTALLMENT => Heroicon::OutlinedClock,
                            ])
                            ->helperText(fn (Get $get): string => $get('order_type') === CustomerOrder::TYPE_READY_MADE
                                ? 'Barang jadi selalu lunas. Setelah simpan, langsung cetak bon.'
                                : 'Lunas = cetak bon penuh. Dicicil = cetak bon DP dulu; pelunasan nanti juga cetak bon tanpa unggah bukti.')
                            ->default(CustomerOrder::PAYMENT_TYPE_FULL)
                            ->required()
                            ->inline()
                            ->live()
                            ->disabled(fn (?CustomerOrder $record): bool => $record !== null && ! $record->isPending())
                            ->dehydrated()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function calculateOrderTotal(Get $get): float
    {
        if ($get('order_type') === CustomerOrder::TYPE_READY_MADE) {
            $finished = collect($get('ready_made_items') ?? [])->sum(
                fn (array $item): float => (int) ($item['quantity'] ?? 0) * (NumericFormInput::normalizeMoney($item['unit_selling_price'] ?? null) ?? 0),
            );

            $addons = collect($get('ready_made_addons') ?? [])->sum(function (array $item): float {
                $qty = NumericFormInput::normalizeDecimal($item['quantity'] ?? null) ?? 0;

                return $qty * (NumericFormInput::normalizeMoney($item['unit_selling_price'] ?? null) ?? 0);
            });

            return round((float) $finished + (float) $addons, 2);
        }

        if ($get('order_type') !== CustomerOrder::TYPE_CUSTOM) {
            return 0;
        }

        return self::buildCustomOrderBonSummary($get)['orderTotal'];
    }

    /**
     * Status langkah panduan pesanan custom (mulai dari model & jendela).
     *
     * @return array{
     *     hasProductName: bool,
     *     hasWindowsSized: bool,
     *     hasMaterials: bool,
     *     hasEstimate: bool,
     *     hasPayment: bool
     * }
     */
    public static function customOrderGuideState(Get $get): array
    {
        $windows = collect($get('window_dimensions') ?? []);
        $sized = $windows->isNotEmpty() && $windows->every(
            function ($window): bool {
                $width = NumericFormInput::normalizeDecimal(is_array($window) ? ($window['width'] ?? null) : null);

                return $width !== null && $width > 0;
            },
        );
        $hasMaterials = $windows->isNotEmpty() && $windows->every(
            function ($window): bool {
                $materials = is_array($window) ? ($window['materials'] ?? []) : [];

                return collect($materials)->contains(fn ($material): bool => filled(is_array($material) ? ($material['material_stock_id'] ?? null) : null));
            },
        );

        return [
            'hasProductName' => filled($get('product_name')),
            'hasWindowsSized' => $sized,
            'hasMaterials' => $hasMaterials,
            'hasEstimate' => self::calculateOrderTotal($get) > 0,
            'hasPayment' => filled($get('payment_type')) && self::calculateOrderTotal($get) > 0,
        ];
    }

    /**
     * Rincian bon estimasi dari spesifikasi jendela + bahan.
     *
     * @return array{
     *     windows: list<array{
     *         index: int,
     *         width: float,
     *         height: float|null,
     *         materials: list<array{name: string, specs: string|null, quantity: float, unit: string, unit_price: float, subtotal: float}>
     *     }>,
     *     totalWidth: float,
     *     materialCost: float,
     *     unitSellingPrice: float,
     *     orderTotal: float,
     *     windowCount: int,
     *     productName: string|null
     * }
     */
    public static function buildCustomOrderBonSummary(Get $get): array
    {
        $rawWindows = $get('window_dimensions') ?? [];
        $normalized = self::normalizeWindowDimensions($rawWindows);
        $windowCount = count($normalized);

        $stockIds = collect($normalized)
            ->flatMap(fn (array $window) => collect($window['materials'])->pluck('material_stock_id'))
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $stocks = $stockIds->isEmpty()
            ? collect()
            : MaterialStock::query()
                ->with(['material.unit', 'material.category', 'material.subCategory'])
                ->whereIn('id', $stockIds)
                ->get()
                ->keyBy('id');

        $windows = [];
        $materialCost = 0.0;

        foreach (array_values($normalized) as $index => $window) {
            $materials = [];

            foreach ($window['materials'] as $material) {
                $stock = $stocks->get($material['material_stock_id']);

                if (! $stock) {
                    continue;
                }

                $unitPrice = (float) $stock->selling_price;
                $quantity = self::materialUsageQuantity($material, (float) $window['width'], $stock);

                if ($quantity <= 0) {
                    continue;
                }

                $subtotal = round($quantity * $unitPrice, 2);
                $materialCost += $subtotal;

                $materials[] = [
                    'name' => $stock->material?->name ?? 'Bahan',
                    'specs' => self::materialSpecsPlainText($stock),
                    'quantity' => $quantity,
                    'unit' => $stock->material?->unit?->code ?? '',
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $windows[] = [
                'index' => $index + 1,
                'width' => (float) $window['width'],
                'height' => $window['height'],
                'materials' => $materials,
            ];
        }

        $materialCost = round($materialCost, 2);
        $unitSellingPrice = ($windowCount > 0 && $materialCost > 0)
            ? round($materialCost / $windowCount, 2)
            : 0.0;

        return [
            'windows' => $windows,
            'totalWidth' => self::totalWindowsWidth($rawWindows),
            'materialCost' => $materialCost,
            'unitSellingPrice' => $unitSellingPrice,
            'orderTotal' => $materialCost,
            'windowCount' => $windowCount,
            'productName' => filled($get('product_name')) ? (string) $get('product_name') : null,
        ];
    }

    protected static function syncCustomPricingFromWindows(Set $set, Get $get): void
    {
        if ($get('order_type') !== CustomerOrder::TYPE_CUSTOM) {
            return;
        }

        $summary = self::buildCustomOrderBonSummary($get);
        $set('unit_selling_price', $summary['unitSellingPrice']);
    }

    protected static function isFabricStockId(mixed $stockId): bool
    {
        $id = (int) ($stockId ?: 0);

        if ($id < 1) {
            return false;
        }

        static $cache = [];

        if (! array_key_exists($id, $cache)) {
            $stock = MaterialStock::query()->with('material.category')->find($id);
            $cache[$id] = MaterialCategoryFields::isFabricMaterial($stock?->material);
        }

        return $cache[$id];
    }

    protected static function unitCodeForStockId(mixed $stockId): string
    {
        $id = (int) ($stockId ?: 0);

        if ($id < 1) {
            return '';
        }

        return MaterialStock::query()
            ->with('material.unit')
            ->find($id)
            ?->material
            ?->unit
            ?->code ?? '';
    }

    /**
     * Kain: qty = lebar jendela × 2. Bahan lain: qty dari input manual.
     *
     * @param  array{material_stock_id: int, quantity_used?: float|null}  $material
     */
    public static function materialUsageQuantity(array $material, float $windowWidth, MaterialStock $stock): float
    {
        if (MaterialCategoryFields::isFabricMaterial($stock->material)) {
            return round($windowWidth * 2, 2);
        }

        return round(NumericFormInput::normalizeDecimal($material['quantity_used'] ?? null) ?? 0, 2);
    }

    /**
     * Validasi jumlah terpakai non-kain sudah diisi (pesan terarah ke baris form).
     *
     * @param  array<int, array<string, mixed>>  $windows
     */
    public static function assertWindowMaterialUsages(array $windows): void
    {
        $rawWindows = array_values($windows);
        $normalized = self::normalizeWindowDimensions($windows);
        $stockIds = collect($normalized)
            ->flatMap(fn (array $window) => collect($window['materials'])->pluck('material_stock_id'))
            ->unique()
            ->values();

        $stocks = $stockIds->isEmpty()
            ? collect()
            : MaterialStock::query()
                ->with(['material.category'])
                ->whereIn('id', $stockIds)
                ->get()
                ->keyBy('id');

        foreach (array_values($normalized) as $index => $window) {
            $rawMaterials = array_values($rawWindows[$index]['materials'] ?? []);

            foreach (array_values($window['materials']) as $materialIndex => $material) {
                $stock = $stocks->get($material['material_stock_id']);

                if (! $stock) {
                    continue;
                }

                $quantity = self::materialUsageQuantity($material, (float) $window['width'], $stock);

                if ($quantity > 0) {
                    continue;
                }

                $name = $stock->material?->name ?? 'bahan';
                $rawIndex = array_key_exists($materialIndex, $rawMaterials)
                    ? $materialIndex
                    : 0;

                throw ValidationException::withMessages([
                    "window_dimensions.{$index}.materials.{$rawIndex}.quantity_used" => "Isi jumlah terpakai untuk {$name} pada jendela " . ($index + 1) . ' (bahan non-kain wajib diisi manual).',
                ]);
            }
        }
    }

    protected static function materialSpecsPlainText(MaterialStock $stock): ?string
    {
        $material = $stock->material;

        if (! $material) {
            return null;
        }

        $parts = [];

        if (filled($material->brand)) {
            $parts[] = 'Merek: ' . $material->brand;
        }

        if (filled($material->color)) {
            $parts[] = 'Warna: ' . $material->color;
        }

        if (filled($material->pattern)) {
            $parts[] = 'Motif: ' . $material->pattern;
        }

        if (filled($material->subCategory?->name)) {
            $parts[] = 'Sub: ' . $material->subCategory->name;
        }

        if (filled($material->width_cm)) {
            $parts[] = 'Lebar: ' . MaterialCategoryFields::formatMeasure($material->width_cm) . ' m';
        }

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * @return list<array{name: string, quantity: float|int, unit_price: float, subtotal: float, stock: int|float|null, kind: string, quantity_unit?: string}>
     */
    public static function readyMadeSummaryItems(Get $get): array
    {
        $finished = collect($get('ready_made_items') ?? [])
            ->map(function (array $item): ?array {
                $stockId = (int) ($item['finished_good_stock_id'] ?? 0);
                $quantity = (int) ($item['quantity'] ?? 0);
                $unitPrice = NumericFormInput::normalizeMoney($item['unit_selling_price'] ?? null) ?? 0;

                if ($stockId < 1 || $quantity < 1) {
                    return null;
                }

                $stock = FinishedGoodStock::query()->find($stockId);

                return [
                    'kind' => 'finished_good',
                    'name' => $stock?->product_name ?? 'Barang jadi',
                    'quantity' => $quantity,
                    'quantity_unit' => 'unit',
                    'unit_price' => $unitPrice,
                    'subtotal' => $quantity * $unitPrice,
                    'stock' => $stock?->stock,
                ];
            })
            ->filter()
            ->values();

        $addons = collect($get('ready_made_addons') ?? [])
            ->map(function (array $item): ?array {
                $stockId = (int) ($item['material_stock_id'] ?? 0);
                $quantity = NumericFormInput::normalizeDecimal($item['quantity'] ?? null) ?? 0;
                $unitPrice = NumericFormInput::normalizeMoney($item['unit_selling_price'] ?? null) ?? 0;

                if ($stockId < 1 || $quantity <= 0) {
                    return null;
                }

                $stock = MaterialStock::query()->with(['material.unit', 'material.category'])->find($stockId);
                $unit = $stock?->material?->unit?->code ?? '';
                $category = $stock?->material?->category?->name;
                $name = $stock?->material?->name ?? 'Bahan';

                if (filled($category)) {
                    $name = "{$category}: {$name}";
                }

                return [
                    'kind' => 'addon',
                    'name' => $name,
                    'quantity' => $quantity,
                    'quantity_unit' => $unit !== '' ? $unit : 'unit',
                    'unit_price' => $unitPrice,
                    'subtotal' => round($quantity * $unitPrice, 2),
                    'stock' => $stock?->stock,
                ];
            })
            ->filter()
            ->values();

        return $finished->concat($addons)->values()->all();
    }

    protected static function readyMadeAddonItemLabel(array $state): ?string
    {
        $stockId = (int) ($state['material_stock_id'] ?? 0);

        if ($stockId < 1) {
            return 'Bahan tambahan baru';
        }

        $stock = MaterialStock::query()->with(['material.unit', 'material.category'])->find($stockId);
        $name = $stock?->material?->name ?? 'Bahan';
        $qty = NumericFormInput::normalizeDecimal($state['quantity'] ?? null);
        $unit = $stock?->material?->unit?->code ?? '';

        if ($qty !== null && $qty > 0) {
            return $name . ' · ' . MaterialCategoryFields::formatMeasure($qty) . ($unit !== '' ? " {$unit}" : '');
        }

        return $name;
    }

    /**
     * @return array<int|string, string>
     */
    protected static function readyMadeAddonCategoryOptions(): array
    {
        return MaterialCategory::query()
            ->where('is_active', true)
            ->whereIn('slug', MaterialCategoryFields::READY_MADE_ADDON_CATEGORY_SLUGS)
            ->whereHas('materials', function ($query): void {
                $query->where('is_active', true)->whereHas('materialStock');
            })
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int|string, string>
     */
    protected static function readyMadeAddonSubCategoryOptions(Get $get): array
    {
        $query = MaterialSubCategory::query()
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->whereIn('slug', MaterialCategoryFields::READY_MADE_ADDON_CATEGORY_SLUGS));

        if (filled($get('spec_category_id'))) {
            $query->where('material_category_id', (int) $get('spec_category_id'));
        }

        return $query
            ->whereHas('materials', function ($query): void {
                $query->where('is_active', true)->whereHas('materialStock');
            })
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int|string, string>
     */
    protected static function readyMadeAddonMaterialOptions(Get $get): array
    {
        $query = MaterialStock::query()
            ->with(['material.unit', 'material.category'])
            ->whereHas('material', function ($query) use ($get): void {
                $query->where('is_active', true)
                    ->whereHas('category', fn ($query) => $query->whereIn('slug', MaterialCategoryFields::READY_MADE_ADDON_CATEGORY_SLUGS));

                if (filled($get('spec_category_id'))) {
                    $query->where('material_category_id', (int) $get('spec_category_id'));
                }

                if (filled($get('spec_sub_category_id'))) {
                    $query->where('material_sub_category_id', (int) $get('spec_sub_category_id'));
                }
            });

        $allOptions = $query
            ->get()
            ->mapWithKeys(function (MaterialStock $stock): array {
                $unit = $stock->material?->unit?->code ?? '';
                $stockLabel = 'Stok: ' . MaterialCategoryFields::formatMeasure($stock->stock)
                    . ($unit !== '' ? " {$unit}" : '');
                $category = $stock->material?->category?->name;
                $name = $stock->material?->name ?? "Bahan #{$stock->id}";

                if (filled($category)) {
                    $name = "[{$category}] {$name}";
                }

                return [$stock->id => "{$name} — {$stockLabel}"];
            })
            ->all();

        return RepeaterOptionFilter::excludeSelected(
            $allOptions,
            $get('../../ready_made_addons') ?? [],
            'material_stock_id',
            $get('material_stock_id'),
        );
    }

    protected static function readyMadeItemLabel(array $state): ?string
    {
        $stockId = (int) ($state['finished_good_stock_id'] ?? 0);

        if ($stockId < 1) {
            return 'Barang baru';
        }

        $stock = FinishedGoodStock::query()->find($stockId);
        $qty = (int) ($state['quantity'] ?? 0);

        return $qty > 0
            ? ($stock?->product_name ?? 'Barang') . " · {$qty} unit"
            : ($stock?->product_name ?? 'Barang');
    }

    protected static function customMaterialItemLabel(array $state): ?string
    {
        $stockId = (int) ($state['material_stock_id'] ?? 0);

        if ($stockId < 1) {
            return 'Bahan baru';
        }

        $stock = MaterialStock::query()->with(['material.unit', 'material.category'])->find($stockId);
        $name = $stock?->material?->name ?? 'Bahan';

        if (MaterialCategoryFields::isFabricMaterial($stock?->material)) {
            return $name . ' · otomatis (lebar × 2)';
        }

        $qty = NumericFormInput::normalizeDecimal($state['quantity_used'] ?? null);
        $unit = $stock?->material?->unit?->code ?? '';

        if ($qty !== null && $qty > 0) {
            return $name . ' · ' . MaterialCategoryFields::formatMeasure($qty) . ($unit !== '' ? " {$unit}" : '');
        }

        return $name;
    }

    /**
     * @return array<int|string, string>
     */
    private static function availableFinishedGoodOptions(Get $get): array
    {
        $allOptions = FinishedGoodStock::query()
            ->where('stock', '>', 0)
            ->orderBy('product_name')
            ->get()
            ->mapWithKeys(fn (FinishedGoodStock $stock): array => [
                $stock->id => "{$stock->product_name} · Stok: {$stock->stock} unit",
            ])
            ->all();

        return RepeaterOptionFilter::excludeSelected(
            $allOptions,
            $get('../../ready_made_items') ?? [],
            'finished_good_stock_id',
            $get('finished_good_stock_id'),
        );
    }

    /**
     * Opsi bahan di dropdown, disaring oleh kategori/sub-kategori/merek/warna/motif.
     *
     * @return array<int|string, string>
     */
    private static function availableWindowMaterialStockOptions(Get $get): array
    {
        $query = MaterialStock::query()
            ->with(['material.unit', 'material.category', 'material.subCategory'])
            ->whereHas('material', function ($query) use ($get): void {
                $query->where('is_active', true);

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
            ->mapWithKeys(fn (MaterialStock $stock): array => [
                $stock->id => self::materialStockDropdownLabel($stock),
            ])
            ->all();

        return RepeaterOptionFilter::excludeSelected(
            $allOptions,
            $get('../../materials') ?? [],
            'material_stock_id',
            $get('material_stock_id'),
        );
    }

    /**
     * @return array<int|string, string>
     */
    private static function materialCategoryOptions(): array
    {
        return MaterialCategory::query()
            ->where('is_active', true)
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
    private static function materialSubCategoryOptions(Get $get): array
    {
        $query = MaterialSubCategory::query()
            ->where('is_active', true)
            ->whereHas('materials', function ($query) use ($get): void {
                $query->where('is_active', true)
                    ->whereHas('materialStock');

                if (filled($get('spec_category_id'))) {
                    $query->where('material_category_id', (int) $get('spec_category_id'));
                }
            });

        if (filled($get('spec_category_id'))) {
            $query->where('material_category_id', (int) $get('spec_category_id'));
        }

        return $query
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Opsi filter spesifikasi (merek/warna/motif) berdasarkan filter lain yang sudah dipilih.
     *
     * @return array<string, string>
     */
    private static function specFilterOptions(Get $get, string $field): array
    {
        if (! in_array($field, ['brand', 'color', 'pattern'], true)) {
            return [];
        }

        $query = Material::query()
            ->where('is_active', true)
            ->whereNotNull($field)
            ->where($field, '!=', '');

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

    protected static function materialStockDropdownLabel(MaterialStock $stock): string
    {
        $name = $stock->material?->name ?? "Bahan #{$stock->id}";
        $unit = $stock->material?->unit?->code ?? '';
        $stockLabel = MaterialCategoryFields::formatMeasure($stock->stock)
            . ($unit !== '' ? " {$unit}" : '');

        return "{$name} · Stok {$stockLabel}";
    }

    /**
     * Menyesuaikan jumlah baris jendela dengan Total Jendela (ukuran + bahan).
     */
    public static function syncWindowDimensionRows(Set $set, Get $get, int $count): void
    {
        $count = max(1, min(50, $count));
        $existing = array_values($get('window_dimensions') ?? []);
        $rows = [];

        for ($i = 0; $i < $count; $i++) {
            $materials = $existing[$i]['materials'] ?? [['material_stock_id' => null, 'quantity_used' => null]];
            $materials = collect($materials)
                ->map(fn ($material): array => [
                    'material_stock_id' => is_array($material) ? ($material['material_stock_id'] ?? null) : null,
                    'quantity_used' => is_array($material) ? ($material['quantity_used'] ?? null) : null,
                ])
                ->values()
                ->all();

            $rows[] = [
                'width' => $existing[$i]['width'] ?? null,
                'height' => $existing[$i]['height'] ?? null,
                'materials' => $materials !== []
                    ? $materials
                    : [['material_stock_id' => null, 'quantity_used' => null]],
            ];
        }

        $set('window_dimensions', $rows);
        $set('quantity', $count);
    }

    /**
     * Total lebar semua jendela.
     *
     * @param  array<int, array<string, mixed>>  $windows
     */
    public static function totalWindowsWidth(array $windows): float
    {
        return round(collect(self::normalizeWindowDimensions($windows))->sum('width'), 2);
    }

    /**
     * Normalisasi ukuran + bahan per jendela.
     * Kain: qty otomatis lebar × 2. Non-kain: qty dari quantity_used.
     *
     * @param  array<int, array<string, mixed>>|null  $windows
     * @return list<array{width: float, height: float|null, materials: list<array{material_stock_id: int, quantity_used: float|null}>}>
     */
    public static function normalizeWindowDimensions(?array $windows): array
    {
        return collect($windows ?? [])
            ->map(function (mixed $item): ?array {
                if (! is_array($item)) {
                    return null;
                }

                $width = NumericFormInput::normalizeDecimal($item['width'] ?? null) ?? 0;

                if ($width <= 0) {
                    return null;
                }

                $height = NumericFormInput::normalizeDecimal($item['height'] ?? null);
                $materials = collect($item['materials'] ?? [])
                    ->map(function (mixed $material): ?array {
                        if (! is_array($material)) {
                            return null;
                        }

                        $stockId = (int) ($material['material_stock_id'] ?? 0);

                        if ($stockId < 1) {
                            return null;
                        }

                        return [
                            'material_stock_id' => $stockId,
                            'quantity_used' => NumericFormInput::normalizeDecimal($material['quantity_used'] ?? null),
                        ];
                    })
                    ->filter()
                    ->unique('material_stock_id')
                    ->values()
                    ->all();

                return [
                    'width' => $width,
                    'height' => ($height !== null && $height > 0) ? $height : null,
                    'materials' => $materials,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $windows
     * @return \Illuminate\Support\Collection<int, MaterialStock>
     */
    protected static function stocksForWindows(array $windows): \Illuminate\Support\Collection
    {
        $stockIds = collect(self::normalizeWindowDimensions($windows))
            ->flatMap(fn (array $window) => collect($window['materials'])->pluck('material_stock_id'))
            ->unique()
            ->values();

        if ($stockIds->isEmpty()) {
            return collect();
        }

        return MaterialStock::query()
            ->with(['material.unit', 'material.category', 'material.subCategory'])
            ->whereIn('id', $stockIds)
            ->get()
            ->keyBy('id');
    }

    /**
     * Agregasi bahan untuk perhitungan harga (qty kain = lebar, non-kain = input).
     *
     * @param  array<int, array<string, mixed>>  $windows
     * @return list<array{material_stock_id: int, quantity_per_unit: float}>
     */
    public static function flattenMaterialsFromWindows(array $windows): array
    {
        $totals = [];
        $stocks = self::stocksForWindows($windows);

        foreach (self::normalizeWindowDimensions($windows) as $window) {
            foreach ($window['materials'] as $material) {
                $stock = $stocks->get($material['material_stock_id']);

                if (! $stock) {
                    continue;
                }

                $qty = self::materialUsageQuantity($material, (float) $window['width'], $stock);

                if ($qty <= 0) {
                    continue;
                }

                $stockId = $material['material_stock_id'];
                $totals[$stockId] = ($totals[$stockId] ?? 0) + $qty;
            }
        }

        return collect($totals)
            ->map(fn (float $qty, int $stockId): array => [
                'material_stock_id' => $stockId,
                'quantity_per_unit' => round($qty, 2),
            ])
            ->values()
            ->all();
    }

    /**
     * Baris material per jendela dengan qty sesuai jenis bahan.
     *
     * @param  array<int, array<string, mixed>>  $windows
     * @return list<array{window_index: int, material_stock_id: int, quantity_per_unit: float}>
     */
    public static function materialRowsFromWindows(array $windows): array
    {
        $rows = [];
        $stocks = self::stocksForWindows($windows);

        foreach (array_values(self::normalizeWindowDimensions($windows)) as $index => $window) {
            $windowIndex = $index + 1;

            foreach ($window['materials'] as $material) {
                $stock = $stocks->get($material['material_stock_id']);

                if (! $stock) {
                    continue;
                }

                $qty = self::materialUsageQuantity($material, (float) $window['width'], $stock);

                if ($qty <= 0) {
                    continue;
                }

                $rows[] = [
                    'window_index' => $windowIndex,
                    'material_stock_id' => $material['material_stock_id'],
                    'quantity_per_unit' => $qty,
                ];
            }
        }

        return $rows;
    }

    /**
     * Menyusun state form window_dimensions dari data pesanan tersimpan.
     *
     * @return list<array{width: float|null, height: float|null, materials: list<array{material_stock_id: int|null, quantity_used: float|null}>}>
     */
    public static function windowsFormStateFromOrder(CustomerOrder $order): array
    {
        $dimensions = $order->window_dimensions ?? [];
        $order->loadMissing(['materialItems.materialStock.material.category', 'materialItems.materialStock.material.subCategory']);
        $materialsByWindow = $order->materialItems
            ->groupBy(fn ($item) => $item->window_index ?: 1);

        $windowCount = max(
            (int) $order->quantity,
            count($dimensions),
            $materialsByWindow->keys()->filter()->max() ?: 0,
            1,
        );

        $mapItem = function ($item): array {
            $material = $item->materialStock?->material;
            $isFabric = MaterialCategoryFields::isFabricMaterial($material);

            return [
                'material_stock_id' => $item->material_stock_id,
                'quantity_used' => $isFabric
                    ? null
                    : (float) $item->quantity_per_unit,
                'spec_category_id' => $material?->material_category_id,
                'spec_sub_category_id' => $material?->material_sub_category_id,
                'spec_brand' => $material?->brand,
                'spec_color' => $material?->color,
                'spec_pattern' => $material?->pattern,
            ];
        };

        $rows = [];

        for ($i = 0; $i < $windowCount; $i++) {
            $windowIndex = $i + 1;
            $dim = $dimensions[$i] ?? [];
            $materials = ($materialsByWindow->get($windowIndex) ?? collect())
                ->map($mapItem)
                ->unique('material_stock_id')
                ->values()
                ->all();

            if ($materials === [] && $i === 0) {
                $legacy = $order->materialItems->whereNull('window_index');
                if ($legacy->isNotEmpty()) {
                    $materials = $legacy->map($mapItem)->unique('material_stock_id')->values()->all();
                }
            }

            $rows[] = [
                'width' => $dim['width'] ?? null,
                'height' => $dim['height'] ?? null,
                'materials' => $materials !== []
                    ? $materials
                    : [['material_stock_id' => null, 'quantity_used' => null]],
            ];
        }

        return $rows;
    }
}
