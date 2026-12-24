<?php

namespace App\Filament\Resources\CustomOrderReports\Actions;

use App\Models\CustomOrderReport;
use App\Support\CustomOrderWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class UpdateCustomOrderWorkStatusAction
{
    /** Aksi Filament untuk memperbarui tahap pengerjaan pesanan custom. */
    public static function make(): Action
    {
        return Action::make('updateWorkStatus')
            ->label('Perbarui Status')
            ->icon('heroicon-o-arrow-path')
            ->color('info')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomOrderReport
                    && $record->canUpdateWorkStatus()
                    && PanelAccess::isBagianProduksi();
            })
            ->schema(function (Action $action): array {
                /** @var CustomOrderReport $record */
                $record = $action->getRecord();

                return [
                    Select::make('work_status')
                        ->label('Status Pengerjaan')
                        ->options(CustomOrderReport::workStatusOptions())
                        ->default($record->work_status)
                        ->required()
                        ->native(false),
                    Textarea::make('work_notes')
                        ->label('Catatan Pengerjaan')
                        ->default($record->work_notes)
                        ->rows(3),
                ];
            })
            ->action(function (Action $action, array $data): void {
                /** @var CustomOrderReport $record */
                $record = $action->getRecord();

                try {
                    CustomOrderWorkflow::updateWorkStatus(
                        $record,
                        $data['work_status'],
                        $data['work_notes'] ?? null,
                    );

                    $message = $data['work_status'] === CustomOrderReport::WORK_READY
                        ? 'Pesanan dikirim ke Pegawai untuk diterima dan dihubungi pelanggan.'
                        : null;

                    Notification::make()
                        ->title('Status pengerjaan diperbarui')
                        ->body($message)
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal memperbarui status')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
