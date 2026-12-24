<?php

namespace App\Filament\Resources\FinishedGoods\Schemas;

use App\Models\FinishedGoodStock;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FinishedGoodInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Barang Jadi')
                    ->schema([
                        TextEntry::make('product_name')
                            ->label('Nama / Jenis Gorden')
                            ->weight('bold'),
                        TextEntry::make('stock')
                            ->label('Stok Saat Ini')
                            ->suffix(' unit')
                            ->badge()
                            ->color(fn (FinishedGoodStock $record): string => $record->isLowStock() ? 'danger' : 'success'),
                        TextEntry::make('minimum_stock')
                            ->label('Stok Minimum')
                            ->suffix(' unit'),
                        TextEntry::make('stock_status')
                            ->label('Status Stok')
                            ->state(fn (FinishedGoodStock $record): string => match (true) {
                                $record->isOutOfStock() => 'Habis',
                                $record->isLowStock() => 'Menipis',
                                default => 'Aman',
                            })
                            ->badge()
                            ->color(fn (FinishedGoodStock $record): string => match (true) {
                                $record->isOutOfStock() => 'danger',
                                $record->isLowStock() => 'warning',
                                default => 'success',
                            }),
                        TextEntry::make('unit_selling_price')
                            ->label('Harga Jual per Unit')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('total_value')
                            ->label('Total Nilai Stok')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('success'),
                        TextEntry::make('activeRestock.code')
                            ->label('Restock Aktif')
                            ->placeholder('-')
                            ->badge()
                            ->color('warning')
                            ->visible(fn (FinishedGoodStock $record): bool => $record->activeRestock !== null),
                    ])
                    ->columns(2),
            ]);
    }
}
