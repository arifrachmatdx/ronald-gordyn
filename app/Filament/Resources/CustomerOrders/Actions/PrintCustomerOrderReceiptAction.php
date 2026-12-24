<?php

namespace App\Filament\Resources\CustomerOrders\Actions;

use App\Models\CustomerOrder;
use App\Support\CustomerOrderReceipt;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

class PrintCustomerOrderReceiptAction
{
    /** Aksi Filament untuk membuka halaman cetak bon/resi pesanan. */
    public static function make(): Action
    {
        return Action::make('printReceipt')
            ->label('Cetak Bon / Resi')
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->url(fn (?Model $record = null): ?string => self::orderFrom($record)
                ? CustomerOrderReceipt::url(self::orderFrom($record))
                : null)
            ->openUrlInNewTab()
            ->visible(fn (?Model $record = null): bool => ($order = self::orderFrom($record))
                && CustomerOrderReceipt::canAccess(
                    auth()->user(),
                    $order,
                    CustomerOrderReceipt::KIND_FULL,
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
