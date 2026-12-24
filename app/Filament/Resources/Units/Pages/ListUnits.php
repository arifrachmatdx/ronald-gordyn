<?php

namespace App\Filament\Resources\Units\Pages;

use App\Filament\Resources\Units\UnitResource;
use App\Filament\Resources\Units\Widgets\UnitStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListUnits extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = UnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Satuan'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            UnitStats::class,
        ];
    }
}
