<?php

namespace App\Filament\Resources\CustomOrderReports\Actions;

use App\Models\CustomOrderReport;
use App\Support\CustomOrderWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RejectCustomOrderReportAction
{
    /** Aksi Filament untuk menolak laporan pesanan custom dari Bagian Produksi. */
    public static function make(): Action
    {
        return Action::make('reject')
            ->label('Tolak')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomOrderReport
                    && $record->canConfirm()
                    && PanelAccess::isBagianProduksi();
            })
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->required()
                    ->rows(3),
            ])
            ->action(function (Action $action, array $data): void {
                /** @var CustomOrderReport $record */
                $record = $action->getRecord();

                try {
                    CustomOrderWorkflow::reject($record, Auth::id(), $data['rejection_reason']);

                    Notification::make()
                        ->title('Laporan ditolak')
                        ->warning()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal menolak laporan')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
