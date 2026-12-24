<?php

namespace App\Filament\Resources\Materials\Schemas;

use App\Models\MaterialSubCategory;
use App\Models\Unit;
use App\Support\MaterialCategoryFields;
use App\Support\MaterialCodeGenerator;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class MaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Bahan')
                    ->description('Pilih kategori dan sub-kategori. Nama bahan biasanya mengikuti sub-kategori; spek membedakan varian.')
                    ->icon(Heroicon::OutlinedCube)
                    ->iconColor('primary')
                    ->schema([
                        Select::make('material_category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->native(false)
                            ->afterStateUpdated(function (Set $set, ?int $state): void {
                                foreach (['brand', 'color', 'pattern', 'width_cm'] as $field) {
                                    $set($field, null);
                                }

                                $set('material_sub_category_id', null);
                                $set('name', null);
                                $set('code_sequence', null);
                                $set(
                                    'code_middle',
                                    MaterialCodeGenerator::suggestedMiddleForCategoryId($state),
                                );
                            }),
                        Select::make('material_sub_category_id')
                            ->label('Sub-kategori')
                            ->options(fn (Get $get): array => self::subCategoryOptions($get('material_category_id')))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->native(false)
                            ->disabled(fn (Get $get): bool => blank($get('material_category_id')))
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nama Sub-kategori')
                                    ->required()
                                    ->maxLength(255),
                                Textarea::make('description')
                                    ->label('Keterangan')
                                    ->rows(2),
                            ])
                            ->createOptionModalHeading('Tambah Sub-kategori')
                            ->createOptionUsing(function (array $data, Get $get): ?int {
                                $categoryId = (int) ($get('material_category_id') ?: 0);

                                if ($categoryId < 1) {
                                    return null;
                                }

                                $name = trim((string) ($data['name'] ?? ''));
                                $baseSlug = Str::slug($name) ?: 'sub';
                                $slug = $baseSlug;
                                $suffix = 1;

                                while (
                                    MaterialSubCategory::query()
                                        ->where('material_category_id', $categoryId)
                                        ->where('slug', $slug)
                                        ->exists()
                                ) {
                                    $slug = $baseSlug . '-' . $suffix;
                                    $suffix++;
                                }

                                $sub = MaterialSubCategory::query()->create([
                                    'material_category_id' => $categoryId,
                                    'name' => $name,
                                    'slug' => $slug,
                                    'description' => $data['description'] ?? null,
                                    'is_active' => true,
                                ]);

                                return (int) $sub->getKey();
                            })
                            ->createOptionAction(fn ($action) => $action
                                ->visible(fn (Get $get): bool => filled($get('material_category_id'))))
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if (blank($state)) {
                                    return;
                                }

                                $sub = MaterialSubCategory::query()->find($state);

                                if ($sub) {
                                    $set('name', $sub->name);
                                }
                            })
                            ->helperText('Beberapa bahan boleh memakai sub-kategori yang sama dengan spek berbeda.'),
                        Select::make('unit_id')
                            ->label('Satuan')
                            ->relationship('unit', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->default(fn (): ?int => Unit::query()->where('code', 'm')->value('id'))
                            ->live()
                            ->native(false),
                        TextInput::make('code_middle')
                            ->label('Kode Bahan')
                            ->helperText(fn (Get $get): ?string => self::codeHelperText($get))
                            ->required()
                            ->maxLength(100)
                            ->alphaDash()
                            ->extraInputAttributes([
                                'class' => 'uppercase',
                                'style' => 'text-transform: uppercase',
                            ])
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if (blank($state)) {
                                    return;
                                }

                                $normalized = MaterialCodeGenerator::normalizeMiddle($state);

                                if ($normalized !== $state) {
                                    $set('code_middle', $normalized);
                                }
                            })
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state)
                                ? MaterialCodeGenerator::normalizeMiddle($state)
                                : $state)
                            ->visible(fn (Get $get): bool => filled($get('material_category_id')))
                            ->prefix(fn (Get $get): ?string => filled($get('material_category_id'))
                                ? MaterialCodeGenerator::prefixForCategoryId((int) $get('material_category_id')) . '-'
                                : null)
                            ->suffix(fn (Get $get): ?string => self::codeSuffix($get)),
                        TextInput::make('name')
                            ->label('Nama Bahan')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Default mengikuti sub-kategori. Boleh sama untuk beberapa varian spek.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Spesifikasi')
                    ->description(fn (Get $get): ?string => filled($get('material_category_id'))
                        ? 'Ukuran Lebar diisi dalam meter. Spek ini membedakan varian dalam sub-kategori yang sama.'
                        : 'Pilih kategori terlebih dahulu.')
                    ->icon(Heroicon::OutlinedSwatch)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('brand')
                            ->label('Merek')
                            ->required()
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => MaterialCategoryFields::isVisibleForCategoryId($get('material_category_id'), 'brand')),
                        TextInput::make('color')
                            ->label('Warna')
                            ->required()
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => MaterialCategoryFields::isVisibleForCategoryId($get('material_category_id'), 'color')),
                        TextInput::make('pattern')
                            ->label('Motif')
                            ->required()
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => MaterialCategoryFields::isVisibleForCategoryId($get('material_category_id'), 'pattern')),
                        TextInput::make('width_cm')
                            ->label(fn (Get $get): string => MaterialCategoryFields::widthLabel(
                                unitId: filled($get('unit_id')) ? (int) $get('unit_id') : null,
                            ))
                            ->nonNegativeDecimal()
                            ->suffix(fn (Get $get): string => MaterialCategoryFields::dimensionSuffix(
                                unitId: filled($get('unit_id')) ? (int) $get('unit_id') : null,
                            ))
                            ->helperText(fn (Get $get): ?string => MaterialCategoryFields::widthHelperText(
                                unitId: filled($get('unit_id')) ? (int) $get('unit_id') : null,
                            ))
                            ->visible(fn (Get $get): bool => MaterialCategoryFields::isVisibleForCategoryId($get('material_category_id'), 'width_cm')),
                    ])
                    ->columns(3)
                    ->visible(fn (Get $get): bool => filled($get('material_category_id'))
                        && collect(MaterialCategoryFields::availableFields())
                            ->contains(fn (string $field): bool => MaterialCategoryFields::isVisibleForCategoryId(
                                $get('material_category_id'),
                                $field,
                            ))),
                Section::make('Stok & Harga Awal')
                    ->description('Diisi saat menambah bahan. Perubahan stok selanjutnya lewat menu Stok Bahan.')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('initial_purchase_price')
                            ->label('Harga Beli')
                            ->required()
                            ->nonNegativeMoney()
                            ->default(0)
                            ->prefix('Rp'),
                        TextInput::make('initial_selling_price')
                            ->label('Harga Jual')
                            ->required()
                            ->nonNegativeMoney()
                            ->default(0)
                            ->prefix('Rp'),
                        TextInput::make('initial_stock')
                            ->label('Stok Saat Ini')
                            ->required()
                            ->nonNegativeDecimal()
                            ->default(0),
                        TextInput::make('initial_minimum_stock')
                            ->label('Batas Minimum')
                            ->required()
                            ->nonNegativeDecimal()
                            ->default(0)
                            ->helperText('Jika stok mencapai batas ini, sistem meminta pengajuan bahan.'),
                    ])
                    ->columns(2)
                    ->visibleOn('create'),
                Section::make('Lainnya')
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->iconColor('primary')
                    ->schema([
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Status Aktif')
                            ->helperText('Nonaktifkan agar bahan tidak dipakai pada pesanan atau produksi baru.')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }

    /**
     * @return array<int|string, string>
     */
    private static function subCategoryOptions(mixed $categoryId): array
    {
        if (blank($categoryId)) {
            return [];
        }

        return MaterialSubCategory::query()
            ->where('material_category_id', (int) $categoryId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    private static function codeHelperText(Get $get): ?string
    {
        $categoryId = $get('material_category_id');
        $middle = $get('code_middle');

        if (blank($categoryId)) {
            return 'Pilih kategori terlebih dahulu.';
        }

        if (blank($middle)) {
            return 'Ubah bagian tengah kode jika perlu. Disimpan dalam huruf besar.';
        }

        $preview = MaterialCodeGenerator::build(
            categoryId: (int) $categoryId,
            middle: (string) $middle,
            sequence: self::resolveSequence($get),
            ignoreMaterialId: filled($get('id')) ? (int) $get('id') : null,
        );

        return "Kode lengkap: {$preview}";
    }

    private static function codeSuffix(Get $get): ?string
    {
        if (blank($get('material_category_id'))) {
            return null;
        }

        return '-' . str_pad((string) self::resolveSequence($get), 3, '0', STR_PAD_LEFT);
    }

    private static function resolveSequence(Get $get): int
    {
        if (filled($get('code_sequence'))) {
            return (int) $get('code_sequence');
        }

        return MaterialCodeGenerator::nextSequence(
            (int) $get('material_category_id'),
            filled($get('id')) ? (int) $get('id') : null,
        );
    }
}
