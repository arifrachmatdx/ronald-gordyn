<?php

namespace App\Filament\Resources\MaterialStocks\Schemas;

use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use App\Filament\Resources\Materials\MaterialResource;
use App\Models\Material;
use App\Support\MaterialCategoryFields;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialStockInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Bahan Material')
                    ->schema([
                        TextEntry::make('material.code')
                            ->label('Kode')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('material.name')
                            ->label('Nama Bahan')
                            ->weight('bold'),
                        TextEntry::make('material.category.name')
                            ->label('Kategori')
                            ->badge(),
                        TextEntry::make('material.subCategory.name')
                            ->label('Sub-kategori')
                            ->badge()
                            ->color('warning')
                            ->placeholder('-'),
                        TextEntry::make('material.unit.name')
                            ->label('Satuan')
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('material.width_cm')
                            ->label('Lebar Kain')
                            ->suffix(' m')
                            ->formatStateUsing(fn ($state): ?string => filled($state) ? MaterialCategoryFields::formatMeasure($state) : null)
                            ->placeholder('-')
                            ->visible(fn ($record): bool => MaterialCategoryFields::isFabricMaterial($record->material)),
                    ])
                    ->columns(2),
                Section::make('Harga')
                    ->schema([
                        TextEntry::make('purchase_price')
                            ->label('Harga Beli')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('selling_price')
                            ->label('Harga Jual')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('margin')
                            ->label('Margin')
                            ->state(fn ($record): string => number_format(
                                (float) $record->selling_price - (float) $record->purchase_price,
                                0,
                                ',',
                                '.',
                            ))
                            ->prefix('Rp ')
                            ->badge()
                            ->color('info'),
                    ])
                    ->columns(3),
                Section::make('Stok')
                    ->schema([
                        TextEntry::make('stock')
                            ->label('Stok Saat Ini')
                            ->badge()
                            ->color(fn ($record): string => $record->isLowStock() ? 'danger' : 'success'),
                        TextEntry::make('minimum_stock')
                            ->label('Stok Minimum')
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('stock_status')
                            ->label('Status')
                            ->state(fn ($record): string => $record->isLowStock() ? 'Stok Menipis' : 'Aman')
                            ->badge()
                            ->color(fn ($record): string => $record->isLowStock() ? 'danger' : 'success'),
                        TextEntry::make('updated_at')
                            ->label('Terakhir Diperbarui')
                            ->dateTime()
                            ->placeholder('-'),
                    ])
                    ->columns(2),
                Section::make('Bahan sejenis (sub-kategori sama)')
                    ->description(fn ($record): string => filled($record->material?->subCategory?->name)
                        ? "Varian lain dalam sub-kategori «{$record->material->subCategory->name}» — beda merek, warna, atau spek."
                        : 'Varian lain dalam sub-kategori yang sama.')
                    ->schema([
                        RepeatableEntry::make('sibling_materials')
                            ->label('')
                            ->state(fn ($record) => $record->material?->siblingsInSubCategory() ?? collect())
                            ->schema([
                                TextEntry::make('code')
                                    ->label('Kode')
                                    ->badge()
                                    ->color('primary')
                                    ->url(fn (Material $record): ?string => static::siblingDetailUrl($record)),
                                TextEntry::make('name')
                                    ->label('Nama')
                                    ->weight('medium')
                                    ->url(fn (Material $record): ?string => static::siblingDetailUrl($record)),
                                TextEntry::make('brand')
                                    ->label('Merek')
                                    ->placeholder('-'),
                                TextEntry::make('color')
                                    ->label('Warna')
                                    ->placeholder('-'),
                                TextEntry::make('materialStock.stock')
                                    ->label('Stok')
                                    ->formatStateUsing(fn ($state): string => filled($state)
                                        ? MaterialCategoryFields::formatMeasure($state)
                                        : '-')
                                    ->badge()
                                    ->color(fn (Material $record): string => $record->materialStock?->isLowStock()
                                        ? 'danger'
                                        : 'success'),
                                TextEntry::make('materialStock.selling_price')
                                    ->label('Harga Jual')
                                    ->money('IDR', locale: 'id')
                                    ->placeholder('-'),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record): bool => ($record->material?->siblingsInSubCategory()->isNotEmpty()) ?? false),
                Section::make('Riwayat Pengurangan (Produksi)')
                    ->description('Riwayat stok berkurang karena dipakai produksi barang jadi.')
                    ->schema([
                        RepeatableEntry::make('stockReductions')
                            ->label('')
                            ->schema([
                                TextEntry::make('reduced_at')
                                    ->label('Tanggal')
                                    ->dateTime('d M Y H:i'),
                                TextEntry::make('production.code')
                                    ->label('Produksi')
                                    ->badge()
                                    ->color('primary'),
                                TextEntry::make('quantity_reduced')
                                    ->label('Berkurang')
                                    ->suffix(fn ($record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? ''))
                                    ->badge()
                                    ->color('danger'),
                                TextEntry::make('stock_snapshot')
                                    ->label('Stok')
                                    ->state(fn ($record): string => $record->stock_before > 0 || $record->stock_after > 0
                                        ? "{$record->stock_before} → {$record->stock_after}"
                                        : '-'),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record): bool => $record->stockReductions()->exists()),
            ]);
    }

    protected static function siblingDetailUrl(Material $material): ?string
    {
        if ($material->materialStock) {
            return MaterialStockResource::getUrl('view', ['record' => $material->materialStock]);
        }

        return MaterialResource::getUrl('view', ['record' => $material]);
    }
}
