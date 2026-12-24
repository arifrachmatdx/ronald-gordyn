<?php

namespace App\Filament\Resources\CustomerOrders;

use App\Filament\Resources\CustomerOrders\Pages\CreateCustomerOrder;
use App\Filament\Resources\CustomerOrders\Pages\EditCustomerOrder;
use App\Filament\Resources\CustomerOrders\Pages\ListCustomerOrders;
use App\Filament\Resources\CustomerOrders\Pages\ViewCustomerOrder;
use App\Filament\Resources\CustomerOrders\Schemas\CustomerOrderForm;
use App\Filament\Resources\CustomerOrders\Schemas\CustomerOrderInfolist;
use App\Filament\Resources\CustomerOrders\Tables\CustomerOrdersTable;
use App\Filament\Resources\CustomerOrders\Widgets\CustomerOrderStats;
use App\Models\CustomerOrder;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CustomerOrderResource extends Resource
{
    protected static ?string $model = CustomerOrder::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::PEMESANAN;

    protected static ?string $navigationLabel = 'Pesanan Pelanggan';

    protected static ?string $modelLabel = 'Pesanan Pelanggan';

    protected static ?string $pluralModelLabel = 'Pesanan Pelanggan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return CustomerOrderForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CustomerOrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomerOrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            CustomerOrderStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomerOrders::route('/'),
            'create' => CreateCustomerOrder::route('/create'),
            'view' => ViewCustomerOrder::route('/{record}'),
            'edit' => EditCustomerOrder::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()->active()->count();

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
                'customer',
                'createdBy',
                'activeCustomOrderReport',
                'items.finishedGoodStock',
                'materialItems.materialStock.material.unit',
                'materialItems.materialStock.material.category',
            ])
            ->withCount('items');
    }
}
