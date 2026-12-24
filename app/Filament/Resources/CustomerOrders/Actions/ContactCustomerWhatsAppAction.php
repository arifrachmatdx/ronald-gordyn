<?php

namespace App\Filament\Resources\CustomerOrders\Actions;

use App\Models\CustomerOrder;
use App\Support\CustomerOrderWhatsApp;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Js;

class ContactCustomerWhatsAppAction
{
    /** Aksi Filament untuk menghubungi pelanggan via WhatsApp. */
    public static function make(): Action
    {
        return Action::make('contactWhatsApp')
            ->label('Hubungi WhatsApp')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('success')
            ->visible(fn (?Model $record = null): bool => ($order = self::orderFrom($record))
                && CustomerOrderWhatsApp::canContact($order))
            ->disabled(fn (?Model $record = null): bool => ! ($order = self::orderFrom($record))
                || blank(CustomerOrderWhatsApp::url($order)))
            ->tooltip(function (?Model $record = null): ?string {
                $order = self::orderFrom($record);

                if (! $order) {
                    return null;
                }

                return blank($order->customer?->phone)
                    ? 'Pelanggan belum memiliki nomor telepon.'
                    : null;
            })
            ->action(function (Action $action): void {
                $order = self::orderFrom($action->getRecord());

                if (! $order) {
                    return;
                }

                $url = CustomerOrderWhatsApp::url($order);

                if (blank($url)) {
                    Notification::make()
                        ->title('Nomor WhatsApp tidak valid')
                        ->body('Periksa nomor telepon pelanggan.')
                        ->danger()
                        ->send();

                    return;
                }

                $action->getLivewire()->js(
                    'window.open(' . Js::from($url) . ', "_blank")',
                );
            });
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
