<?php

namespace App\Filament\Resources\CustomOrderReports\Actions;

use App\Models\CustomOrderReport;
use App\Support\CustomOrderWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class CompleteCustomOrderReportAction
{
    /** Aksi Filament untuk Pegawai menerima pesanan custom yang sudah selesai dikerjakan. */
    public static function make(): Action
    {
        return Action::make('complete')
            ->label('Terima Pesanan')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomOrderReport
                    && $record->canComplete()
                    && PanelAccess::isPegawai();
            })
            ->requiresConfirmation()
            ->modalHeading('Terima Pesanan Custom')
            ->modalDescription('Pesanan akan ditandai selesai. Setelah diterima, Anda dapat menghubungi pelanggan via WhatsApp dan mencetak bon.')
            ->action(function (Action $action): void {
                /** @var CustomOrderReport $record */
                $record = $action->getRecord();

                try {
                    CustomOrderWorkflow::complete($record);

                    Notification::make()
                        ->title('Pesanan custom diterima')
                        ->body('Pesanan selesai. Hubungi pelanggan via WhatsApp jika perlu.')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal menerima pesanan')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
