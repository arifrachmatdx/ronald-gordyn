<?php

namespace App\Filament\Resources\Productions\Actions;

use App\Models\Production;
use App\Support\PanelAccess;
use App\Support\ProductionWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SubmitProductionCompletionReportAction
{
    /** Aksi Filament untuk melaporkan hasil Bagian Produksi ke owner. */
    public static function make(): Action
    {
        return Action::make('submitCompletionReport')
            ->label('Laporkan ke Pemilik')
            ->icon('heroicon-o-paper-airplane')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof Production
                    && $record->canSubmitCompletionReport()
                    && PanelAccess::isBagianProduksi();
            })
            ->requiresConfirmation()
            ->modalHeading('Laporkan Hasil ke Pemilik')
            ->modalDescription('Laporan penerimaan barang jadi akan dikirim ke pemilik. Setelah disetujui, stok bahan dikurangi dan stok barang jadi bertambah.')
            ->action(function (Action $action): void {
                /** @var Production $record */
                $record = $action->getRecord();

                try {
                    ProductionWorkflow::submitCompletionReport($record, Auth::id());

                    Notification::make()
                        ->title('Laporan dikirim ke pemilik')
                        ->body('Menunggu persetujuan penerimaan di menu Laporan Produksi.')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal mengirim laporan')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
