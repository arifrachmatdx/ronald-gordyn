<?php

namespace App\Filament\Resources\Productions\Actions;

use App\Models\Production;
use App\Support\PanelAccess;
use App\Support\ProductionWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ConfirmProductionWarehouseAction
{
    /** Aksi Filament untuk mengonfirmasi antrian produksi oleh bagian produksi. */
    public static function make(): Action
    {
        return Action::make('confirmWarehouse')
            ->label('Konfirmasi')
            ->icon('heroicon-o-check')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof Production
                    && $record->canConfirmWarehouse()
                    && PanelAccess::isBagianProduksi();
            })
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi Produksi Barang Jadi')
            ->modalDescription('Produksi akan masuk antrian pengerjaan bagian produksi.')
            ->action(function (Action $action): void {
                /** @var Production $record */
                $record = $action->getRecord();

                try {
                    ProductionWorkflow::confirm($record, Auth::id());

                    Notification::make()
                        ->title('Produksi dikonfirmasi')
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
