<?php

namespace App\Filament\Resources\Productions\Tables;

use App\Support\Filament\ResourceTables;
use App\Models\Production;
use App\Support\Filament\ResourceDeleteActions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductionHistoryTable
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
                TextColumn::make('product_name')
                    ->label('Gorden Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->sortable(),
                TextColumn::make('unit_selling_price')
                    ->label('Harga/Unit')
                    ->money('IDR', locale: 'id')
                    ->description(fn (Production $record): string => 'Rek: ' . number_format((float) $record->recommended_unit_price, 0, ',', '.'))
                    ->toggleable(),
                TextColumn::make('total_selling_price')
                    ->label('Total Harga')
                    ->money('IDR', locale: 'id')
                    ->toggleable(),
                TextColumn::make('items_count')
                    ->label('Jenis Bahan')
                    ->counts('items')
                    ->badge()
                    ->color('info'),
                TextColumn::make('producedBy.name')
                    ->label('Diselesaikan Oleh')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Production $record): string => $record->status_label)
                    ->color('success')
                    ->sortable(),
                TextColumn::make('produced_at')
                    ->label('Selesai')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('produced_at', 'desc')
            ->recordActions([
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Belum ada riwayat produksi')
            ->emptyStateDescription('Produksi yang selesai akan muncul di sini.');
    }
}
