<?php

namespace App\Filament\Resources\Materials\Pages;

use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\Materials\Widgets\MaterialStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListMaterials extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = MaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Bahan'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MaterialStats::class,
        ];
    }
}
