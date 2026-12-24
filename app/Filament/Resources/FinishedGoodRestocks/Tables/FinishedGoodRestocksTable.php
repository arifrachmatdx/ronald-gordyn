<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Tables;

use App\Filament\Resources\FinishedGoodRestocks\Actions\ConfirmFinishedGoodRestockWarehouseAction;
use App\Filament\Resources\FinishedGoodRestocks\Actions\StartFinishedGoodRestockWorkAction;
use App\Filament\Resources\FinishedGoodRestocks\Actions\SubmitFinishedGoodRestockCompletionReportAction;
use App\Filament\Resources\FinishedGoodRestocks\Actions\SubmitFinishedGoodRestockReportAction;
use App\Filament\Resources\FinishedGoodRestocks\Actions\UpdateFinishedGoodRestockWorkStatusAction;
use App\Models\FinishedGoodRestock;
use App\Support\FinishedGoodRestockRecommendation;
use App\Support\Filament\ProductionKitchen;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use App\Support\PanelAccess;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FinishedGoodRestocksTable
{
    public static function configure(Table $table): Table
    {
        $table = ResourceTables::modern($table)->poll('5s');

        if (ProductionKitchen::shouldUseKitchenLayout()) {
            return ProductionKitchen::applyKitchenLayout(
                $table,
                'filament.tables.kitchen-recipe-card',
                ['code', 'finishedGoodStock.product_name'],
            )
                ->defaultSort('created_at', 'desc')
                ->recordActions([
                    ConfirmFinishedGoodRestockWarehouseAction::make(),
                    StartFinishedGoodRestockWorkAction::make(),
                    UpdateFinishedGoodRestockWorkStatusAction::make(),
                    SubmitFinishedGoodRestockCompletionReportAction::make(),
                ])
                ->emptyStateHeading('Dapur kosong — belum ada restock')
                ->emptyStateDescription('Resep restock muncul setelah pengajuan disetujui pemilik.');
        }

        return $table
            ->columns([
                TextColumn::make('finishedGoodStock.product_name')
                    ->label('Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (FinishedGoodRestock $record): string => $record->code),
                TextColumn::make('stock_condition')
                    ->label('Kondisi')
                    ->badge()
                    ->formatStateUsing(fn (FinishedGoodRestock $record): string => $record->stock_condition_label)
                    ->color(fn (FinishedGoodRestock $record): string => $record->stock_condition === FinishedGoodRestock::CONDITION_OUT_OF_STOCK
                        ? 'danger'
                        : 'warning'),
                TextColumn::make('stock_snapshot')
                    ->label('Stok Saat Ini')
                    ->formatStateUsing(fn (FinishedGoodRestock $record): string => "{$record->stock_snapshot} / {$record->minimum_stock_snapshot}")
                    ->badge()
                    ->color('danger'),
                TextColumn::make('quantity_needed')
                    ->label('Jumlah Produksi')
                    ->formatStateUsing(fn (?FinishedGoodRestock $record): int => $record && $record->status === FinishedGoodRestock::STATUS_PENDING
                        ? FinishedGoodRestockRecommendation::forRestock($record)
                        : (int) ($record?->quantity_needed ?? 0))
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->description(function (?FinishedGoodRestock $record): ?string {
                        if (! $record) {
                            return null;
                        }

                        if ($record->pendingReport) {
                            return "Diajukan: {$record->pendingReport->quantity} unit";
                        }

                        if ($record->status === FinishedGoodRestock::STATUS_PENDING) {
                            return 'Rekomendasi sistem (3× minimum)';
                        }

                        return null;
                    })
                    ->sortable(),
                TextColumn::make('pendingReport.code')
                    ->label('Laporan Aktif')
                    ->badge()
                    ->color('warning')
                    ->visible(fn (): bool => ! PanelAccess::isBagianProduksi()
                        && ResourceTables::hasRelation(FinishedGoodRestock::class, 'pendingReport')),
                TextColumn::make('unit_selling_price')
                    ->label('Harga/Unit')
                    ->money('IDR', locale: 'id')
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()
                        && ResourceTables::hasFilled(FinishedGoodRestock::class, 'unit_selling_price')),
                TextColumn::make('production.code')
                    ->label('Produksi')
                    ->badge()
                    ->color('info')
                    ->visible(fn (): bool => ResourceTables::hasFilled(FinishedGoodRestock::class, 'production_id')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (FinishedGoodRestock $record): string => $record->status_label)
                    ->description(fn (FinishedGoodRestock $record): ?string => filled($record->rejection_reason)
                        ? "Ditolak: {$record->rejection_reason}"
                        : (filled($record->work_status) && ! PanelAccess::isPegawai()
                            ? 'Pengerjaan: ' . $record->work_status_label
                            : null))
                    ->color(fn (FinishedGoodRestock $record): string => match ($record->status) {
                        FinishedGoodRestock::STATUS_PENDING => $record->canSubmitReport() ? 'danger' : 'warning',
                        FinishedGoodRestock::STATUS_APPROVED => 'success',
                        FinishedGoodRestock::STATUS_IN_PROGRESS => 'info',
                        FinishedGoodRestock::STATUS_PROCESSING => 'info',
                        FinishedGoodRestock::STATUS_COMPLETED => 'success',
                        FinishedGoodRestock::STATUS_CANCELLED => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('work_status')
                    ->label('Pengerjaan Produksi')
                    ->badge()
                    ->formatStateUsing(fn (FinishedGoodRestock $record): string => $record->work_status_label)
                    ->color(fn (FinishedGoodRestock $record): string => match ($record->work_status) {
                        null => $record->status === FinishedGoodRestock::STATUS_APPROVED ? 'warning' : 'gray',
                        FinishedGoodRestock::WORK_QUEUED => 'warning',
                        FinishedGoodRestock::WORK_CUTTING,
                        FinishedGoodRestock::WORK_SEWING,
                        FinishedGoodRestock::WORK_FINISHING => 'info',
                        FinishedGoodRestock::WORK_READY => 'success',
                        default => 'gray',
                    })
                    ->visible(fn (): bool => ! PanelAccess::isPegawai()
                        && ResourceTables::existsWhere(
                            FinishedGoodRestock::class,
                            fn ($query) => $query->whereNotNull('work_status'),
                            'finished_good_restock:work_status',
                        )),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        FinishedGoodRestock::STATUS_PENDING => 'Perlu Laporan / Menunggu Persetujuan',
                        FinishedGoodRestock::STATUS_APPROVED => 'Menunggu Produksi',
                        FinishedGoodRestock::STATUS_IN_PROGRESS => 'Sedang Dikerjakan Produksi',
                        FinishedGoodRestock::STATUS_PROCESSING => 'Sedang Diproduksi',
                    ]),
            ])
            ->recordActions([
                SubmitFinishedGoodRestockReportAction::make(),
                ConfirmFinishedGoodRestockWarehouseAction::make(),
                StartFinishedGoodRestockWorkAction::make(),
                UpdateFinishedGoodRestockWorkStatusAction::make(),
                SubmitFinishedGoodRestockCompletionReportAction::make(),
                ResourceDeleteActions::row()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
            ])
            ->emptyStateHeading('Tidak ada restock aktif')
            ->emptyStateDescription('Ajukan restock jika stok barang jadi menipis. Setelah selesai, data masuk ke tab Riwayat.');
    }
}
