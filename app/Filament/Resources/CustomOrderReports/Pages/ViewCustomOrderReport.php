<?php

namespace App\Filament\Resources\CustomOrderReports\Pages;

use App\Filament\Resources\CustomOrderReports\Actions\CompleteCustomOrderReportAction;
use App\Filament\Resources\CustomOrderReports\Actions\ConfirmCustomOrderReportAction;
use App\Filament\Resources\CustomOrderReports\Actions\RejectCustomOrderReportAction;
use App\Filament\Resources\CustomOrderReports\Actions\StartCustomOrderWorkAction;
use App\Filament\Resources\CustomOrderReports\Actions\UpdateCustomOrderWorkStatusAction;
use App\Filament\Resources\CustomOrderReports\CustomOrderReportResource;
use App\Filament\Resources\CustomerOrders\Actions\ContactCustomerWhatsAppAction;
use App\Filament\Resources\CustomerOrders\Actions\PrintCustomerOrderDownPaymentReceiptAction;
use App\Filament\Resources\CustomerOrders\Actions\PrintCustomerOrderReceiptAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCustomOrderReport extends ViewRecord
{
    protected static string $resource = CustomOrderReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ConfirmCustomOrderReportAction::make(),
            RejectCustomOrderReportAction::make(),
            StartCustomOrderWorkAction::make(),
            UpdateCustomOrderWorkStatusAction::make(),
            CompleteCustomOrderReportAction::make(),
            ContactCustomerWhatsAppAction::make(),
            PrintCustomerOrderDownPaymentReceiptAction::make(),
            PrintCustomerOrderReceiptAction::make(),
        ];
    }
}
