<?php

namespace App\Filament\Resources\ProductionReports\Tables;

use App\Support\Filament\ResourceTables;
use App\Models\ProductionReport;
use App\Support\Filament\ResourceDeleteActions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductionReportHistoryTable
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
                TextColumn::make('production.product_name')
                    ->label('Gorden Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('production.quantity')
                    ->label('Jumlah')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit'),
                TextColumn::make('submittedBy.name')
                    ->label('Diajukan Oleh')
                    ->placeholder('-'),
                TextColumn::make('reviewedBy.name')
                    ->label('Direview Oleh')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProductionReport $record): string => $record->status_label)
                    ->color(fn (ProductionReport $record): string => $record->isApproved() ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('reviewed_at')
                    ->label('Tanggal Review')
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
            ]);
    }
}
