<?php

namespace App\Filament\Resources\ProcurementReports\Pages;

use App\Filament\Resources\ProcurementReports\Actions\SendProcurementWhatsAppAction;
use App\Filament\Resources\ProcurementReports\ProcurementReportResource;
use App\Models\ProcurementReport;
use App\Support\ReportApprovalAccess;
use App\Support\StockProcurementFlow;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class ViewProcurementReport extends ViewRecord
{
    protected static string $resource = ProcurementReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label('Setujui')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $this->getRecord()->isPending()
                    && ReportApprovalAccess::canApprove(Auth::user()))
                ->requiresConfirmation()
                ->modalHeading('Setujui Laporan Pengadaan')
                ->modalDescription('Setelah disetujui, pesan supplier via WhatsApp untuk memulai pemesanan.')
                ->action(function (): void {
                    /** @var ProcurementReport $record */
                    $record = $this->getRecord();

                    StockProcurementFlow::approveReport($record, Auth::id());

                    Notification::make()
                        ->title('Laporan disetujui')
                        ->body("Pengadaan {$record->code} siap dipesan ke supplier via WhatsApp.")
                        ->success()
                        ->send();
                }),
            Action::make('reject')
                ->label('Tolak')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => $this->getRecord()->isPending()
                    && ReportApprovalAccess::canApprove(Auth::user()))
                ->schema([
                    Textarea::make('rejection_reason')
                        ->label('Alasan Penolakan')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    /** @var ProcurementReport $record */
                    $record = $this->getRecord();

                    StockProcurementFlow::rejectReport($record, Auth::id(), $data['rejection_reason']);

                    Notification::make()
                        ->title('Laporan ditolak')
                        ->warning()
                        ->send();
                }),
            SendProcurementWhatsAppAction::make(),
        ];
    }
}
