<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Actions;

use App\Models\FinishedGoodRestock;
use App\Support\FinishedGoodRestockWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ConfirmFinishedGoodRestockWarehouseAction
{
    /** Aksi Filament untuk mengonfirmasi antrian restock oleh bagian produksi. */
    public static function make(): Action
    {
        return Action::make('confirmWarehouse')
            ->label('Konfirmasi')
            ->icon('heroicon-o-check')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof FinishedGoodRestock
                    && $record->canConfirmWarehouse()
                    && PanelAccess::isBagianProduksi();
            })
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi Restock Barang Jadi')
            ->modalDescription('Restock akan masuk antrian pengerjaan bagian produksi.')
            ->action(function (Action $action): void {
                /** @var FinishedGoodRestock $record */
                $record = $action->getRecord();

                try {
                    FinishedGoodRestockWorkflow::confirm($record, Auth::id());

                    Notification::make()
                        ->title('Restock dikonfirmasi')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal mengonfirmasi')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
