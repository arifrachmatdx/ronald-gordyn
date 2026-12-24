<?php

namespace App\Filament\Resources\MaterialStockGroups\RelationManagers;

use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStockSubs\MaterialStockSubResource;
use App\Support\MaterialCategoryFields;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SubCategoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'subCategories';

    protected static ?string $title = 'Sub-kategori';

    protected static ?string $modelLabel = 'Sub-kategori';

    protected static ?string $pluralModelLabel = 'Sub-kategori';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return MaterialStockGroupResource::canViewStock();
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->whereHas('materialStocks')
                ->withCount([
                    'materialStocks as variants_count',
                    'materialStocks as low_stock_count' => fn (Builder $query): Builder => $query
                        ->whereColumn('material_stocks.stock', '<=', 'material_stocks.minimum_stock'),
                ])
                ->withSum('materialStocks as total_stock', 'stock')
                ->orderBy('name'))
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Sub-kategori')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('variants_count')
                    ->label('Varian')
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),
                TextColumn::make('total_stock')
                    ->label('Total Stok')
                    ->formatStateUsing(fn ($state): string => MaterialCategoryFields::formatMeasure($state ?? 0))
                    ->badge()
                    ->color(fn (Model $record): string => ((int) ($record->low_stock_count ?? 0)) > 0 ? 'danger' : 'success'),
                TextColumn::make('low_stock_count')
                    ->label('Menipis')
                    ->formatStateUsing(fn ($state): string => (int) $state > 0 ? (string) $state : '—')
                    ->badge()
                    ->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray')
                    ->alignCenter(),
            ])
            ->headerActions([])
            ->recordActions([
                Action::make('viewSub')
                    ->label('Lihat')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Model $record): string => MaterialStockSubResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Belum ada sub-kategori berstok')
            ->emptyStateDescription('Sub-kategori muncul di sini setelah bahan di dalamnya punya data stok.');
    }
}
