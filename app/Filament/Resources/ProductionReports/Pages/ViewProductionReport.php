<?php

namespace App\Filament\Resources\ProductionReports\Pages;

use App\Filament\Resources\ProductionReports\ProductionReportResource;
use App\Support\ProductionFlow;
use App\Support\ReportApprovalAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ViewProductionReport extends ViewRecord
{
    protected static string $resource = ProductionReportResource::class;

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
                    ? 'Terima Hasil Produksi'
                    : 'Setujui Pengajuan Produksi')
                ->modalDescription(fn (): string => $this->getRecord()->isCompletion()
                    ? 'Setelah diterima, stok bahan dikurangi dan stok barang jadi bertambah.'
                    : 'Setelah disetujui, produksi masuk antrian pengerjaan bagian produksi.')
                ->action(function (): void {
                    $record = $this->getRecord();

                    try {
                        ProductionFlow::approveReport($record, Auth::id());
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
                            ? "Stok bertambah {$record->production?->quantity} unit."
                            : 'Produksi masuk antrian Bagian Produksi.')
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
                    ProductionFlow::rejectReport($record, Auth::id(), $data['rejection_reason']);

                    Notification::make()
                        ->title('Laporan ditolak')
                        ->body($record->isCompletion()
                            ? 'Bagian produksi dapat memperbaiki dan melaporkan ulang.'
                            : 'Pengajuan dapat diajukan ulang.')
                        ->warning()
                        ->send();
                }),
        ];
    }
}
