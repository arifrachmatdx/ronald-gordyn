<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Widgets\CustomerStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListCustomers extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Pelanggan'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            CustomerStats::class,
        ];
    }
}
