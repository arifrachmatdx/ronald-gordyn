<?php

namespace App\Filament\Resources\Productions\Schemas;

use App\Models\Production;
use App\Support\MaterialCategoryFields;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Produksi')
                    ->schema([
                        TextEntry::make('code')
                            ->label('Kode Produksi')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('product_name')
                            ->label('Nama / Jenis Gorden')
                            ->weight('bold'),
                        TextEntry::make('quantity')
                            ->label('Jumlah Diproduksi')
                            ->suffix(' unit')
                            ->badge()
                            ->color('success'),
                        TextEntry::make('recommended_unit_price')
                            ->label('Rekomendasi per Unit')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('unit_selling_price')
                            ->label('Harga Jual per Unit')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('total_selling_price')
                            ->label('Total Harga Jual')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('success'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn ($record): string => $record->status_label)
                            ->color(fn ($record): string => match ($record->status) {
                                Production::STATUS_PENDING => 'warning',
                                Production::STATUS_APPROVED => 'gray',
                                Production::STATUS_IN_PROGRESS => 'info',
                                Production::STATUS_PROCESSING => 'info',
                                Production::STATUS_COMPLETED => 'success',
                                default => 'gray',
                            }),
                        TextEntry::make('work_status')
                            ->label('Status Pengerjaan Produksi')
                            ->badge()
                            ->formatStateUsing(fn ($record): string => $record->work_status_label)
                            ->visible(fn ($record): bool => in_array($record->status, [
                                Production::STATUS_APPROVED,
                                Production::STATUS_IN_PROGRESS,
                            ], true)),
                        TextEntry::make('confirmedBy.name')
                            ->label('Dikonfirmasi Produksi Oleh')
                            ->placeholder('-')
                            ->visible(fn ($record): bool => filled($record->confirmed_by)),
                        TextEntry::make('confirmed_at')
                            ->label('Tanggal Konfirmasi Produksi')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn ($record): bool => filled($record->confirmed_at)),
                        TextEntry::make('work_notes')
                            ->label('Catatan Pengerjaan Produksi')
                            ->placeholder('-')
                            ->columnSpanFull()
                            ->visible(fn ($record): bool => filled($record->work_notes)),
                        TextEntry::make('submittedBy.name')
                            ->label('Diajukan Oleh')
                            ->placeholder('-'),
                        TextEntry::make('processed_at')
                            ->label('Mulai Pengerjaan')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn ($record): bool => filled($record->processed_at)),
                        TextEntry::make('producedBy.name')
                            ->label('Diselesaikan Oleh')
                            ->placeholder('-')
                            ->visible(fn ($record): bool => $record->status === Production::STATUS_COMPLETED),
                        TextEntry::make('produced_at')
                            ->label('Tanggal Selesai')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn ($record): bool => filled($record->produced_at)),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('-')
                            ->color('danger')
                            ->columnSpanFull()
                            ->visible(fn ($record): bool => filled($record->rejection_reason)),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Bahan yang Dipakai')
                    ->description(fn ($record): string => $record->status === Production::STATUS_COMPLETED
                        ? "Kebutuhan per 1 unit dikalikan {$record->quantity} unit produksi. Stok sudah dikurangi."
                        : "Kebutuhan per 1 unit dikalikan {$record->quantity} unit produksi. Stok bahan dikurangi dan barang jadi ditambahkan setelah Owner menerima laporan hasil Bagian Produksi.")
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('materialStock.material.name')
                                    ->label('Bahan')
                                    ->weight('medium'),
                                TextEntry::make('materialStock.material.code')
                                    ->label('Kode')
                                    ->badge()
                                    ->color('primary'),
                                TextEntry::make('fabric_dimensions')
                                    ->label('Ukuran Kain')
                                    ->state(fn ($record): ?string => MaterialCategoryFields::formatFabricDimensions($record->materialStock?->material))
                                    ->placeholder('-')
                                    ->visible(fn ($record): bool => MaterialCategoryFields::isFabricMaterial($record->materialStock?->material)),
                                TextEntry::make('quantity_per_unit')
                                    ->label('Per Unit')
                                    ->suffix(fn ($record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? ''))
                                    ->badge()
                                    ->color('gray'),
                                TextEntry::make('quantity_used')
                                    ->label(fn ($record): string => $record->production?->status === Production::STATUS_COMPLETED
                                        ? 'Total Dipakai'
                                        : 'Total Direncanakan')
                                    ->suffix(fn ($record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? ''))
                                    ->badge()
                                    ->color('warning'),
                            ])
                            ->columns(5)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
