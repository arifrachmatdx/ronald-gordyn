<?php

namespace App\Filament\Resources\MaterialSubCategories\Schemas;

use App\Models\MaterialCategory;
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
use Illuminate\Validation\Rules\Unique;

class MaterialSubCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Sub-kategori Bahan')
                    ->description('Kelompokkan bahan dengan nama sama tetapi spesifikasi berbeda, di dalam satu kategori.')
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->iconColor('primary')
                    ->schema([
                        Select::make('material_category_id')
                            ->label('Kategori')
                            ->options(fn (): array => MaterialCategory::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText('Sub-kategori hanya berlaku di dalam kategori yang dipilih.'),
                        TextInput::make('name')
                            ->label('Nama Sub-kategori')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $set('slug', Str::slug($state ?? ''));
                            }),
                        TextInput::make('slug')
                            ->label('Kode Sistem')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule, Get $get): Unique {
                                    return $rule->where(
                                        'material_category_id',
                                        $get('material_category_id'),
                                    );
                                },
                            )
                            ->helperText('Terisi otomatis dari nama. Harus unik dalam kategori yang sama.'),
                        Textarea::make('description')
                            ->label('Keterangan')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->inline(false)
                            ->helperText('Nonaktifkan agar sub-kategori tidak muncul saat menambah bahan atau pesanan.'),
                    ])
                    ->columns(2),
            ]);
    }
}
