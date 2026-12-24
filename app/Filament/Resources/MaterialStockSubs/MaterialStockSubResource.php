<?php

namespace App\Filament\Resources\MaterialStockSubs;

use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStockSubs\Pages\ViewMaterialStockSub;
use App\Filament\Resources\MaterialStockSubs\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\MaterialStockSubs\Schemas\MaterialStockSubInfolist;
use App\Models\MaterialSubCategory;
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

class MaterialStockSubResource extends Resource
{
    protected static ?string $model = MaterialSubCategory::class;

    protected static ?string $slug = 'material-stock-subs';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::STOK;

    protected static ?string $navigationLabel = 'Sub Stok Bahan';

    protected static ?string $modelLabel = 'Sub-kategori Stok';

    protected static ?string $pluralModelLabel = 'Sub-kategori Stok';

    protected static bool $shouldRegisterNavigation = false;

    /** Akses mengikuti permission Stok Bahan. */
    public static function getAuthorizationResponse(string | UnitEnum $action, ?Model $record = null): Response
    {
        $actionName = $action instanceof UnitEnum ? $action->name : (string) $action;

        if (in_array($actionName, ['viewAny', 'view'], true)) {
            return MaterialStockGroupResource::canViewStock()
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
        return MaterialStockSubInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table;
    }

    public static function getRelations(): array
    {
        return [
            VariantsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'view' => ViewMaterialStockSub::route('/{record}'),
        ];
    }

    /**
     * Resource ini tidak punya halaman index (hanya drill-down dari kategori).
     *
     * @param  array<mixed>  $parameters
     */
    public static function getIndexUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false): string
    {
        return MaterialStockGroupResource::getUrl('index', $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['category'])
            ->withCount([
                'materialStocks as variants_count',
                'materialStocks as low_stock_count' => fn (Builder $query): Builder => $query
                    ->whereColumn('material_stocks.stock', '<=', 'material_stocks.minimum_stock'),
            ])
            ->withSum('materialStocks as total_stock', 'stock')
            ->whereHas('materialStocks');
    }
}
