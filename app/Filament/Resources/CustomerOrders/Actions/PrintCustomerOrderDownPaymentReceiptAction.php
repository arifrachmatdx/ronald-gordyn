<?php

namespace App\Filament\Resources\CustomerOrders\Actions;

use App\Models\CustomerOrder;
use App\Support\CustomerOrderReceipt;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

class PrintCustomerOrderDownPaymentReceiptAction
{
    /** Aksi Filament untuk mencetak resi uang muka (DP). */
    public static function make(): Action
    {
        return Action::make('printDownPaymentReceipt')
            ->label('Cetak Resi DP')
            ->icon('heroicon-o-document-text')
            ->color('warning')
            ->url(fn (?Model $record = null): ?string => ($order = self::orderFrom($record))
                ? CustomerOrderReceipt::url($order, CustomerOrderReceipt::KIND_DOWN_PAYMENT)
                : null)
            ->openUrlInNewTab()
            ->visible(fn (?Model $record = null): bool => ($order = self::orderFrom($record))
                && CustomerOrderReceipt::canAccess(
                    auth()->user(),
                    $order,
                    CustomerOrderReceipt::KIND_DOWN_PAYMENT,
                ));
    }

    protected static function orderFrom(?Model $record): ?CustomerOrder
    {
        if ($record instanceof CustomerOrder) {
            return $record;
        }

        if ($record && method_exists($record, 'customerOrder')) {
            $order = $record->customerOrder;

            return $order instanceof CustomerOrder ? $order : null;
        }

        return null;
    }
}
