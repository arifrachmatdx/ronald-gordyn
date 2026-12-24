<?php

namespace App\Filament\Resources\Materials\Schemas;

use App\Filament\Resources\Materials\MaterialResource;
use App\Models\Material;
use App\Support\MaterialCategoryFields;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Bahan')
                    ->schema([
                        TextEntry::make('code')
                            ->label('Kode')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('name')
                            ->label('Nama Bahan')
                            ->weight('bold'),
                        TextEntry::make('category.name')
                            ->label('Kategori')
                            ->badge(),
                        TextEntry::make('subCategory.name')
                            ->label('Sub-kategori')
                            ->badge()
                            ->color('warning')
                            ->placeholder('-'),
                        TextEntry::make('unit.name')
                            ->label('Satuan')
                            ->badge()
                            ->color('gray'),
                        IconEntry::make('is_active')
                            ->label('Status')
                            ->boolean(),
                    ])
                    ->columns(2),
                Section::make('Spesifikasi')
                    ->schema([
                        TextEntry::make('brand')
                            ->label('Merek')
                            ->placeholder('-')
                            ->visible(fn ($record): bool => MaterialCategoryFields::isVisibleForRecord($record->category, 'brand')),
                        TextEntry::make('color')
                            ->label('Warna')
                            ->placeholder('-')
                            ->visible(fn ($record): bool => MaterialCategoryFields::isVisibleForRecord($record->category, 'color')),
                        TextEntry::make('pattern')
                            ->label('Motif')
                            ->placeholder('-')
                            ->visible(fn ($record): bool => MaterialCategoryFields::isVisibleForRecord($record->category, 'pattern')),
                        TextEntry::make('width_cm')
                            ->label('Lebar')
                            ->suffix(fn ($record): string => ' ' . MaterialCategoryFields::dimensionSuffix(
                                $record->category?->slug,
                                $record->unit_id,
                            ))
                            ->formatStateUsing(fn ($state): ?string => filled($state) ? MaterialCategoryFields::formatMeasure($state) : null)
                            ->placeholder('-')
                            ->visible(fn ($record): bool => MaterialCategoryFields::isVisibleForRecord($record->category, 'width_cm')),
                    ])
                    ->columns(3)
                    ->visible(fn ($record): bool => $record->category !== null),
                Section::make('Stok & Harga')
                    ->description('Kelola harga dan jumlah stok di menu Stok → Stok Bahan.')
                    ->schema([
                        TextEntry::make('materialStock.stock')
                            ->label('Stok Saat Ini')
                            ->badge()
                            ->color(fn ($record): string => $record->materialStock?->isLowStock() ? 'danger' : 'success')
                            ->placeholder('Belum diatur'),
                        TextEntry::make('materialStock.purchase_price')
                            ->label('Harga Beli')
                            ->money('IDR', locale: 'id')
                            ->placeholder('Belum diatur'),
                        TextEntry::make('materialStock.selling_price')
                            ->label('Harga Jual')
                            ->money('IDR', locale: 'id')
                            ->placeholder('Belum diatur'),
                        TextEntry::make('margin')
                            ->label('Margin')
                            ->state(fn ($record): ?float => $record->materialStock
                                ? (float) $record->materialStock->selling_price - (float) $record->materialStock->purchase_price
                                : null)
                            ->money('IDR', locale: 'id')
                            ->placeholder('Belum diatur')
                            ->badge()
                            ->color('info')
                            ->visible(fn ($record): bool => $record->materialStock !== null),
                    ])
                    ->columns(2)
                    ->visible(fn ($record): bool => $record->materialStock !== null),
                Section::make('Bahan sejenis (sub-kategori sama)')
                    ->description(fn (Material $record): string => filled($record->subCategory?->name)
                        ? "Varian lain dalam sub-kategori «{$record->subCategory->name}» — beda merek, warna, atau spek."
                        : 'Varian lain dalam sub-kategori yang sama.')
                    ->schema([
                        RepeatableEntry::make('sibling_materials')
                            ->label('')
                            ->state(fn (Material $record) => $record->siblingsInSubCategory())
                            ->schema([
                                TextEntry::make('code')
                                    ->label('Kode')
                                    ->badge()
                                    ->color('primary')
                                    ->url(fn (Material $record): string => MaterialResource::getUrl('view', ['record' => $record])),
                                TextEntry::make('name')
                                    ->label('Nama')
                                    ->weight('medium')
                                    ->url(fn (Material $record): string => MaterialResource::getUrl('view', ['record' => $record])),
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
                    ->visible(fn (Material $record): bool => $record->siblingsInSubCategory()->isNotEmpty()),
                Section::make('Deskripsi')
                    ->schema([
                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
