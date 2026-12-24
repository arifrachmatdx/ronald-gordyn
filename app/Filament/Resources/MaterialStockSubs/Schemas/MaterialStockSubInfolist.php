<?php

namespace App\Filament\Resources\MaterialStockSubs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialStockSubInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Sub-kategori Bahan')
                    ->description('Daftar di bawah adalah varian bahan (beda merek, warna, atau spek) beserta stoknya.')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Sub-kategori')
                            ->weight('bold')
                            ->size('lg'),
                        TextEntry::make('category.name')
                            ->label('Kategori')
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('variants_count')
                            ->label('Jumlah Varian')
                            ->state(fn ($record): int => (int) ($record->variants_count ?? $record->materialStocks()->count()))
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('total_stock')
                            ->label('Total Stok')
                            ->state(fn ($record): string => number_format(
                                (float) ($record->total_stock ?? $record->totalStock()),
                                0,
                                ',',
                                '.',
                            ))
                            ->badge()
                            ->color('success'),
                        TextEntry::make('description')
                            ->label('Keterangan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
