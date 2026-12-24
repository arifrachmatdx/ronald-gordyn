<?php

namespace App\Filament\Resources\MaterialSubCategories;

use App\Filament\Resources\MaterialSubCategories\Pages\CreateMaterialSubCategory;
use App\Filament\Resources\MaterialSubCategories\Pages\EditMaterialSubCategory;
use App\Filament\Resources\MaterialSubCategories\Pages\ListMaterialSubCategories;
use App\Filament\Resources\MaterialSubCategories\Pages\ViewMaterialSubCategory;
use App\Filament\Resources\MaterialSubCategories\Schemas\MaterialSubCategoryForm;
use App\Filament\Resources\MaterialSubCategories\Schemas\MaterialSubCategoryInfolist;
use App\Filament\Resources\MaterialSubCategories\Tables\MaterialSubCategoriesTable;
use App\Models\MaterialSubCategory;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MaterialSubCategoryResource extends Resource
{
    protected static ?string $model = MaterialSubCategory::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::DATA_MASTER;

    protected static ?string $navigationLabel = 'Sub-kategori Bahan';

    protected static ?string $modelLabel = 'Sub-kategori Bahan';

    protected static ?string $pluralModelLabel = 'Sub-kategori Bahan';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return MaterialSubCategoryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MaterialSubCategoryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaterialSubCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterialSubCategories::route('/'),
            'create' => CreateMaterialSubCategory::route('/create'),
            'view' => ViewMaterialSubCategory::route('/{record}'),
            'edit' => EditMaterialSubCategory::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['category'])
            ->withCount('materials');
    }
}
