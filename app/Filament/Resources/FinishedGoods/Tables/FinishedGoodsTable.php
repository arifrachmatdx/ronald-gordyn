<?php

namespace App\Filament\Resources\FinishedGoods\Tables;

use App\Models\FinishedGoodStock;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use App\Support\PanelAccess;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class FinishedGoodsTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->columns([
                TextColumn::make('product_name')
                    ->label('Nama Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->badge()
                    ->color(fn (FinishedGoodStock $record): string => $record->isLowStock() ? 'danger' : 'success')
                    ->sortable(),
                TextColumn::make('minimum_stock')
                    ->label('Stok Minimum')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->sortable(),
                TextColumn::make('unit_selling_price')
                    ->label('Harga/Unit')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('total_value')
                    ->label('Total Nilai Stok')
                    ->money('IDR', locale: 'id')
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
                TextColumn::make('activeRestock.code')
                    ->label('Restock Aktif')
                    ->badge()
                    ->color('warning')
                    ->visible(fn (): bool => ResourceTables::hasRelation(FinishedGoodStock::class, 'activeRestock')),
            ])
            ->defaultSort('product_name')
            ->filters([
                TernaryFilter::make('low_stock')
                    ->label('Stok Menipis')
                    ->trueLabel('Menipis / Habis')
                    ->falseLabel('Aman')
                    ->queries(
                        true: fn ($query) => $query->whereColumn('stock', '<=', 'minimum_stock'),
                        false: fn ($query) => $query->whereColumn('stock', '>', 'minimum_stock'),
                    ),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Belum ada barang jadi')
            ->emptyStateDescription('Tambah manual di sini, atau biarkan stok terisi otomatis setelah produksi selesai disetujui.');
    }
}
