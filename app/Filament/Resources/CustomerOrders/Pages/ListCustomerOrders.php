<?php

namespace App\Filament\Resources\CustomerOrders\Pages;

use App\Filament\Resources\Concerns\HasResourceBoardPage;
use App\Filament\Resources\CustomerOrders\CustomerOrderResource;
use App\Filament\Resources\CustomerOrders\Widgets\CustomerOrderStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListCustomerOrders extends ListRecords
{
    use HasResourceBoardPage;

    protected static string $resource = CustomerOrderResource::class;

    protected Width | string | null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Buat Pesanan')
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            CustomerOrderStats::class,
        ];
    }
}
