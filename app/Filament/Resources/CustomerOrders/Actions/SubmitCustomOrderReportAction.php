<?php

namespace App\Filament\Resources\CustomerOrders\Actions;

use App\Models\CustomerOrder;
use App\Support\CustomOrderWorkflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SubmitCustomOrderReportAction
{
    /** Aksi Filament untuk melaporkan pesanan custom ke bagian produksi. */
    public static function make(): Action
    {
        return Action::make('submitCustomReport')
            ->label('Laporkan ke Produksi')
            ->icon('heroicon-o-paper-airplane')
            ->color('warning')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomerOrder
                    && $record->canSubmitCustomReport()
                    && Auth::user()?->can('Create:CustomOrderReport');
            })
            ->modalHeading('Laporkan Pesanan Custom')
            ->modalDescription('Pesanan akan dikirim ke bagian produksi untuk dikonfirmasi dan dikerjakan.')
            ->modalSubmitActionLabel('Kirim Laporan')
            ->schema([
                Textarea::make('notes')
                    ->label('Catatan untuk Bagian Produksi')
                    ->rows(3),
            ])
            ->action(function (Action $action, array $data): void {
                /** @var CustomerOrder $record */
                $record = $action->getRecord();

                try {
                    $report = CustomOrderWorkflow::submitReport(
                        $record,
                        Auth::id(),
                        $data['notes'] ?? null,
                    );

                    Notification::make()
                        ->title('Pesanan custom dilaporkan')
                        ->body("Laporan {$report->code} menunggu konfirmasi bagian produksi.")
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal melaporkan pesanan')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
