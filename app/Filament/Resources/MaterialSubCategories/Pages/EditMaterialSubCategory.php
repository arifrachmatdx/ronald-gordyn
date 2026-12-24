<?php

namespace App\Filament\Resources\MaterialSubCategories\Pages;

use App\Filament\Resources\MaterialSubCategories\MaterialSubCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMaterialSubCategory extends EditRecord
{
    protected static string $resource = MaterialSubCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
