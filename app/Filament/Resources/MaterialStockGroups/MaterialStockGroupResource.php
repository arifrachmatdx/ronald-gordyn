<?php

namespace App\Filament\Resources\MaterialStockGroups;

use App\Filament\Resources\MaterialStockGroups\Pages\ListMaterialStockGroups;
use App\Filament\Resources\MaterialStockGroups\Pages\ViewMaterialStockGroup;
use App\Filament\Resources\MaterialStockGroups\RelationManagers\SubCategoriesRelationManager;
use App\Filament\Resources\MaterialStockGroups\Schemas\MaterialStockGroupInfolist;
use App\Filament\Resources\MaterialStockGroups\Tables\MaterialStockGroupsTable;
use App\Filament\Resources\MaterialStockGroups\Widgets\MaterialStockGroupStats;
use App\Models\MaterialCategory;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MaterialStockGroupResource extends Resource
{
    protected static ?string $model = MaterialCategory::class;

    protected static ?string $slug = 'material-stocks';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::STOK;

    protected static ?string $navigationLabel = 'Stok Bahan';

    protected static ?string $modelLabel = 'Kategori Stok';

    protected static ?string $pluralModelLabel = 'Stok Bahan';

    protected static ?int $navigationSort = 1;

    /** Akses mengikuti permission Stok Bahan, bukan Kategori Bahan. */
    public static function canViewStock(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->can('ViewAny:MaterialStock') || $user->can('View:MaterialStock'));
    }

    public static function getAuthorizationResponse(string | UnitEnum $action, ?Model $record = null): Response
    {
        $actionName = $action instanceof UnitEnum ? $action->name : (string) $action;

        if (in_array($actionName, ['viewAny', 'view'], true)) {
            return static::canViewStock()
                ? Response::allow()
                : Response::deny();
        }

        if (in_array($actionName, ['create', 'update', 'delete', 'deleteAny', 'forceDelete', 'forceDeleteAny', 'restore', 'restoreAny', 'replicate', 'reorder'], true)) {
            return Response::deny();
        }

        return parent::getAuthorizationResponse($action, $record);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return MaterialStockGroupInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaterialStockGroupsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            SubCategoriesRelationManager::class,
        ];
    }

    public static function getWidgets(): array
    {
        return [
            MaterialStockGroupStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterialStockGroups::route('/'),
            'view' => ViewMaterialStockGroup::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount([
                'subCategories as sub_categories_count' => fn (Builder $query): Builder => $query
                    ->whereHas('materialStocks'),
                'materialStocks as variants_count',
                'materialStocks as low_stock_count' => fn (Builder $query): Builder => $query
                    ->whereColumn('material_stocks.stock', '<=', 'material_stocks.minimum_stock'),
            ])
            ->withSum('materialStocks as total_stock', 'stock')
            ->whereHas('materialStocks')
            ->orderBy('name');
    }
}
