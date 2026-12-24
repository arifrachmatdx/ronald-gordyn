<?php

namespace App\Filament\Resources\MaterialSubCategories\Pages;

use App\Filament\Resources\Concerns\HasResourceBoardPage;
use App\Filament\Resources\MaterialSubCategories\MaterialSubCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMaterialSubCategories extends ListRecords
{
    use HasResourceBoardPage;

    protected static string $resource = MaterialSubCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Sub-kategori'),
        ];
    }
}
