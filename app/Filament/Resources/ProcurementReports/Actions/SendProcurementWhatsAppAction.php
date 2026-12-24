<?php

namespace App\Filament\Resources\ProcurementReports\Actions;

use App\Models\ProcurementReport;
use App\Support\ProcurementWhatsApp;
use App\Support\StockProcurementFlow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Js;

class SendProcurementWhatsAppAction
{
    /** Aksi Filament untuk mengirim pesan WhatsApp pemesanan ke supplier. */
    public static function make(): Action
    {
        return Action::make('whatsapp')
            ->label('Pesan WhatsApp')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof ProcurementReport
                    && StockProcurementFlow::canSendWhatsApp($record);
            })
            ->disabled(function (Action $action): bool {
                $record = $action->getRecord();

                return ! ($record instanceof ProcurementReport)
                    || blank(ProcurementWhatsApp::url($record));
            })
            ->tooltip(function (Action $action): ?string {
                $record = $action->getRecord();

                if (! ($record instanceof ProcurementReport)) {
                    return null;
                }

                return blank($record->supplier?->phone)
                    ? 'Supplier belum memiliki nomor telepon.'
                    : null;
            })
            ->action(function (Action $action): void {
                /** @var ProcurementReport $record */
                $record = $action->getRecord();
                $url = ProcurementWhatsApp::url($record);

                if (blank($url)) {
                    return;
                }

                StockProcurementFlow::markAsOrdered($record);

                $action->getLivewire()->js(
                    'window.open(' . Js::from($url) . ', "_blank")',
                );

                Notification::make()
                    ->title('Pesanan sedang dipesan')
                    ->body('Status pengadaan stok diubah menjadi Sedang Dipesan.')
                    ->success()
                    ->send();
            });
    }
}
