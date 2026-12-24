<?php

namespace App\Filament\Resources\ProductionReports\Schemas;

use App\Models\ProductionReport;
use App\Support\MaterialCategoryFields;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductionReportInfolist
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
                        TextEntry::make('type')
                            ->label('Jenis Laporan')
                            ->badge()
                            ->formatStateUsing(fn (ProductionReport $record): string => $record->type_label)
                            ->color(fn (ProductionReport $record): string => $record->isCompletion() ? 'info' : 'gray'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (ProductionReport $record): string => $record->status_label)
                            ->color(fn (ProductionReport $record): string => match ($record->status) {
                                ProductionReport::STATUS_PENDING => 'warning',
                                ProductionReport::STATUS_APPROVED => 'success',
                                ProductionReport::STATUS_REJECTED => 'danger',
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
                            ->visible(fn (ProductionReport $record): bool => ! $record->isPending()),
                        TextEntry::make('reviewed_at')
                            ->label('Tanggal Review')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn (ProductionReport $record): bool => ! $record->isPending()),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('-')
                            ->columnSpanFull()
                            ->visible(fn (ProductionReport $record): bool => $record->status === ProductionReport::STATUS_REJECTED),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Rencana Produksi')
                    ->schema([
                        TextEntry::make('production.code')
                            ->label('Kode Produksi')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('production.product_name')
                            ->label('Gorden Barang Jadi')
                            ->weight('bold'),
                        TextEntry::make('production.quantity')
                            ->label('Jumlah Diproduksi')
                            ->suffix(' unit')
                            ->badge()
                            ->color('success'),
                        TextEntry::make('production.recommended_unit_price')
                            ->label('Rekomendasi per Unit')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('production.unit_selling_price')
                            ->label('Harga Jual per Unit')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('production.total_selling_price')
                            ->label('Total Harga Jual')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('success'),
                        TextEntry::make('production.status')
                            ->label('Status Produksi')
                            ->badge()
                            ->formatStateUsing(fn (ProductionReport $record): string => $record->production?->status_label ?? '-')
                            ->color('info'),
                    ])
                    ->columns(2),
                Section::make('Bahan yang Direncanakan')
                    ->description(fn (ProductionReport $record): string => "Kebutuhan per 1 unit dikalikan {$record->production?->quantity} unit produksi.")
                    ->schema([
                        RepeatableEntry::make('production.items')
                            ->label('')
                            ->schema([
                                TextEntry::make('materialStock.material.name')
                                    ->label('Bahan')
                                    ->weight('medium'),
                                TextEntry::make('fabric_dimensions')
                                    ->label('Ukuran Kain')
                                    ->state(fn ($record): ?string => MaterialCategoryFields::formatFabricDimensions($record->materialStock?->material))
                                    ->placeholder('-')
                                    ->visible(fn ($record): bool => MaterialCategoryFields::isFabricMaterial($record->materialStock?->material)),
                                TextEntry::make('quantity_per_unit')
                                    ->label('Per Unit')
                                    ->suffix(fn ($record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? '')),
                                TextEntry::make('quantity_used')
                                    ->label('Total Direncanakan')
                                    ->suffix(fn ($record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? '')),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
