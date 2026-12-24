<?php

namespace App\Filament\Resources\StockProcurements;

use App\Filament\Resources\StockProcurements\Pages\ListStockProcurements;
use App\Filament\Resources\StockProcurements\Pages\ViewStockProcurement;
use App\Filament\Resources\StockProcurements\Schemas\StockProcurementForm;
use App\Filament\Resources\StockProcurements\Schemas\StockProcurementInfolist;
use App\Filament\Resources\StockProcurements\Tables\StockProcurementsTable;
use App\Filament\Resources\StockProcurements\Widgets\StockProcurementHistoryStats;
use App\Filament\Resources\StockProcurements\Widgets\StockProcurementStats;
use App\Models\StockProcurement;
use App\Support\Filament\NavigationGroups;
use App\Support\PanelAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StockProcurementResource extends Resource
{
    protected static ?string $model = StockProcurement::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $navigationLabel = 'Ajukan Bahan';

    protected static ?string $modelLabel = 'Pengadaan Bahan';

    protected static ?string $pluralModelLabel = 'Pengadaan Bahan';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return NavigationGroups::RESTOCK;
    }

    public static function getNavigationLabel(): string
    {
        return PanelAccess::isOwnerOrSuperAdmin()
            ? 'Proses Pengadaan Bahan'
            : 'Ajukan Bahan';
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function form(Schema $schema): Schema
    {
        return StockProcurementForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return StockProcurementInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockProcurementsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            StockProcurementStats::class,
            StockProcurementHistoryStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockProcurements::route('/'),
            'view' => ViewStockProcurement::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::query()
            ->active()
            ->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['materialStock.material.category', 'materialStock.material.unit', 'supplier', 'pendingReport']);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
