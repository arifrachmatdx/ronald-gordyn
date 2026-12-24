<?php

namespace App\Filament\Resources\Productions\Actions;

use App\Models\Production;
use App\Support\ProductionFlow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class MarkProductionCompleteAction
{
    /** Aksi Filament untuk menandai produksi selesai dan mengurangi stok bahan. */
    public static function make(): Action
    {
        return Action::make('markComplete')
            ->label('Produksi Selesai')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof Production
                    && $record->status === Production::STATUS_PROCESSING;
            })
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi Produksi Selesai')
            ->modalDescription('Stok bahan akan dikurangi sesuai rencana produksi dan barang jadi ditandai selesai.')
            ->modalSubmitActionLabel('Ya, Produksi Selesai')
            ->action(function (Action $action): void {
                /** @var Production $record */
                $record = $action->getRecord();

                try {
                    ProductionFlow::markAsCompleted($record, Auth::id());
                } catch (\Illuminate\Validation\ValidationException $exception) {
                    Notification::make()
                        ->title('Produksi gagal diselesaikan')
                        ->body(collect($exception->errors())->flatten()->first() ?? 'Stok bahan tidak mencukupi.')
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Produksi selesai')
                    ->body("Gorden {$record->product_name} selesai diproduksi. Stok bahan telah dikurangi.")
                    ->success()
                    ->send();
            });
    }
}
