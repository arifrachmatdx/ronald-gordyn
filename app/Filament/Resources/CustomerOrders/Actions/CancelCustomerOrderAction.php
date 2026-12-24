<?php

namespace App\Filament\Resources\CustomerOrders\Actions;

use App\Models\CustomerOrder;
use App\Support\ActivityLogger;
use App\Support\CustomerOrderAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class CancelCustomerOrderAction
{
    /** Aksi Filament untuk membatalkan pesanan yang belum selesai. */
    public static function make(): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomerOrder
                    && CustomerOrderAccess::canManage(Auth::user())
                    && $record->status !== CustomerOrder::STATUS_COMPLETED
                    && $record->status !== CustomerOrder::STATUS_CANCELLED
                    && ($record->canSubmitCustomReport() || $record->isReadyMade());
            })
            ->requiresConfirmation()
            ->modalHeading('Batalkan Pesanan')
            ->action(function (Action $action): void {
                /** @var CustomerOrder $record */
                $record = $action->getRecord();

                $record->update(['status' => CustomerOrder::STATUS_CANCELLED]);

                ActivityLogger::log(
                    ActivityLogger::ORDER_CANCELLED,
                    "Membatalkan pesanan {$record->code}.",
                    $record,
                    $record,
                );

                Notification::make()
                    ->title('Pesanan dibatalkan')
                    ->warning()
                    ->send();
            });
    }
}
