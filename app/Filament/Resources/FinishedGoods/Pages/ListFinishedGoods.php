<?php

namespace App\Filament\Resources\FinishedGoods\Pages;

use App\Filament\Resources\FinishedGoods\FinishedGoodResource;
use App\Filament\Resources\FinishedGoods\Widgets\FinishedGoodStats;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListFinishedGoods extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = FinishedGoodResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            FinishedGoodStats::class,
        ];
    }
}
