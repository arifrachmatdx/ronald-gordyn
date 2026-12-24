<?php

namespace App\Filament\Resources\MaterialStocks\Pages;

use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStockSubs\MaterialStockSubResource;
use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMaterialStock extends EditRecord
{
    protected static string $resource = MaterialStockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->successRedirectUrl(MaterialStockGroupResource::getUrl('index')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        $subCategory = $this->getRecord()->material?->subCategory;

        if ($subCategory) {
            return MaterialStockSubResource::getUrl('view', ['record' => $subCategory]);
        }

        return MaterialStockGroupResource::getUrl('index');
    }
}
