<?php

namespace App\Filament\Resources\MaterialStocks\Pages;

use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStockSubs\MaterialStockSubResource;
use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewMaterialStock extends ViewRecord
{
    protected static string $resource = MaterialStockResource::class;

    public function getTitle(): string | Htmlable
    {
        return $this->getRecord()->material?->name ?? 'Detail Stok Bahan';
    }

    protected function getHeaderActions(): array
    {
        $subCategory = $this->getRecord()->material?->subCategory;

        return [
            Action::make('backToSub')
                ->label('Kembali ke Sub-kategori')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => $subCategory
                    ? MaterialStockSubResource::getUrl('view', ['record' => $subCategory])
                    : MaterialStockGroupResource::getUrl('index'))
                ->visible(fn (): bool => $subCategory !== null),
            EditAction::make(),
        ];
    }
}
