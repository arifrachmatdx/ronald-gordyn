<?php

namespace App\Filament\Resources\ProcurementReports\Schemas;

use App\Models\ProcurementReport;
use App\Support\MaterialCategoryFields;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProcurementReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Laporan')
                    ->schema([
                        TextEntry::make('code')
                            ->label('No. Laporan')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (ProcurementReport $record): string => $record->status_label)
                            ->color(fn (ProcurementReport $record): string => match ($record->status) {
                                ProcurementReport::STATUS_PENDING => 'warning',
                                ProcurementReport::STATUS_APPROVED => 'success',
                                ProcurementReport::STATUS_REJECTED => 'danger',
                                default => 'gray',
                            }),
                        TextEntry::make('submittedBy.name')
                            ->label('Diajukan Oleh')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Tanggal Pengajuan')
                            ->dateTime('d M Y H:i'),
                        TextEntry::make('reviewedBy.name')
                            ->label('Direview Oleh')
                            ->placeholder('-')
                            ->visible(fn (ProcurementReport $record): bool => ! $record->isPending()),
                        TextEntry::make('reviewed_at')
                            ->label('Tanggal Review')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn (ProcurementReport $record): bool => ! $record->isPending()),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('-')
                            ->columnSpanFull()
                            ->visible(fn (ProcurementReport $record): bool => $record->status === ProcurementReport::STATUS_REJECTED),
                    ])
                    ->columns(2),
                Section::make('Detail Pengadaan')
                    ->schema([
                        TextEntry::make('stockProcurement.materialStock.material.name')
                            ->label('Bahan')
                            ->weight('bold'),
                        TextEntry::make('stockProcurement.materialStock.material.code')
                            ->label('Kode Bahan')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('fabric_dimensions')
                            ->label('Ukuran Kain')
                            ->state(fn (ProcurementReport $record): ?string => MaterialCategoryFields::formatFabricDimensions($record->stockProcurement?->materialStock?->material))
                            ->placeholder('-')
                            ->visible(fn (ProcurementReport $record): bool => MaterialCategoryFields::isFabricMaterial($record->stockProcurement?->materialStock?->material)),
                        TextEntry::make('stockProcurement.stock_snapshot')
                            ->label('Stok Saat Pengajuan / Minimum')
                            ->formatStateUsing(fn (ProcurementReport $record): string => "{$record->stockProcurement?->stock_snapshot} / {$record->stockProcurement?->minimum_stock_snapshot}")
                            ->badge()
                            ->color('danger'),
                        TextEntry::make('recommended_quantity')
                            ->label('Rekomendasi Sistem (3× minimum)')
                            ->suffix(fn (ProcurementReport $record): string => ' ' . ($record->stockProcurement?->materialStock?->material?->unit?->code ?? ''))
                            ->badge()
                            ->color('info'),
                        TextEntry::make('quantity')
                            ->label('Jumlah Diajukan')
                            ->suffix(fn (ProcurementReport $record): string => ' ' . ($record->stockProcurement?->materialStock?->material?->unit?->code ?? ''))
                            ->badge()
                            ->color('success'),
                        TextEntry::make('purchase_price')
                            ->label('Harga Beli per Unit')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('total_purchase_price')
                            ->label('Total Harga Beli')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('supplier.name')
                            ->label('Supplier'),
                        TextEntry::make('supplier.phone')
                            ->label('Telepon Supplier')
                            ->placeholder('-')
                            ->icon('heroicon-m-phone'),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
