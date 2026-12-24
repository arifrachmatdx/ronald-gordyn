<?php

namespace App\Filament\Resources\Productions\Actions;

use App\Models\Production;
use App\Support\PanelAccess;
use App\Support\ProductionWorkflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class UpdateProductionWorkStatusAction
{
    /** Aksi Filament untuk memperbarui tahap pengerjaan produksi barang jadi. */
    public static function make(): Action
    {
        return Action::make('updateWorkStatus')
            ->label('Perbarui Status')
            ->icon('heroicon-o-arrow-path')
            ->color('info')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof Production
                    && $record->canUpdateWorkStatus()
                    && PanelAccess::isBagianProduksi();
            })
            ->schema(function (Action $action): array {
                /** @var Production $record */
                $record = $action->getRecord();

                return [
                    Select::make('work_status')
                        ->label('Status Pengerjaan')
                        ->options(Production::workStatusOptions())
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
                /** @var Production $record */
                $record = $action->getRecord();

                try {
                    ProductionWorkflow::updateWorkStatus(
                        $record,
                        $data['work_status'],
                        $data['work_notes'] ?? null,
                    );

                    $message = $data['work_status'] === Production::WORK_READY
                        ? 'Hasil produksi dikirim ke Pegawai untuk penerimaan stok.'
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
