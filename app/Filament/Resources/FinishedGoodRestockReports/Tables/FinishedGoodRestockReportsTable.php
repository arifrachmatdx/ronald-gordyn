<?php

namespace App\Filament\Resources\FinishedGoodRestockReports\Tables;

use App\Models\FinishedGoodRestockReport;
use App\Support\FinishedGoodRestockFlow;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use App\Support\PanelAccess;
use App\Support\ReportApprovalAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class FinishedGoodRestockReportsTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->poll('5s')
            ->columns([
                TextColumn::make('code')
                    ->label('No. Laporan')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (FinishedGoodRestockReport $record): string => $record->type_label)
                    ->color(fn (FinishedGoodRestockReport $record): string => $record->isCompletion() ? 'info' : 'gray')
                    ->visible(fn (): bool => ResourceTables::existsWhere(
                        FinishedGoodRestockReport::class,
                        fn ($query) => $query->where('type', FinishedGoodRestockReport::TYPE_COMPLETION),
                        'fg_restock_report:completion_type',
                    )),
                TextColumn::make('finishedGoodRestock.finishedGoodStock.product_name')
                    ->label('Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->sortable(),
                TextColumn::make('total_selling_price')
                    ->label('Total Harga')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
                TextColumn::make('submittedBy.name')
                    ->label('Diajukan Oleh')
                    ->visible(fn (): bool => ResourceTables::hasRelation(FinishedGoodRestockReport::class, 'submittedBy')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (FinishedGoodRestockReport $record): string => $record->status_label)
                    ->color(fn (FinishedGoodRestockReport $record): string => match (true) {
                        $record->isPending() => 'warning',
                        $record->isAwaitingProduction() => 'success',
                        $record->isCompletion() && $record->isApproved() => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('approve')
                    ->label(fn (FinishedGoodRestockReport $record): string => $record->isCompletion()
                        ? 'Terima Barang'
                        : 'Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (FinishedGoodRestockReport $record): bool => ReportApprovalAccess::canProcess(Auth::user(), $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (FinishedGoodRestockReport $record): string => $record->isCompletion()
                        ? 'Terima Barang Jadi dari Produksi'
                        : 'Setujui Laporan Restock')
                    ->modalDescription(fn (FinishedGoodRestockReport $record): string => $record->isCompletion()
                        ? 'Setelah diterima, stok bahan akan dikurangi sesuai komposisi produksi dan stok barang jadi bertambah.'
                        : 'Setelah disetujui, restock masuk antrian Bagian Produksi. Stok bahan harus sudah mencukupi.')
                    ->action(function (FinishedGoodRestockReport $record): void {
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

                        $body = $record->isCompletion()
                            ? "Stok {$record->finishedGoodRestock?->finishedGoodStock?->product_name} bertambah {$record->quantity} unit."
                            : "Restock {$record->code} masuk antrian Bagian Produksi.";

                        Notification::make()
                            ->title($record->isCompletion() ? 'Barang diterima' : 'Laporan disetujui')
                            ->body($body)
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (FinishedGoodRestockReport $record): bool => ReportApprovalAccess::canProcess(Auth::user(), $record))
                    ->schema([
                        Textarea::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (FinishedGoodRestockReport $record, array $data): void {
                        FinishedGoodRestockFlow::rejectReport($record, Auth::id(), $data['rejection_reason']);

                        Notification::make()
                            ->title('Laporan ditolak')
                            ->body($record->isCompletion()
                                ? 'Bagian produksi dapat memperbaiki dan melaporkan ulang.'
                                : "Pengajuan {$record->code} ditolak. Pegawai dapat mengajukan ulang.")
                            ->warning()
                            ->send();
                    }),
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading(fn (): string => PanelAccess::isPegawai()
                ? 'Tidak ada barang yang perlu diterima'
                : 'Tidak ada yang perlu disetujui')
            ->emptyStateDescription(fn (): string => PanelAccess::isPegawai()
                ? 'Hasil restock yang sudah selesai akan muncul di sini untuk diterima.'
                : 'Laporan muncul setelah pegawai mengajukan restock di menu Restock.');
    }
}
