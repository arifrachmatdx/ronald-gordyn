<?php

namespace App\Filament\Resources\MaterialStocks;

use App\Filament\Resources\MaterialStocks\Pages\CreateMaterialStock;
use App\Filament\Resources\MaterialStocks\Pages\EditMaterialStock;
use App\Filament\Resources\MaterialStocks\Pages\ListMaterialStocks;
use App\Filament\Resources\MaterialStocks\Pages\ViewMaterialStock;
use App\Filament\Resources\MaterialStocks\Schemas\MaterialStockForm;
use App\Filament\Resources\MaterialStocks\Schemas\MaterialStockInfolist;
use App\Filament\Resources\MaterialStocks\Tables\MaterialStocksTable;
use App\Filament\Resources\MaterialStocks\Widgets\MaterialStockStats;
use App\Models\MaterialStock;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MaterialStockResource extends Resource
{
    protected static ?string $model = MaterialStock::class;

    protected static ?string $slug = 'material-stock-items';

    protected static ?string $recordTitleAttribute = 'material.name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::STOK;

    protected static ?string $navigationLabel = 'Stok Bahan';

    protected static ?string $modelLabel = 'Stok Bahan';

    protected static ?string $pluralModelLabel = 'Stok Bahan';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return MaterialStockForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MaterialStockInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaterialStocksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            MaterialStockStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterialStocks::route('/'),
            'create' => CreateMaterialStock::route('/create'),
            'view' => ViewMaterialStock::route('/{record}'),
            'edit' => EditMaterialStock::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->with([
            'material.category',
            'material.subCategory',
            'material.unit',
            'stockReductions.production',
        ]);
    }
}
