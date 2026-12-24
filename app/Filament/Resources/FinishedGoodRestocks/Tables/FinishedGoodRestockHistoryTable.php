<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Tables;

use App\Support\Filament\ResourceTables;
use App\Models\FinishedGoodRestock;
use App\Support\Filament\ResourceDeleteActions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FinishedGoodRestockHistoryTable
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
                TextColumn::make('finishedGoodStock.product_name')
                    ->label('Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('quantity_needed')
                    ->label('Jumlah Produksi')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->sortable(),
                TextColumn::make('production.code')
                    ->label('Kode Produksi')
                    ->placeholder('-')
                    ->badge()
                    ->color('info'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (FinishedGoodRestock $record): string => $record->status_label)
                    ->color(fn (FinishedGoodRestock $record): string => match ($record->status) {
                        FinishedGoodRestock::STATUS_COMPLETED => 'success',
                        FinishedGoodRestock::STATUS_CANCELLED => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->label('Selesai')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->defaultSort('completed_at', 'desc')
            ->recordActions([
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Belum ada riwayat restock')
            ->emptyStateDescription('Riwayat muncul setelah restock selesai atau dibatalkan.');
    }
}
