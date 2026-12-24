<?php

namespace App\Filament\Resources\CustomOrderReports\Actions;

use App\Models\CustomOrderReport;
use App\Support\CustomOrderWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ConfirmCustomOrderReportAction
{
    /** Aksi Filament untuk mengonfirmasi laporan pesanan custom oleh Bagian Produksi. */
    public static function make(): Action
    {
        return Action::make('confirm')
            ->label('Konfirmasi')
            ->icon('heroicon-o-check')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomOrderReport
                    && $record->canConfirm()
                    && PanelAccess::isBagianProduksi();
            })
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi Pesanan Custom')
            ->modalDescription('Pesanan akan masuk antrian pengerjaan bagian produksi.')
            ->action(function (Action $action): void {
                /** @var CustomOrderReport $record */
                $record = $action->getRecord();

                try {
                    CustomOrderWorkflow::confirm($record, Auth::id());

                    Notification::make()
                        ->title('Pesanan custom dikonfirmasi')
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
