<?php

namespace App\Filament\Resources\Productions\Actions;

use App\Models\Production;
use App\Support\ActivityLogger;
use App\Support\ProductionFlow;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class SubmitProductionReportAction
{
    /** Aksi Filament untuk mengajukan laporan produksi barang jadi ke owner. */
    public static function make(): Action
    {
        return Action::make('submitReport')
            ->label('Ajukan Laporan')
            ->icon('heroicon-o-document-plus')
            ->modalHeading('Ajukan Laporan Produksi')
            ->modalDescription('Laporan akan dikirim ke menu Laporan Produksi untuk disetujui terlebih dahulu.')
            ->modalSubmitActionLabel('Kirim Laporan')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof Production && $record->canSubmitReport();
            })
            ->schema([
                Textarea::make('notes')
                    ->label('Catatan Laporan')
                    ->rows(3),
            ])
            ->action(function (Action $action, array $data): void {
                /** @var Production $record */
                $record = $action->getRecord();

                $report = ProductionFlow::submitReport($record, $data['notes'] ?? null);

                $record->update([
                    'submitted_by' => Auth::id(),
                    'rejection_reason' => null,
                ]);

                ActivityLogger::logProduction(
                    ActivityLogger::PRODUCTION_CREATED,
                    $record,
                    "Laporan produksi {$report->code} diajukan untuk {$record->product_name}.",
                    ['report_code' => $report->code],
                );

                Notification::make()
                    ->title('Laporan produksi diajukan')
                    ->body("Laporan {$report->code} menunggu persetujuan di menu Laporan Produksi.")
                    ->success()
                    ->send();
            });
    }
}
