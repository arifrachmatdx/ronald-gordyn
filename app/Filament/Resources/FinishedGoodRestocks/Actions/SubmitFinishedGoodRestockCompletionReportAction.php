<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Actions;

use App\Models\FinishedGoodRestock;
use App\Support\FinishedGoodRestockWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SubmitFinishedGoodRestockCompletionReportAction
{
    /** Aksi Filament untuk melaporkan hasil restock Bagian Produksi ke owner. */
    public static function make(): Action
    {
        return Action::make('submitCompletionReport')
            ->label('Laporkan ke Pemilik')
            ->icon('heroicon-o-paper-airplane')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof FinishedGoodRestock
                    && $record->canSubmitCompletionReport()
                    && PanelAccess::isBagianProduksi();
            })
            ->requiresConfirmation()
            ->modalHeading('Laporkan Hasil ke Pemilik')
            ->modalDescription('Laporan penerimaan barang jadi akan dikirim ke pemilik. Setelah disetujui, stok barang jadi akan bertambah.')
            ->action(function (Action $action): void {
                /** @var FinishedGoodRestock $record */
                $record = $action->getRecord();

                try {
                    FinishedGoodRestockWorkflow::submitCompletionReport($record, Auth::id());

                    Notification::make()
                        ->title('Laporan dikirim ke pemilik')
                        ->body('Menunggu persetujuan penerimaan stok di menu Laporan Restock Barang Jadi.')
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
