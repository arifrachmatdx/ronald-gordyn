<?php

namespace App\Filament\Resources\ProductionReports\Tables;

use App\Models\ProductionReport;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use App\Support\PanelAccess;
use App\Support\ProductionFlow;
use App\Support\ReportApprovalAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ProductionReportsTable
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
                    ->formatStateUsing(fn (ProductionReport $record): string => $record->type_label)
                    ->color(fn (ProductionReport $record): string => $record->isCompletion() ? 'info' : 'gray')
                    ->visible(fn (): bool => ResourceTables::existsWhere(
                        ProductionReport::class,
                        fn ($query) => $query->where('type', ProductionReport::TYPE_COMPLETION),
                        'production_report:completion_type',
                    )),
                TextColumn::make('production.product_name')
                    ->label('Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (ProductionReport $record): ?string => $record->production?->code),
                TextColumn::make('production.quantity')
                    ->label('Jumlah')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->sortable(),
                TextColumn::make('production.total_selling_price')
                    ->label('Total Harga')
                    ->money('IDR', locale: 'id')
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
                TextColumn::make('submittedBy.name')
                    ->label('Diajukan Oleh')
                    ->visible(fn (): bool => ResourceTables::hasRelation(ProductionReport::class, 'submittedBy')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProductionReport $record): string => $record->status_label)
                    ->color(fn (ProductionReport $record): string => match (true) {
                        $record->isPending() => 'warning',
                        $record->isAwaitingWarehouse() => 'success',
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
                    ->label(fn (ProductionReport $record): string => $record->isCompletion()
                        ? 'Terima Barang'
                        : 'Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ProductionReport $record): bool => ReportApprovalAccess::canProcess(Auth::user(), $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (ProductionReport $record): string => $record->isCompletion()
                        ? 'Terima Hasil Produksi'
                        : 'Setujui Pengajuan Produksi')
                    ->modalDescription(fn (ProductionReport $record): string => $record->isCompletion()
                        ? 'Setelah diterima, stok bahan dikurangi dan stok barang jadi bertambah.'
                        : 'Setelah disetujui, produksi masuk antrian pengerjaan bagian produksi.')
                    ->action(function (ProductionReport $record): void {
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

                        $isCompletion = $record->isCompletion();

                        Notification::make()
                            ->title($isCompletion ? 'Barang diterima' : 'Laporan disetujui')
                            ->body($isCompletion
                                ? "Stok {$record->production?->product_name} bertambah {$record->production?->quantity} unit."
                                : "Produksi {$record->production?->product_name} masuk antrian Bagian Produksi.")
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (ProductionReport $record): bool => ReportApprovalAccess::canProcess(Auth::user(), $record))
                    ->schema([
                        Textarea::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (ProductionReport $record, array $data): void {
                        ProductionFlow::rejectReport($record, Auth::id(), $data['rejection_reason']);

                        Notification::make()
                            ->title('Laporan ditolak')
                            ->body($record->isCompletion()
                                ? 'Bagian produksi dapat memperbaiki dan melaporkan ulang.'
                                : "Pengajuan {$record->code} ditolak.")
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
                ? 'Hasil produksi yang sudah selesai akan muncul di sini untuk diterima.'
                : 'Pengajuan produksi dan hasil Bagian Produksi akan muncul di sini.');
    }
}
