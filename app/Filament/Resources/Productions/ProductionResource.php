<?php

namespace App\Filament\Resources\Productions;

use App\Filament\Resources\Productions\Pages\CreateProduction;
use App\Filament\Resources\Productions\Pages\ListProductions;
use App\Filament\Resources\Productions\Pages\ViewProduction;
use App\Filament\Resources\Productions\Schemas\ProductionForm;
use App\Filament\Resources\Productions\Schemas\ProductionInfolist;
use App\Filament\Resources\Productions\Tables\ProductionsTable;
use App\Filament\Resources\Productions\Widgets\ProductionHistoryStats;
use App\Filament\Resources\Productions\Widgets\ProductionStats;
use App\Models\Production;
use App\Support\Filament\NavigationGroups;
use App\Support\PanelAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProductionResource extends Resource
{
    protected static ?string $model = Production::class;

    protected static ?string $recordTitleAttribute = 'product_name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $modelLabel = 'Produksi Barang Jadi';

    protected static ?string $pluralModelLabel = 'Produksi Barang Jadi';

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return NavigationGroups::PRODUKSI;
    }

    public static function getNavigationLabel(): string
    {
        if (PanelAccess::isBagianProduksi()) {
            return 'Antrian Produksi';
        }

        return 'Ajukan Produksi';
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function form(Schema $schema): Schema
    {
        return ProductionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProductionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            ProductionStats::class,
            ProductionHistoryStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductions::route('/'),
            'create' => CreateProduction::route('/create'),
            'view' => ViewProduction::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $query = PanelAccess::isBagianProduksi()
            ? static::getModel()::query()->warehouseQueue()
            : static::getModel()::query()->active();

        $count = $query->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'submittedBy',
                'producedBy',
                'confirmedBy',
                'pendingReport',
                'pendingCompletionReport',
                'items.materialStock.material.category',
                'items.materialStock.material.unit',
                'items.production',
            ]);
    }

    public static function canCreate(): bool
    {
        return static::can('create');
    }

    public static function canEdit($record): bool
    {
        return false;
    }
}
