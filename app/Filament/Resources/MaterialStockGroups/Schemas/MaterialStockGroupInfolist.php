<?php

namespace App\Filament\Resources\MaterialStockGroups\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialStockGroupInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kategori Bahan')
                    ->description('Pilih sub-kategori di bawah untuk melihat varian bahan dan stoknya.')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Kategori')
                            ->weight('bold')
                            ->size('lg'),
                        TextEntry::make('sub_categories_count')
                            ->label('Sub-kategori')
                            ->state(fn ($record): int => (int) ($record->sub_categories_count
                                ?? $record->subCategories()->whereHas('materialStocks')->count()))
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('variants_count')
                            ->label('Jumlah Varian')
                            ->state(fn ($record): int => (int) ($record->variants_count ?? $record->materialStocks()->count()))
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('total_stock')
                            ->label('Total Stok')
                            ->state(fn ($record): string => number_format(
                                (float) ($record->total_stock ?? $record->materialStocks()->sum('stock')),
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
