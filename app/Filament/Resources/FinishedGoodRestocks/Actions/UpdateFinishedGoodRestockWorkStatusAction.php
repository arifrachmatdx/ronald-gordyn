<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Actions;

use App\Models\FinishedGoodRestock;
use App\Support\FinishedGoodRestockWorkflow;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class UpdateFinishedGoodRestockWorkStatusAction
{
    /** Aksi Filament untuk memperbarui tahap pengerjaan restock barang jadi. */
    public static function make(): Action
    {
        return Action::make('updateWorkStatus')
            ->label('Perbarui Status')
            ->icon('heroicon-o-arrow-path')
            ->color('info')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof FinishedGoodRestock
                    && $record->canUpdateWorkStatus()
                    && PanelAccess::isBagianProduksi();
            })
            ->schema(function (Action $action): array {
                /** @var FinishedGoodRestock $record */
                $record = $action->getRecord();

                return [
                    Select::make('work_status')
                        ->label('Status Pengerjaan')
                        ->options(FinishedGoodRestock::workStatusOptions())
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
                /** @var FinishedGoodRestock $record */
                $record = $action->getRecord();

                try {
                    FinishedGoodRestockWorkflow::updateWorkStatus(
                        $record,
                        $data['work_status'],
                        $data['work_notes'] ?? null,
                    );

                    $message = $data['work_status'] === FinishedGoodRestock::WORK_READY
                        ? 'Hasil restock dikirim ke Pegawai untuk penerimaan stok.'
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
