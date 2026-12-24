<?php

namespace App\Filament\Resources\Productions\Actions;

use App\Models\Production;
use App\Support\PanelAccess;
use App\Support\ProductionWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class StartProductionWorkAction
{
    /** Aksi Filament untuk memulai pengerjaan produksi barang jadi di Bagian Produksi. */
    public static function make(): Action
    {
        return Action::make('startWork')
            ->label('Mulai Kerja')
            ->icon('heroicon-o-play')
            ->color('primary')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof Production
                    && $record->canStartWork()
                    && PanelAccess::isBagianProduksi();
            })
            ->requiresConfirmation()
            ->modalHeading('Mulai Pengerjaan Produksi')
            ->action(function (Action $action): void {
                /** @var Production $record */
                $record = $action->getRecord();

                try {
                    ProductionWorkflow::startWork($record);

                    Notification::make()
                        ->title('Pengerjaan produksi dimulai')
                        ->body('Status pengerjaan: Pemotongan')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal memulai pengerjaan')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
