<?php

namespace App\Filament\Resources\FinishedGoods;

use App\Filament\Resources\FinishedGoods\Pages\CreateFinishedGood;
use App\Filament\Resources\FinishedGoods\Pages\EditFinishedGood;
use App\Filament\Resources\FinishedGoods\Pages\ListFinishedGoods;
use App\Filament\Resources\FinishedGoods\Pages\ViewFinishedGood;
use App\Filament\Resources\FinishedGoods\Schemas\FinishedGoodForm;
use App\Filament\Resources\FinishedGoods\Schemas\FinishedGoodInfolist;
use App\Filament\Resources\FinishedGoods\Tables\FinishedGoodsTable;
use App\Filament\Resources\FinishedGoods\Widgets\FinishedGoodStats;
use App\Models\FinishedGoodStock;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class FinishedGoodResource extends Resource
{
    protected static ?string $model = FinishedGoodStock::class;

    protected static ?string $recordTitleAttribute = 'product_name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::STOK;

    protected static ?string $navigationLabel = 'Barang Jadi';

    protected static ?string $modelLabel = 'Barang Jadi';

    protected static ?string $pluralModelLabel = 'Barang Jadi';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return FinishedGoodForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FinishedGoodInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FinishedGoodsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            FinishedGoodStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinishedGoods::route('/'),
            'create' => CreateFinishedGood::route('/create'),
            'view' => ViewFinishedGood::route('/{record}'),
            'edit' => EditFinishedGood::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()->requiringRestock()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['activeRestock']);
    }
}
