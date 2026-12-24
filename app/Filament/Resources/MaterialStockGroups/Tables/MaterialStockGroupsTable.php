<?php

namespace App\Filament\Resources\MaterialStockGroups\Tables;

use App\Support\Filament\ResourceTables;
use App\Support\MaterialCategoryFields;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaterialStockGroupsTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->columns([
                TextColumn::make('name')
                    ->label('Kategori')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('sub_categories_count')
                    ->label('Sub-kategori')
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('variants_count')
                    ->label('Varian')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('total_stock')
                    ->label('Total Stok')
                    ->formatStateUsing(fn ($state): string => MaterialCategoryFields::formatMeasure($state ?? 0))
                    ->badge()
                    ->color(fn ($record): string => ((int) ($record->low_stock_count ?? 0)) > 0 ? 'danger' : 'success')
                    ->sortable(),
                TextColumn::make('low_stock_count')
                    ->label('Menipis')
                    ->formatStateUsing(fn ($state): string => (int) $state > 0 ? (string) $state : '—')
                    ->badge()
                    ->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray')
                    ->alignCenter()
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('low_stock')
                    ->label('Ada stok menipis')
                    ->placeholder('Semua')
                    ->trueLabel('Ya')
                    ->falseLabel('Tidak')
                    ->queries(
                        fn (Builder $query): Builder => $query->whereHas(
                            'materialStocks',
                            fn (Builder $query): Builder => $query
                                ->whereColumn('material_stocks.stock', '<=', 'material_stocks.minimum_stock'),
                        ),
                        fn (Builder $query): Builder => $query->whereDoesntHave(
                            'materialStocks',
                            fn (Builder $query): Builder => $query
                                ->whereColumn('material_stocks.stock', '<=', 'material_stocks.minimum_stock'),
                        ),
                    ),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat'),
            ])
            ->emptyStateHeading('Belum ada stok bahan')
            ->emptyStateDescription('Atur stok per bahan. Daftar ini dimulai dari kategori.');
    }
}
