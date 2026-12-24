<?php

namespace App\Filament\Resources\MaterialStocks\Tables;

use App\Support\Filament\ResourceTables;
use App\Support\MaterialCategoryFields;
use App\Support\PanelAccess;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaterialStocksTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->columns([
                TextColumn::make('material.code')
                    ->label('Kode')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('material.name')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn ($record): ?string => MaterialCategoryFields::formatFabricDimensions($record->material)),
                TextColumn::make('material.category.name')
                    ->label('Kategori')
                    ->badge()
                    ->sortable(),
                TextColumn::make('material.subCategory.name')
                    ->label('Sub-kategori')
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('material.unit.code')
                    ->label('Satuan')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->formatStateUsing(fn ($state): string => MaterialCategoryFields::formatMeasure($state))
                    ->sortable()
                    ->badge()
                    ->color(fn ($record): string => $record->isLowStock() ? 'danger' : 'success'),
                TextColumn::make('minimum_stock')
                    ->label('Min. Stok')
                    ->formatStateUsing(fn ($state): string => MaterialCategoryFields::formatMeasure($state))
                    ->sortable(),
                TextColumn::make('purchase_price')
                    ->label('Harga Beli')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
                TextColumn::make('selling_price')
                    ->label('Harga Jual')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
            ])
            ->defaultSort('material.name')
            ->filters([
                SelectFilter::make('material_category_id')
                    ->label('Kategori')
                    ->relationship('material.category', 'name')
                    ->searchable()
                    ->preload()
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'])) {
                            return $query;
                        }

                        return $query->whereHas(
                            'material',
                            fn (Builder $query): Builder => $query->where('material_category_id', $data['value']),
                        );
                    }),
                TernaryFilter::make('low_stock')
                    ->label('Stok Menipis')
                    ->placeholder('Semua')
                    ->trueLabel('Ya')
                    ->falseLabel('Tidak')
                    ->queries(
                        fn ($query) => $query->whereColumn('stock', '<=', 'minimum_stock'),
                        fn ($query) => $query->whereColumn('stock', '>', 'minimum_stock'),
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
                DeleteAction::make()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada data stok bahan')
            ->emptyStateDescription('Pilih bahan dari katalog, lalu isi harga dan jumlah stok awal.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Atur Stok Bahan')
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
            ]);
    }
}
