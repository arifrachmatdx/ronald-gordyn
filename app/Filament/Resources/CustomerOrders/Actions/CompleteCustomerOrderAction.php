<?php

namespace App\Filament\Resources\CustomerOrders\Actions;

use App\Models\CustomerOrder;
use App\Support\CustomerOrderAccess;
use App\Support\CustomerOrderFlow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CompleteCustomerOrderAction
{
    /** Aksi Filament untuk menyelesaikan pesanan barang jadi dan mengurangi stok. */
    public static function make(): Action
    {
        return Action::make('complete')
            ->label('Selesaikan')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomerOrder
                    && $record->isReadyMade()
                    && in_array($record->status, [
                        CustomerOrder::STATUS_PENDING,
                        CustomerOrder::STATUS_CONFIRMED,
                    ], true)
                    && CustomerOrderAccess::canManage(Auth::user());
            })
            ->requiresConfirmation()
            ->modalHeading('Selesaikan Pesanan')
            ->modalDescription('Stok barang jadi akan dikurangi sesuai pesanan.')
            ->action(function (Action $action): void {
                /** @var CustomerOrder $record */
                $record = $action->getRecord();

                try {
                    CustomerOrderFlow::complete($record->fresh());

                    Notification::make()
                        ->title('Pesanan selesai')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal menyelesaikan pesanan')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
