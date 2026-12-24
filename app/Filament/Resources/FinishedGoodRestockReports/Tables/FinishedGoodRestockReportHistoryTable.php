<?php

namespace App\Filament\Resources\FinishedGoodRestockReports\Tables;

use App\Support\Filament\ResourceTables;
use App\Models\FinishedGoodRestockReport;
use App\Support\Filament\ResourceDeleteActions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FinishedGoodRestockReportHistoryTable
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
                TextColumn::make('finishedGoodRestock.finishedGoodStock.product_name')
                    ->label('Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('quantity')
                    ->label('Jumlah Produksi')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (FinishedGoodRestockReport $record): string => $record->status_label)
                    ->color(fn (FinishedGoodRestockReport $record): string => match ($record->status) {
                        FinishedGoodRestockReport::STATUS_APPROVED => 'success',
                        FinishedGoodRestockReport::STATUS_REJECTED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('reviewed_at')
                    ->label('Ditinjau')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->defaultSort('reviewed_at', 'desc')
            ->recordActions([
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Belum ada riwayat laporan')
            ->emptyStateDescription('Riwayat muncul setelah laporan disetujui, ditolak, atau produksi dimulai.');
    }
}
