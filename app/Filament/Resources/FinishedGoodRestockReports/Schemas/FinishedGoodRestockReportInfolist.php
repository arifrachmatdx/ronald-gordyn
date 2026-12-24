<?php

namespace App\Filament\Resources\FinishedGoodRestockReports\Schemas;

use App\Models\FinishedGoodRestockReport;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FinishedGoodRestockReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Laporan Restock')
                    ->schema([
                        TextEntry::make('type')
                            ->label('Jenis Laporan')
                            ->badge()
                            ->formatStateUsing(fn (FinishedGoodRestockReport $record): string => $record->type_label)
                            ->color(fn (FinishedGoodRestockReport $record): string => $record->isCompletion() ? 'info' : 'gray'),
                        TextEntry::make('code')
                            ->label('No. Laporan')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (FinishedGoodRestockReport $record): string => $record->status_label)
                            ->color(fn (FinishedGoodRestockReport $record): string => match (true) {
                                $record->isPending() => 'warning',
                                $record->isAwaitingProduction() => 'success',
                                $record->status === FinishedGoodRestockReport::STATUS_REJECTED => 'danger',
                                default => 'gray',
                            }),
                        TextEntry::make('finishedGoodRestock.code')
                            ->label('Kode Restock')
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('finishedGoodRestock.finishedGoodStock.product_name')
                            ->label('Barang Jadi')
                            ->weight('bold'),
                        TextEntry::make('recommended_quantity')
                            ->label('Rekomendasi Sistem (3× minimum)')
                            ->suffix(' unit'),
                        TextEntry::make('quantity')
                            ->label(fn (FinishedGoodRestockReport $record): string => $record->isCompletion()
                                ? 'Jumlah Barang Diterima'
                                : 'Jumlah Produksi Diajukan')
                            ->suffix(' unit')
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('unit_selling_price')
                            ->label('Harga Jual per Unit')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('total_selling_price')
                            ->label('Total Harga Jual')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('success'),
                        TextEntry::make('submittedBy.name')
                            ->label('Diajukan Oleh')
                            ->placeholder('-'),
                        TextEntry::make('reviewedBy.name')
                            ->label('Ditinjau Oleh')
                            ->placeholder('-'),
                        TextEntry::make('reviewed_at')
                            ->label('Tanggal Ditinjau')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('-')
                            ->color('danger')
                            ->columnSpanFull()
                            ->visible(fn (FinishedGoodRestockReport $record): bool => filled($record->rejection_reason)),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
