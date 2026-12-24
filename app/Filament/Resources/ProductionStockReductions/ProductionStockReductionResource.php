<?php

namespace App\Filament\Resources\ProductionStockReductions;

use App\Filament\Resources\ProductionStockReductions\Pages\ListProductionStockReductions;
use App\Filament\Resources\ProductionStockReductions\Pages\ViewProductionStockReduction;
use App\Filament\Resources\ProductionStockReductions\Schemas\ProductionStockReductionInfolist;
use App\Filament\Resources\ProductionStockReductions\Tables\ProductionStockReductionsTable;
use App\Filament\Resources\ProductionStockReductions\Widgets\ProductionStockReductionStats;
use App\Models\ProductionStockReduction;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProductionStockReductionResource extends Resource
{
    protected static ?string $model = ProductionStockReduction::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingDown;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::STOK;

    protected static ?string $navigationLabel = 'Riwayat Pengurangan Stok';

    protected static ?string $modelLabel = 'Pengurangan Stok Produksi';

    protected static ?string $pluralModelLabel = 'Riwayat Pengurangan Stok';

    protected static ?int $navigationSort = 6;

    public static function infolist(Schema $schema): Schema
    {
        return ProductionStockReductionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductionStockReductionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            ProductionStockReductionStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductionStockReductions::route('/'),
            'view' => ViewProductionStockReduction::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'production',
                'materialStock.material.category',
                'materialStock.material.unit',
                'reducedBy',
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }
}
