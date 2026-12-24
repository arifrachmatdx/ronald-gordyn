<?php

namespace App\Filament\Resources\FinishedGoods\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class FinishedGoodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Barang Jadi')
                    ->description('Gorden siap jual. Stok bertambah otomatis setelah produksi selesai disetujui.')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('product_name')
                            ->label('Nama / Jenis Gorden')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated()
                            ->columnSpanFull(),
                    ]),
                Section::make('Harga')
                    ->description('Harga jual referensi per unit gorden.')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('unit_selling_price')
                            ->label('Harga Jual per Unit')
                            ->required()
                            ->nonNegativeMoney()
                            ->default(0)
                            ->prefix('Rp')
                            ->helperText('Acuan harga saat mencatat pesanan barang jadi.'),
                    ]),
                Section::make('Jumlah Stok')
                    ->description('Atur stok awal dan batas agar sistem tahu kapan perlu restock.')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('stock')
                            ->label('Stok Saat Ini')
                            ->required()
                            ->nonNegativeNumber()
                            ->integer()
                            ->default(0),
                        TextInput::make('minimum_stock')
                            ->label('Batas Minimum')
                            ->required()
                            ->nonNegativeNumber()
                            ->integer()
                            ->default(0)
                            ->helperText('Jika stok mencapai batas ini, ajukan restock di menu Restock.'),
                    ])
                    ->columns(2),
            ]);
    }
}
