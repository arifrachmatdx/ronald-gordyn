<?php

namespace App\Filament\Resources\StockProcurements\Tables;

use App\Filament\Resources\StockProcurements\Actions\MarkOrderReceivedAction;
use App\Filament\Resources\StockProcurements\Actions\SubmitProcurementReportAction;
use App\Models\StockProcurement;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use App\Support\MaterialCategoryFields;
use App\Support\PanelAccess;
use App\Support\ProcurementRecommendation;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockProcurementsTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->columns([
                TextColumn::make('materialStock.material.name')
                    ->label('Bahan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(function (StockProcurement $record): ?string {
                        $material = $record->materialStock?->material;
                        if (! $material) {
                            return null;
                        }

                        $code = $material->code;
                        $dimensions = MaterialCategoryFields::formatFabricDimensions($material);

                        return $dimensions ? "{$code} · {$dimensions}" : $code;
                    }),
                TextColumn::make('stock_condition')
                    ->label('Kondisi')
                    ->badge()
                    ->formatStateUsing(fn (StockProcurement $record): string => $record->stock_condition_label)
                    ->color(fn (StockProcurement $record): string => $record->stock_condition === StockProcurement::CONDITION_OUT_OF_STOCK
                        ? 'danger'
                        : 'warning'),
                TextColumn::make('stock_snapshot')
                    ->label('Stok Saat Ini')
                    ->formatStateUsing(fn (StockProcurement $record): string => "{$record->stock_snapshot} / {$record->minimum_stock_snapshot}")
                    ->badge()
                    ->color('danger'),
                TextColumn::make('quantity_needed')
                    ->label('Jumlah Pengadaan')
                    ->formatStateUsing(fn (?StockProcurement $record): int => $record && $record->status === StockProcurement::STATUS_PENDING
                        ? ProcurementRecommendation::forStockProcurement($record)
                        : (int) ($record?->quantity_needed ?? 0))
                    ->numeric(decimalPlaces: 0)
                    ->suffix(fn (?StockProcurement $record): string => ' ' . ($record?->materialStock?->material?->unit?->code ?? 'unit'))
                    ->description(function (?StockProcurement $record): ?string {
                        if (! $record) {
                            return null;
                        }

                        if ($record->pendingReport) {
                            return "Diajukan: {$record->pendingReport->quantity}";
                        }

                        if ($record->status === StockProcurement::STATUS_PENDING) {
                            return 'Rekomendasi sistem (3× minimum)';
                        }

                        return null;
                    })
                    ->sortable(),
                TextColumn::make('pendingReport.code')
                    ->label('Laporan Aktif')
                    ->badge()
                    ->color('warning')
                    ->visible(fn (): bool => ResourceTables::hasRelation(StockProcurement::class, 'pendingReport')),
                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable()
                    ->visible(fn (): bool => ResourceTables::hasFilled(StockProcurement::class, 'supplier_id')
                        || PanelAccess::isOwnerOrSuperAdmin()),
                TextColumn::make('total_purchase_price')
                    ->label('Total Beli')
                    ->money('IDR', locale: 'id')
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()
                        && ResourceTables::hasFilled(StockProcurement::class, 'purchase_price')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (StockProcurement $record): string => $record->status_label)
                    ->description(fn (StockProcurement $record): ?string => filled($record->rejection_reason)
                        ? "Ditolak: {$record->rejection_reason}"
                        : null)
                    ->color(fn (StockProcurement $record): string => match ($record->status) {
                        StockProcurement::STATUS_PENDING => 'warning',
                        StockProcurement::STATUS_APPROVED => 'success',
                        StockProcurement::STATUS_PROCESSING => 'info',
                        StockProcurement::STATUS_RECEIVED => 'success',
                        StockProcurement::STATUS_CANCELLED => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        StockProcurement::STATUS_PENDING => 'Menunggu',
                        StockProcurement::STATUS_APPROVED => 'Disetujui',
                        StockProcurement::STATUS_PROCESSING => 'Sedang Dipesan',
                    ]),
            ])
            ->recordActions([
                SubmitProcurementReportAction::make(),
                MarkOrderReceivedAction::make(),
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Tidak ada pengadaan aktif')
            ->emptyStateDescription('Pengajuan muncul jika stok bahan menipis, atau setelah ada yang diajukan dari menu ini.');
    }
}
