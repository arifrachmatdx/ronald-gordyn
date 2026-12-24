<?php

namespace App\Filament\Resources\MaterialStockGroups\Pages;

use App\Filament\Resources\Concerns\HasResourceBoardPage;
use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStockGroups\Widgets\MaterialStockGroupStats;
use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListMaterialStockGroups extends ListRecords
{
    use HasResourceBoardPage;

    protected static string $resource = MaterialStockGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createStock')
                ->label('Atur Stok Bahan')
                ->icon('heroicon-o-plus')
                ->url(MaterialStockResource::getUrl('create'))
                ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()
                    && (auth()->user()?->can('Create:MaterialStock') ?? false)),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MaterialStockGroupStats::class,
        ];
    }
}
