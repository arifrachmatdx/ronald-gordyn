<?php

namespace App\Filament\Resources\ProductionStockReductions\Schemas;

use App\Support\MaterialCategoryFields;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductionStockReductionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pengurangan Stok')
                    ->schema([
                        TextEntry::make('reduced_at')
                            ->label('Tanggal Pengurangan')
                            ->dateTime('d M Y H:i'),
                        TextEntry::make('quantity_reduced')
                            ->label('Jumlah Berkurang')
                            ->suffix(fn ($record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? ''))
                            ->badge()
                            ->color('danger'),
                        TextEntry::make('stock_before')
                            ->label('Stok Sebelum')
                            ->state(fn ($record): string => $record->stock_before > 0 || $record->stock_after > 0
                                ? (string) $record->stock_before
                                : 'Tidak tercatat')
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('stock_after')
                            ->label('Stok Sesudah')
                            ->state(fn ($record): string => $record->stock_before > 0 || $record->stock_after > 0
                                ? (string) $record->stock_after
                                : 'Tidak tercatat')
                            ->badge()
                            ->color(fn ($record): string => $record->stock_before > 0 || $record->stock_after > 0 ? 'success' : 'gray'),
                        TextEntry::make('reducedBy.name')
                            ->label('Diselesaikan Oleh')
                            ->placeholder('-'),
                    ])
                    ->columns(2),
                Section::make('Produksi Terkait')
                    ->schema([
                        TextEntry::make('production.code')
                            ->label('Kode Produksi')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('production.product_name')
                            ->label('Gorden Barang Jadi')
                            ->weight('bold'),
                        TextEntry::make('production.quantity')
                            ->label('Jumlah Produksi')
                            ->suffix(' unit'),
                        TextEntry::make('production.produced_at')
                            ->label('Tanggal Selesai')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                    ])
                    ->columns(2),
                Section::make('Bahan')
                    ->schema([
                        TextEntry::make('materialStock.material.code')
                            ->label('Kode Bahan')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('materialStock.material.name')
                            ->label('Nama Bahan')
                            ->weight('medium'),
                        TextEntry::make('materialStock.material.category.name')
                            ->label('Kategori')
                            ->badge(),
                        TextEntry::make('fabric_dimensions')
                            ->label('Ukuran Kain')
                            ->state(fn ($record): ?string => MaterialCategoryFields::formatFabricDimensions($record->materialStock?->material))
                            ->placeholder('-')
                            ->visible(fn ($record): bool => MaterialCategoryFields::isFabricMaterial($record->materialStock?->material)),
                    ])
                    ->columns(2),
            ]);
    }
}
