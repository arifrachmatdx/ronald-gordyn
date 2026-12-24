<?php

namespace App\Filament\Resources\MaterialCategories\Pages;

use App\Filament\Resources\MaterialCategories\MaterialCategoryResource;
use App\Filament\Resources\MaterialCategories\Widgets\MaterialCategoryStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListMaterialCategories extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = MaterialCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Kategori'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MaterialCategoryStats::class,
        ];
    }
}
