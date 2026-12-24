<?php

namespace App\Filament\Resources\ProcurementReports\Tables;

use App\Support\Filament\ResourceTables;
use App\Models\ProcurementReport;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\MaterialCategoryFields;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProcurementReportHistoryTable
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
                    ->description(function (ProcurementReport $record): string {
                        $material = $record->stockProcurement?->materialStock?->material;
                        $code = $material?->code ?? '-';
                        $dimensions = MaterialCategoryFields::formatFabricDimensions($material);

                        return $dimensions ? "{$code} · {$dimensions}" : $code;
                    }),
                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->label('Jumlah Order')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(fn (ProcurementReport $record): string => ' ' . ($record->stockProcurement?->materialStock?->material?->unit?->code ?? ''))
                    ->sortable(),
                TextColumn::make('total_purchase_price')
                    ->label('Total Beli')
                    ->money('IDR', locale: 'id')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProcurementReport $record): string => $record->status_label)
                    ->description(fn (ProcurementReport $record): ?string => filled($record->rejection_reason)
                        ? "Alasan: {$record->rejection_reason}"
                        : null)
                    ->color(fn (ProcurementReport $record): string => match ($record->status) {
                        ProcurementReport::STATUS_APPROVED => 'success',
                        ProcurementReport::STATUS_REJECTED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('reviewedBy.name')
                    ->label('Direview Oleh')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('reviewed_at')
                    ->label('Tanggal Review')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->defaultSort('reviewed_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        ProcurementReport::STATUS_APPROVED => 'Disetujui',
                        ProcurementReport::STATUS_REJECTED => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Belum ada riwayat laporan')
            ->emptyStateDescription('Laporan masuk riwayat setelah ditolak atau sudah dikirim via WhatsApp.');
    }
}
