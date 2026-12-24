<?php

namespace App\Filament\Resources\ProcurementReports\Tables;

use App\Filament\Resources\ProcurementReports\Actions\SendProcurementWhatsAppAction;
use App\Models\ProcurementReport;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use App\Support\MaterialCategoryFields;
use App\Support\ReportApprovalAccess;
use App\Support\StockProcurementFlow;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ProcurementReportsTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->columns([
                TextColumn::make('code')
                    ->label('No. Laporan')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('stockProcurement.materialStock.material.name')
                    ->label('Bahan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(function (ProcurementReport $record): ?string {
                        $material = $record->stockProcurement?->materialStock?->material;
                        if (! $material) {
                            return null;
                        }

                        $code = $material->code;
                        $dimensions = MaterialCategoryFields::formatFabricDimensions($material);

                        return $dimensions ? "{$code} · {$dimensions}" : $code;
                    }),
                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(fn (ProcurementReport $record): string => ' ' . ($record->stockProcurement?->materialStock?->material?->unit?->code ?? ''))
                    ->sortable(),
                TextColumn::make('total_purchase_price')
                    ->label('Total Beli')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('submittedBy.name')
                    ->label('Diajukan Oleh')
                    ->visible(fn (): bool => ResourceTables::hasRelation(ProcurementReport::class, 'submittedBy')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProcurementReport $record): string => $record->status_label)
                    ->color(fn (ProcurementReport $record): string => match (true) {
                        $record->isPending() => 'warning',
                        $record->isAwaitingWhatsApp() => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ProcurementReport $record): bool => $record->isPending()
                        && ReportApprovalAccess::canApprove(Auth::user()))
                    ->requiresConfirmation()
                    ->modalHeading('Setujui Laporan Pengadaan')
                    ->modalDescription('Setelah disetujui, pesan supplier via WhatsApp untuk memulai pemesanan.')
                    ->action(function (ProcurementReport $record): void {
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
                    ->visible(fn (ProcurementReport $record): bool => $record->isPending()
                        && ReportApprovalAccess::canApprove(Auth::user()))
                    ->schema([
                        Textarea::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (ProcurementReport $record, array $data): void {
                        StockProcurementFlow::rejectReport($record, Auth::id(), $data['rejection_reason']);

                        Notification::make()
                            ->title('Laporan ditolak')
                            ->body("Pengajuan {$record->code} ditolak. Bagian produksi dapat mengajukan ulang.")
                            ->warning()
                            ->send();
                    }),
                SendProcurementWhatsAppAction::make(),
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Tidak ada yang perlu disetujui')
            ->emptyStateDescription('Laporan muncul di sini setelah pegawai mengajukan pembelian bahan.');
    }
}
