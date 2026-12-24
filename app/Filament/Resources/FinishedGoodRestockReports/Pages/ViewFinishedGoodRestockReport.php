<?php

namespace App\Filament\Resources\FinishedGoodRestockReports\Pages;

use App\Filament\Resources\FinishedGoodRestockReports\FinishedGoodRestockReportResource;
use App\Support\FinishedGoodRestockFlow;
use App\Support\ReportApprovalAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ViewFinishedGoodRestockReport extends ViewRecord
{
    protected static string $resource = FinishedGoodRestockReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label(fn (): string => $this->getRecord()->isCompletion()
                    ? 'Terima Barang'
                    : 'Setujui')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => ReportApprovalAccess::canProcess(Auth::user(), $this->getRecord()))
                ->requiresConfirmation()
                ->modalHeading(fn (): string => $this->getRecord()->isCompletion()
                    ? 'Terima Barang Jadi dari Produksi'
                    : 'Setujui Laporan Restock')
                ->modalDescription(fn (): string => $this->getRecord()->isCompletion()
                    ? 'Setelah diterima, stok bahan akan dikurangi sesuai komposisi produksi dan stok barang jadi bertambah.'
                    : 'Setelah disetujui, restock masuk antrian Bagian Produksi. Stok bahan harus sudah mencukupi.')
                ->action(function (): void {
                    $record = $this->getRecord();

                    try {
                        FinishedGoodRestockFlow::approveReport($record, Auth::id());
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title('Gagal memproses laporan')
                            ->body(collect($exception->errors())->flatten()->first())
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title($record->isCompletion() ? 'Barang diterima' : 'Laporan disetujui')
                        ->body($record->isCompletion()
                            ? "Stok bertambah {$record->quantity} unit."
                            : 'Restock masuk antrian Bagian Produksi.')
                        ->success()
                        ->send();
                }),
            Action::make('reject')
                ->label('Tolak')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => ReportApprovalAccess::canProcess(Auth::user(), $this->getRecord()))
                ->schema([
                    Textarea::make('rejection_reason')
                        ->label('Alasan Penolakan')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $record = $this->getRecord();
                    FinishedGoodRestockFlow::rejectReport($record, Auth::id(), $data['rejection_reason']);

                    Notification::make()
                        ->title('Laporan ditolak')
                        ->body($record->isCompletion()
                            ? 'Bagian produksi dapat memperbaiki dan melaporkan ulang.'
                            : 'Pegawai dapat mengajukan ulang.')
                        ->warning()
                        ->send();
                }),
        ];
    }
}
