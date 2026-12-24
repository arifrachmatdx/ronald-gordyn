<?php

namespace App\Filament\Resources\MaterialStockGroups\Pages;

use App\Filament\Resources\MaterialStockGroups\MaterialStockGroupResource;
use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewMaterialStockGroup extends ViewRecord
{
    protected static string $resource = MaterialStockGroupResource::class;

    public function getTitle(): string | Htmlable
    {
        return $this->getRecord()->name;
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Pilih sub-kategori, lalu lihat data bahan dan stoknya.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label('Semua Kategori')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(MaterialStockGroupResource::getUrl('index')),
            Action::make('createStock')
                ->label('Atur Stok Bahan')
                ->icon('heroicon-o-plus')
                ->url(MaterialStockResource::getUrl('create'))
                ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()
                    && (auth()->user()?->can('Create:MaterialStock') ?? false)),
        ];
    }
}
