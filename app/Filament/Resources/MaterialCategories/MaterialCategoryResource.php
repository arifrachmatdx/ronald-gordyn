<?php

namespace App\Filament\Resources\MaterialCategories;

use App\Filament\Resources\MaterialCategories\Pages\CreateMaterialCategory;
use App\Filament\Resources\MaterialCategories\Pages\EditMaterialCategory;
use App\Filament\Resources\MaterialCategories\Pages\ListMaterialCategories;
use App\Filament\Resources\MaterialCategories\Pages\ViewMaterialCategory;
use App\Filament\Resources\MaterialCategories\Schemas\MaterialCategoryForm;
use App\Filament\Resources\MaterialCategories\Schemas\MaterialCategoryInfolist;
use App\Filament\Resources\MaterialCategories\Tables\MaterialCategoriesTable;
use App\Filament\Resources\MaterialCategories\Widgets\MaterialCategoryStats;
use App\Models\MaterialCategory;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MaterialCategoryResource extends Resource
{
    protected static ?string $model = MaterialCategory::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::DATA_MASTER;

    protected static ?string $navigationLabel = 'Kategori Bahan';

    protected static ?string $modelLabel = 'Kategori Material';

    protected static ?string $pluralModelLabel = 'Kategori Material';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return MaterialCategoryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MaterialCategoryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaterialCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SubCategoriesRelationManager::class,
        ];
    }

    public static function getWidgets(): array
    {
        return [
            MaterialCategoryStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterialCategories::route('/'),
            'create' => CreateMaterialCategory::route('/create'),
            'view' => ViewMaterialCategory::route('/{record}'),
            'edit' => EditMaterialCategory::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }
}
