<?php

namespace App\Filament\Resources\MaterialStocks\Pages;

use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStockSubs\MaterialStockSubResource;
use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMaterialStock extends CreateRecord
{
    protected static string $resource = MaterialStockResource::class;

    protected function getRedirectUrl(): string
    {
        $subCategory = $this->getRecord()->material?->subCategory;

        if ($subCategory) {
            return MaterialStockSubResource::getUrl('view', ['record' => $subCategory]);
        }

        return MaterialStockGroupResource::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Stok bahan berhasil diatur';
    }
}
