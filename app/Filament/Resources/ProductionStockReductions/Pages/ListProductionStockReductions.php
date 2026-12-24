<?php

namespace App\Filament\Resources\ProductionStockReductions\Pages;

use App\Filament\Resources\ProductionStockReductions\ProductionStockReductionResource;
use App\Filament\Resources\ProductionStockReductions\Widgets\ProductionStockReductionStats;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListProductionStockReductions extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = ProductionStockReductionResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            ProductionStockReductionStats::class,
        ];
    }
}
