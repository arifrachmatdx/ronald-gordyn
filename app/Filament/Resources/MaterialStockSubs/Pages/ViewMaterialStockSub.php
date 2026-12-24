<?php

namespace App\Filament\Resources\MaterialStockSubs\Pages;

use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStockSubs\MaterialStockSubResource;
use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewMaterialStockSub extends ViewRecord
{
    protected static string $resource = MaterialStockSubResource::class;

    public function getTitle(): string | Htmlable
    {
        return $this->getRecord()->name;
    }

    public function getHeading(): string | Htmlable
    {
        return $this->getRecord()->name;
    }

    public function getSubheading(): string | Htmlable | null
    {
        $category = $this->getRecord()->category?->name;

        return $category ? "Kategori: {$category}" : null;
    }

    protected function getHeaderActions(): array
    {
        $category = $this->getRecord()->category;

        return [
            Action::make('backToCategory')
                ->label('Kembali ke Kategori')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => $category
                    ? MaterialStockGroupResource::getUrl('view', ['record' => $category])
                    : MaterialStockGroupResource::getUrl('index')),
            Action::make('createStock')
                ->label('Tambah Stok Varian')
                ->icon('heroicon-o-plus')
                ->url(MaterialStockResource::getUrl('create'))
                ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()
                    && (auth()->user()?->can('Create:MaterialStock') ?? false)),
        ];
    }
}
