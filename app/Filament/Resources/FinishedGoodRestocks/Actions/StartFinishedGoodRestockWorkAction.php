<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Actions;

use App\Models\FinishedGoodRestock;
use App\Support\FinishedGoodRestockWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class StartFinishedGoodRestockWorkAction
{
    /** Aksi Filament untuk memulai pengerjaan restock barang jadi di Bagian Produksi. */
    public static function make(): Action
    {
        return Action::make('startWork')
            ->label('Mulai Kerja')
            ->icon('heroicon-o-play')
            ->color('primary')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof FinishedGoodRestock
                    && $record->canStartWork()
                    && PanelAccess::isBagianProduksi();
            })
            ->requiresConfirmation()
            ->modalHeading('Mulai Pengerjaan Restock')
            ->action(function (Action $action): void {
                /** @var FinishedGoodRestock $record */
                $record = $action->getRecord();

                try {
                    FinishedGoodRestockWorkflow::startWork($record);

                    Notification::make()
                        ->title('Pengerjaan restock dimulai')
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
