<?php

namespace App\Filament\Resources\CustomerOrders\Pages;

use App\Filament\Resources\CustomerOrders\Actions\CancelCustomerOrderAction;
use App\Filament\Resources\CustomerOrders\Actions\CompleteCustomerOrderAction;
use App\Filament\Resources\CustomerOrders\Actions\ContactCustomerWhatsAppAction;
use App\Filament\Resources\CustomerOrders\Actions\PrintCustomerOrderDownPaymentReceiptAction;
use App\Filament\Resources\CustomerOrders\Actions\PrintCustomerOrderReceiptAction;
use App\Filament\Resources\CustomerOrders\Actions\RecordCustomerOrderPaymentAction;
use App\Filament\Resources\CustomerOrders\Actions\SubmitCustomOrderReportAction;
use App\Filament\Resources\CustomerOrders\CustomerOrderResource;
use App\Support\CustomerOrderAccess;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCustomerOrder extends ViewRecord
{
    protected static string $resource = CustomerOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SubmitCustomOrderReportAction::make(),
            EditAction::make()
                ->visible(fn (): bool => CustomerOrderAccess::canManage(auth()->user())
                    && $this->getRecord()->isEditable()
                    && ($this->getRecord()->isReadyMade() || $this->getRecord()->canSubmitCustomReport())),
            RecordCustomerOrderPaymentAction::make(),
            PrintCustomerOrderDownPaymentReceiptAction::make(),
            PrintCustomerOrderReceiptAction::make(),
            ContactCustomerWhatsAppAction::make(),
            CompleteCustomerOrderAction::make(),
            CancelCustomerOrderAction::make(),
        ];
    }
}
