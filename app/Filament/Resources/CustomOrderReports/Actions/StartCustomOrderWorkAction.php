<?php

namespace App\Filament\Resources\CustomOrderReports\Actions;

use App\Models\CustomOrderReport;
use App\Support\CustomOrderWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class StartCustomOrderWorkAction
{
    /** Aksi Filament untuk memulai pengerjaan pesanan custom di Bagian Produksi. */
    public static function make(): Action
    {
        return Action::make('startWork')
            ->label('Mulai Kerja')
            ->icon('heroicon-o-play')
            ->color('primary')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomOrderReport
                    && $record->canStartWork()
                    && PanelAccess::isBagianProduksi();
            })
            ->requiresConfirmation()
            ->modalHeading('Mulai Pengerjaan Pesanan Custom')
            ->action(function (Action $action): void {
                /** @var CustomOrderReport $record */
                $record = $action->getRecord();

                try {
                    CustomOrderWorkflow::startWork($record);

                    Notification::make()
                        ->title('Pengerjaan dimulai')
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
