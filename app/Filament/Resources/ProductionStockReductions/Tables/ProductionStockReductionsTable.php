<?php

namespace App\Filament\Resources\ProductionStockReductions\Tables;

use App\Support\Filament\ResourceTables;
use App\Models\ProductionStockReduction;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\MaterialCategoryFields;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductionStockReductionsTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->columns([
                TextColumn::make('reduced_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('production.code')
                    ->label('Kode Produksi')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('production.product_name')
                    ->label('Gorden')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (ProductionStockReduction $record): string => $record->production?->code ?? '-'),
                TextColumn::make('materialStock.material.name')
                    ->label('Bahan')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ProductionStockReduction $record): ?string => MaterialCategoryFields::formatFabricDimensions($record->materialStock?->material)),
                TextColumn::make('materialStock.material.code')
                    ->label('Kode Bahan')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('quantity_reduced')
                    ->label('Jumlah Berkurang')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(fn (ProductionStockReduction $record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? ''))
                    ->badge()
                    ->color('danger')
                    ->sortable(),
                TextColumn::make('stock_snapshot')
                    ->label('Stok Sebelum / Sesudah')
                    ->state(fn (ProductionStockReduction $record): string => $record->stock_before > 0 || $record->stock_after > 0
                        ? "{$record->stock_before} → {$record->stock_after}"
                        : 'Data lama')
                    ->tooltip(fn (ProductionStockReduction $record): ?string => $record->stock_before > 0 || $record->stock_after > 0
                        ? null
                        : 'Catatan stok sebelum/sesudah tidak tersedia untuk produksi lama. Data baru akan terisi otomatis.')
                    ->badge()
                    ->color(fn (ProductionStockReduction $record): string => $record->stock_before > 0 || $record->stock_after > 0
                        ? 'warning'
                        : 'gray'),
                TextColumn::make('reducedBy.name')
                    ->label('Oleh')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->defaultSort('reduced_at', 'desc')
            ->filters([
                SelectFilter::make('material_category_id')
                    ->label('Kategori Bahan')
                    ->options(fn (): array => \App\Models\MaterialCategory::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'])) {
                            return $query;
                        }

                        return $query->whereHas(
                            'materialStock.material',
                            fn (Builder $query): Builder => $query->where('material_category_id', $data['value']),
                        );
                    }),
            ])
            ->recordActions([
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Belum ada pengurangan stok')
            ->emptyStateDescription('Riwayat muncul setelah produksi diselesaikan dan stok bahan berkurang.');
    }
}
