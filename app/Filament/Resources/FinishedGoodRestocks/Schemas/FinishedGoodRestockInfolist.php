<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Schemas;

use App\Models\FinishedGoodRestock;
use App\Support\FinishedGoodRestockRecommendation;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FinishedGoodRestockInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Restock')
                    ->schema([
                        TextEntry::make('code')
                            ->label('Kode Restock')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('finishedGoodStock.product_name')
                            ->label('Barang Jadi')
                            ->weight('bold'),
                        TextEntry::make('stock_condition')
                            ->label('Kondisi Stok')
                            ->badge()
                            ->formatStateUsing(fn (FinishedGoodRestock $record): string => $record->stock_condition_label)
                            ->color(fn (FinishedGoodRestock $record): string => $record->stock_condition === FinishedGoodRestock::CONDITION_OUT_OF_STOCK
                                ? 'danger'
                                : 'warning'),
                        TextEntry::make('stock_snapshot')
                            ->label('Stok Saat Trigger')
                            ->formatStateUsing(fn (FinishedGoodRestock $record): string => "{$record->stock_snapshot} / {$record->minimum_stock_snapshot}")
                            ->badge()
                            ->color('danger'),
                        TextEntry::make('recommended_quantity')
                            ->label('Rekomendasi Sistem (3× minimum)')
                            ->state(fn (FinishedGoodRestock $record): int => FinishedGoodRestockRecommendation::forRestock($record))
                            ->suffix(' unit')
                            ->visible(fn (FinishedGoodRestock $record): bool => $record->status === FinishedGoodRestock::STATUS_PENDING),
                        TextEntry::make('quantity_needed')
                            ->label('Jumlah Produksi')
                            ->suffix(' unit')
                            ->badge()
                            ->color('warning')
                            ->visible(fn (FinishedGoodRestock $record): bool => $record->status !== FinishedGoodRestock::STATUS_PENDING),
                        TextEntry::make('unit_selling_price')
                            ->label('Harga Jual per Unit')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-'),
                        TextEntry::make('total_selling_price')
                            ->label('Total Harga Jual')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-')
                            ->visible(fn (FinishedGoodRestock $record): bool => filled($record->unit_selling_price)),
                        TextEntry::make('production.code')
                            ->label('Kode Produksi')
                            ->placeholder('-')
                            ->badge()
                            ->color('info'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (FinishedGoodRestock $record): string => $record->status_label)
                            ->color(fn (FinishedGoodRestock $record): string => match ($record->status) {
                                FinishedGoodRestock::STATUS_PENDING => 'warning',
                                FinishedGoodRestock::STATUS_APPROVED => 'success',
                                FinishedGoodRestock::STATUS_IN_PROGRESS => 'info',
                                FinishedGoodRestock::STATUS_PROCESSING => 'info',
                                FinishedGoodRestock::STATUS_COMPLETED => 'success',
                                FinishedGoodRestock::STATUS_CANCELLED => 'gray',
                                default => 'gray',
                            }),
                        TextEntry::make('work_status')
                            ->label('Status Pengerjaan Produksi')
                            ->badge()
                            ->formatStateUsing(fn (FinishedGoodRestock $record): string => $record->work_status_label)
                            ->color(fn (FinishedGoodRestock $record): string => match ($record->work_status) {
                                FinishedGoodRestock::WORK_QUEUED => 'warning',
                                FinishedGoodRestock::WORK_CUTTING,
                                FinishedGoodRestock::WORK_SEWING,
                                FinishedGoodRestock::WORK_FINISHING => 'info',
                                FinishedGoodRestock::WORK_READY => 'success',
                                default => 'gray',
                            })
                            ->visible(fn (FinishedGoodRestock $record): bool => filled($record->work_status)),
                        TextEntry::make('confirmedBy.name')
                            ->label('Dikonfirmasi Oleh')
                            ->placeholder('-')
                            ->visible(fn (FinishedGoodRestock $record): bool => filled($record->confirmed_by)),
                        TextEntry::make('confirmed_at')
                            ->label('Tanggal Konfirmasi')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn (FinishedGoodRestock $record): bool => filled($record->confirmed_at)),
                        TextEntry::make('work_notes')
                            ->label('Catatan Pengerjaan')
                            ->placeholder('-')
                            ->columnSpanFull()
                            ->visible(fn (FinishedGoodRestock $record): bool => filled($record->work_notes)),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('-')
                            ->color('danger')
                            ->columnSpanFull()
                            ->visible(fn (FinishedGoodRestock $record): bool => filled($record->rejection_reason)),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
