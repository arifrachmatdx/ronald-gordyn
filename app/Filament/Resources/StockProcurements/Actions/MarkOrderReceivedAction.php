<?php

namespace App\Filament\Resources\StockProcurements\Actions;

use App\Models\StockProcurement;
use App\Support\StockProcurementFlow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class MarkOrderReceivedAction
{
    /** Aksi Filament untuk menandai pesanan bahan dari supplier sudah diterima. */
    public static function make(): Action
    {
        return Action::make('markReceived')
            ->label('Pesanan Diterima')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof StockProcurement
                    && $record->status === StockProcurement::STATUS_PROCESSING;
            })
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi Pesanan Diterima')
            ->modalDescription('Stok bahan akan ditambahkan sesuai jumlah pengadaan.')
            ->modalSubmitActionLabel('Ya, Pesanan Diterima')
            ->action(function (Action $action): void {
                /** @var StockProcurement $record */
                $record = $action->getRecord();

                StockProcurementFlow::markAsReceived($record);

                Notification::make()
                    ->title('Pesanan diterima')
                    ->body("Stok {$record->materialStock?->material?->name} bertambah {$record->quantity_needed} {$record->materialStock?->material?->unit?->code}.")
                    ->success()
                    ->send();
            });
    }
}
