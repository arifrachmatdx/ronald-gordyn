<?php

namespace App\Filament\Resources\StockProcurements\Tables;

use App\Support\Filament\ResourceTables;
use App\Models\StockProcurement;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\MaterialCategoryFields;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockProcurementHistoryTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('materialStock.material.name')
                    ->label('Bahan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(function (StockProcurement $record): string {
                        $material = $record->materialStock?->material;
                        $code = $material?->code ?? '-';
                        $dimensions = MaterialCategoryFields::formatFabricDimensions($material);

                        return $dimensions ? "{$code} · {$dimensions}" : $code;
                    }),
                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('quantity_needed')
                    ->label('Jumlah Diterima')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(fn (?StockProcurement $record): string => ' ' . ($record?->materialStock?->material?->unit?->code ?? ''))
                    ->sortable(),
                TextColumn::make('total_purchase_price')
                    ->label('Total Beli')
                    ->money('IDR', locale: 'id')
                    ->placeholder('-'),
                TextColumn::make('received_at')
                    ->label('Tanggal Diterima')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (StockProcurement $record): string => $record->status_label)
                    ->color(fn (StockProcurement $record): string => match ($record->status) {
                        StockProcurement::STATUS_RECEIVED => 'success',
                        StockProcurement::STATUS_CANCELLED => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
            ])
            ->defaultSort('received_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        StockProcurement::STATUS_RECEIVED => 'Diterima',
                        StockProcurement::STATUS_CANCELLED => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Belum ada riwayat pengadaan')
            ->emptyStateDescription('Pengadaan yang sudah diterima atau dibatalkan akan muncul di sini.');
    }
}
