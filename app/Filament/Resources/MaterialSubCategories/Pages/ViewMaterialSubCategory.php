<?php

namespace App\Filament\Resources\MaterialSubCategories\Pages;

use App\Filament\Resources\MaterialSubCategories\MaterialSubCategoryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMaterialSubCategory extends ViewRecord
{
    protected static string $resource = MaterialSubCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
