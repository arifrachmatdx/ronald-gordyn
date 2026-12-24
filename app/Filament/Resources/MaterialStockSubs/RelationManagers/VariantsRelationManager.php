<?php

namespace App\Filament\Resources\MaterialStockSubs\RelationManagers;

use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use App\Support\MaterialCategoryFields;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'materialStocks';

    protected static ?string $title = 'Data Bahan & Stok';

    protected static ?string $modelLabel = 'Bahan';

    protected static ?string $pluralModelLabel = 'Bahan';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return MaterialStockGroupResource::canViewStock();
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->orderBy(
                    \App\Models\Material::query()
                        ->select('name')
                        ->whereColumn('materials.id', 'material_stocks.material_id')
                        ->limit(1),
                ))
            ->recordTitleAttribute('material.name')
            ->columns([
                TextColumn::make('material.code')
                    ->label('Kode')
                    ->badge()
                    ->color('primary')
                    ->searchable(),
                TextColumn::make('material.name')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('material.brand')
                    ->label('Merek')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('material.color')
                    ->label('Warna')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('material.pattern')
                    ->label('Motif')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('material.unit.code')
                    ->label('Satuan')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->formatStateUsing(fn ($state): string => MaterialCategoryFields::formatMeasure($state))
                    ->badge()
                    ->color(fn ($record): string => $record->isLowStock() ? 'danger' : 'success')
                    ->sortable(),
                TextColumn::make('minimum_stock')
                    ->label('Min. Stok')
                    ->formatStateUsing(fn ($state): string => MaterialCategoryFields::formatMeasure($state)),
                TextColumn::make('selling_price')
                    ->label('Harga Jual')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('purchase_price')
                    ->label('Harga Beli')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin())
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([])
            ->recordActions([
                Action::make('viewStock')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->url(fn ($record): string => MaterialStockResource::getUrl('view', ['record' => $record])),
                EditAction::make()
                    ->url(fn ($record): string => MaterialStockResource::getUrl('edit', ['record' => $record]))
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
            ])
            ->emptyStateHeading('Belum ada bahan berstok')
            ->emptyStateDescription('Atur stok untuk bahan dalam sub-kategori ini.');
    }
}
