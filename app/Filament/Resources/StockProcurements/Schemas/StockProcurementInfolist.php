<?php

namespace App\Filament\Resources\StockProcurements\Schemas;

use App\Models\StockProcurement;
use App\Support\MaterialCategoryFields;
use App\Support\ProcurementRecommendation;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StockProcurementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pengadaan')
                    ->schema([
                        TextEntry::make('materialStock.material.name')
                            ->label('Bahan')
                            ->weight('bold'),
                        TextEntry::make('materialStock.material.code')
                            ->label('Kode Bahan')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('fabric_dimensions')
                            ->label('Ukuran Kain')
                            ->state(fn (StockProcurement $record): ?string => MaterialCategoryFields::formatFabricDimensions($record->materialStock?->material))
                            ->placeholder('-')
                            ->visible(fn (StockProcurement $record): bool => MaterialCategoryFields::isFabricMaterial($record->materialStock?->material)),
                        TextEntry::make('stock_condition')
                            ->label('Kondisi')
                            ->badge()
                            ->formatStateUsing(fn (StockProcurement $record): string => $record->stock_condition_label)
                            ->color(fn (StockProcurement $record): string => $record->stock_condition === StockProcurement::CONDITION_OUT_OF_STOCK
                                ? 'danger'
                                : 'warning'),
                        TextEntry::make('stock_snapshot')
                            ->label('Stok Saat Ini / Minimum')
                            ->formatStateUsing(fn (StockProcurement $record): string => "{$record->stock_snapshot} / {$record->minimum_stock_snapshot}")
                            ->badge()
                            ->color('danger'),
                        TextEntry::make('recommended_quantity')
                            ->label('Rekomendasi Sistem (3× minimum)')
                            ->formatStateUsing(fn (StockProcurement $record): int => ProcurementRecommendation::forStockProcurement($record))
                            ->suffix(fn (StockProcurement $record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? ''))
                            ->badge()
                            ->color('info')
                            ->visible(fn (StockProcurement $record): bool => $record->status === StockProcurement::STATUS_PENDING),
                        TextEntry::make('quantity_needed')
                            ->label('Jumlah Pengadaan')
                            ->suffix(fn (StockProcurement $record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? ''))
                            ->badge()
                            ->color('success')
                            ->visible(fn (StockProcurement $record): bool => $record->status !== StockProcurement::STATUS_PENDING),
                        TextEntry::make('purchase_price')
                            ->label('Harga Beli per Unit')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-')
                            ->visible(fn (StockProcurement $record): bool => filled($record->purchase_price)),
                        TextEntry::make('total_purchase_price')
                            ->label('Total Harga Beli')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-')
                            ->badge()
                            ->color('warning')
                            ->visible(fn (StockProcurement $record): bool => filled($record->purchase_price) && filled($record->quantity_needed)),
                        TextEntry::make('supplier.name')
                            ->label('Supplier')
                            ->placeholder('-')
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (StockProcurement $record): string => $record->status_label)
                            ->color(fn (StockProcurement $record): string => match ($record->status) {
                                StockProcurement::STATUS_PENDING => 'warning',
                                StockProcurement::STATUS_APPROVED => 'success',
                                StockProcurement::STATUS_PROCESSING => 'info',
                                StockProcurement::STATUS_RECEIVED => 'success',
                                StockProcurement::STATUS_CANCELLED => 'gray',
                                default => 'gray',
                            }),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('-')
                            ->color('danger')
                            ->columnSpanFull()
                            ->visible(fn (StockProcurement $record): bool => filled($record->rejection_reason)),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
