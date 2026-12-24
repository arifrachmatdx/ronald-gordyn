<?php

namespace App\Filament\Resources\Materials\Tables;

use App\Support\Filament\ResourceTables;
use App\Support\MaterialCategoryFields;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MaterialsTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(function ($record): ?string {
                        $parts = array_values(array_filter([
                            MaterialCategoryFields::formatFabricDimensions($record),
                            filled($record->brand) ? $record->brand : null,
                            filled($record->color) ? 'Warna ' . $record->color : null,
                        ]));

                        return $parts === [] ? null : implode(' · ', $parts);
                    }),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('subCategory.name')
                    ->label('Sub-kategori')
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('unit.code')
                    ->label('Satuan')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('materialStock.stock')
                    ->label('Stok')
                    ->formatStateUsing(fn ($state): string => MaterialCategoryFields::formatMeasure($state))
                    ->badge()
                    ->color(fn ($record): string => $record->materialStock?->isLowStock() ? 'danger' : 'success'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('material_category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('material_sub_category_id')
                    ->label('Sub-kategori')
                    ->relationship('subCategory', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Semua')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
                TernaryFilter::make('has_stock')
                    ->label('Memiliki Stok')
                    ->placeholder('Semua')
                    ->trueLabel('Sudah')
                    ->falseLabel('Belum')
                    ->queries(
                        fn ($query) => $query->whereHas('materialStock'),
                        fn ($query) => $query->whereDoesntHave('materialStock'),
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada bahan')
            ->emptyStateDescription('Tambah bahan di sini, lalu atur jumlah stok di menu Stok → Stok Bahan.');
    }
}
