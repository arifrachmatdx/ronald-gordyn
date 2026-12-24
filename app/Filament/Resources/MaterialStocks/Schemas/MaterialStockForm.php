<?php

namespace App\Filament\Resources\MaterialStocks\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class MaterialStockForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pilih Bahan')
                    ->description('Pilih bahan dari katalog. Satu bahan hanya punya satu catatan stok.')
                    ->icon(Heroicon::OutlinedCube)
                    ->iconColor('primary')
                    ->schema([
                        Select::make('material_id')
                            ->label('Bahan')
                            ->helperText('Jika bahan belum ada, tambahkan dulu di Data Master → Bahan.')
                            ->relationship(
                                name: 'material',
                                titleAttribute: 'name',
                                modifyQueryUsing: function (Builder $query, Select $component): Builder {
                                    return $query
                                        ->where('is_active', true)
                                        ->when(
                                            $component->getRecord() === null,
                                            fn (Builder $query): Builder => $query->whereDoesntHave('materialStock'),
                                        );
                                },
                            )
                            ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->code} — {$record->name}")
                            ->searchable(['code', 'name'])
                            ->preload()
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated()
                            ->native(false)
                            ->columnSpanFull(),
                    ]),
                Section::make('Harga')
                    ->description('Harga jual dipakai sebagai acuan saat menghitung biaya produksi.')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('purchase_price')
                            ->label('Harga Beli')
                            ->required()
                            ->nonNegativeMoney()
                            ->default(0)
                            ->prefix('Rp'),
                        TextInput::make('selling_price')
                            ->label('Harga Jual')
                            ->required()
                            ->nonNegativeMoney()
                            ->default(0)
                            ->prefix('Rp'),
                    ])
                    ->columns(2),
                Section::make('Jumlah Stok')
                    ->description('Isi stok awal. Nanti stok bertambah lewat pengadaan, dan berkurang saat produksi.')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('stock')
                            ->label('Stok Saat Ini')
                            ->required()
                            ->nonNegativeDecimal()
                            ->default(0),
                        TextInput::make('minimum_stock')
                            ->label('Batas Minimum')
                            ->required()
                            ->nonNegativeDecimal()
                            ->default(0)
                            ->helperText('Jika stok mencapai batas ini, sistem meminta pengajuan bahan.'),
                    ])
                    ->columns(2),
            ]);
    }
}
