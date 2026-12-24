<?php

namespace App\Filament\Resources\CustomerOrders\Schemas;

use App\Models\CustomerOrder;
use App\Support\MaterialCategoryFields;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CustomerOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pesanan')
                    ->schema([
                        TextEntry::make('code')
                            ->label('No. Pesanan')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('customer.name')
                            ->label('Pelanggan')
                            ->weight('bold'),
                        TextEntry::make('customer.phone')
                            ->label('Telepon')
                            ->placeholder('-'),
                        TextEntry::make('order_type')
                            ->label('Jenis Pesanan')
                            ->badge()
                            ->formatStateUsing(fn (CustomerOrder $record): string => $record->order_type_label)
                            ->color(fn (CustomerOrder $record): string => $record->isCustom() ? 'info' : 'success'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (CustomerOrder $record): string => $record->status_label)
                            ->color(fn (CustomerOrder $record): string => match ($record->status) {
                                CustomerOrder::STATUS_PENDING => 'warning',
                                CustomerOrder::STATUS_CONFIRMED => 'info',
                                CustomerOrder::STATUS_COMPLETED => 'success',
                                CustomerOrder::STATUS_CANCELLED => 'gray',
                                default => 'gray',
                            }),
                        TextEntry::make('total_amount')
                            ->label('Total Pesanan')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('success'),
                        TextEntry::make('payment_type')
                            ->label('Cara Pembayaran')
                            ->badge()
                            ->formatStateUsing(fn (CustomerOrder $record): string => $record->payment_type_label)
                            ->color(fn (CustomerOrder $record): string => $record->isInstallment() ? 'warning' : 'success'),
                        TextEntry::make('amount_paid')
                            ->label('Sudah Dibayar')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('info'),
                        TextEntry::make('remaining_amount')
                            ->label('Sisa Pembayaran')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color(fn (CustomerOrder $record): string => $record->remaining_amount > 0 ? 'danger' : 'success')
                            ->visible(fn (CustomerOrder $record): bool => $record->isInstallment()),
                        TextEntry::make('payment_status')
                            ->label('Status Pembayaran')
                            ->badge()
                            ->formatStateUsing(fn (CustomerOrder $record): string => $record->payment_status_label)
                            ->color(fn (CustomerOrder $record): string => match ($record->payment_status) {
                                'paid' => 'success',
                                'partial' => 'warning',
                                default => 'gray',
                            }),
                        TextEntry::make('fully_paid_at')
                            ->label('Tanggal Lunas')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn (CustomerOrder $record): bool => filled($record->fully_paid_at)),
                        TextEntry::make('createdBy.name')
                            ->label('Dibuat Oleh')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Tanggal Pesanan')
                            ->dateTime('d M Y H:i'),
                        TextEntry::make('completed_at')
                            ->label('Tanggal Selesai')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn (CustomerOrder $record): bool => filled($record->completed_at)),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Laporan Pesanan Custom')
                    ->visible(fn (CustomerOrder $record): bool => $record->isCustom() && $record->customOrderReport !== null)
                    ->schema([
                        TextEntry::make('customOrderReport.code')
                            ->label('No. Laporan')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('customOrderReport.status')
                            ->label('Status Laporan')
                            ->badge()
                            ->formatStateUsing(fn (CustomerOrder $record): string => $record->customOrderReport?->status_label ?? '-'),
                        TextEntry::make('customOrderReport.work_status')
                            ->label('Status Pengerjaan')
                            ->badge()
                            ->formatStateUsing(fn (CustomerOrder $record): string => $record->customOrderReport?->work_status_label ?? '-')
                            ->placeholder('-'),
                        TextEntry::make('customOrderReport.submittedBy.name')
                            ->label('Dilaporkan Oleh')
                            ->placeholder('-'),
                        TextEntry::make('customOrderReport.created_at')
                            ->label('Tanggal Laporan')
                            ->dateTime('d M Y H:i'),
                    ])
                    ->columns(2),
                Section::make('Detail Custom')
                    ->visible(fn (CustomerOrder $record): bool => $record->isCustom())
                    ->schema([
                        TextEntry::make('product_name')
                            ->label('Nama / Jenis Gorden')
                            ->weight('bold'),
                        TextEntry::make('quantity')
                            ->label('Total Jendela')
                            ->suffix(' jendela')
                            ->badge()
                            ->color('success'),
                        TextEntry::make('recommended_unit_price')
                            ->label('Rekomendasi per Meter')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('unit_selling_price')
                            ->label('Harga Jual per Meter')
                            ->money('IDR', locale: 'id')
                            ->badge()
                            ->color('primary'),
                    ])
                    ->columns(2),
                Section::make('Spesifikasi per Jendela')
                    ->visible(fn (CustomerOrder $record): bool => $record->isCustom())
                    ->description('Ukuran dan bahan untuk setiap jendela.')
                    ->schema([
                        RepeatableEntry::make('windows_summary')
                            ->label('')
                            ->state(fn (CustomerOrder $record): array => $record->materialsByWindowSummary())
                            ->schema([
                                TextEntry::make('label')
                                    ->label('Jendela')
                                    ->weight('bold')
                                    ->columnSpanFull(),
                                TextEntry::make('materials')
                                    ->label('Bahan')
                                    ->formatStateUsing(function ($state): string {
                                        if (! is_array($state) || $state === []) {
                                            return '-';
                                        }

                                        return implode("\n", $state);
                                    })
                                    ->markdown()
                                    ->columnSpanFull(),
                            ])
                            ->contained(false)
                            ->columnSpanFull(),
                    ]),
                Section::make('Barang Jadi Dipesan')
                    ->visible(fn (CustomerOrder $record): bool => $record->isReadyMade())
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('finishedGoodStock.product_name')
                                    ->label('Barang Jadi')
                                    ->weight('medium'),
                                TextEntry::make('quantity')
                                    ->label('Jumlah')
                                    ->suffix(' unit')
                                    ->badge()
                                    ->color('success'),
                                TextEntry::make('unit_selling_price')
                                    ->label('Harga/Unit')
                                    ->money('IDR', locale: 'id'),
                                TextEntry::make('subtotal')
                                    ->label('Subtotal')
                                    ->money('IDR', locale: 'id')
                                    ->badge()
                                    ->color('primary'),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),
                Section::make('Bahan Tambahan')
                    ->visible(fn (CustomerOrder $record): bool => $record->isReadyMade()
                        && $record->materialItems()->exists())
                    ->description('Hook & ring, batang, atau aksesoris yang dijual bersama barang jadi.')
                    ->schema([
                        RepeatableEntry::make('materialItems')
                            ->label('')
                            ->schema([
                                TextEntry::make('materialStock.material.name')
                                    ->label('Bahan')
                                    ->weight('medium')
                                    ->helperText(fn ($record): ?string => $record->materialStock?->material?->category?->name),
                                TextEntry::make('quantity_total')
                                    ->label('Jumlah')
                                    ->formatStateUsing(fn ($state, $record): string => MaterialCategoryFields::formatMeasure($state)
                                        . ' ' . ($record->materialStock?->material?->unit?->code ?? '')),
                                TextEntry::make('unit_selling_price')
                                    ->label('Harga/Unit')
                                    ->money('IDR', locale: 'id')
                                    ->placeholder('-'),
                                TextEntry::make('line_subtotal')
                                    ->label('Subtotal')
                                    ->state(fn ($record): float => round(
                                        (float) $record->quantity_total * (float) ($record->unit_selling_price ?? 0),
                                        2,
                                    ))
                                    ->money('IDR', locale: 'id')
                                    ->badge()
                                    ->color('primary'),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),
                Section::make('Ringkasan Bahan (Total)')
                    ->visible(fn (CustomerOrder $record): bool => $record->isCustom())
                    ->description('Akumulasi penghabisan bahan dari semua jendela.')
                    ->schema([
                        RepeatableEntry::make('materialItems')
                            ->label('')
                            ->schema([
                                TextEntry::make('window_index')
                                    ->label('Jendela')
                                    ->formatStateUsing(fn ($state): string => $state ? "Jendela {$state}" : 'Umum')
                                    ->badge()
                                    ->color('info'),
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
                                TextEntry::make('quantity_total')
                                    ->label('Penghabisan')
                                    ->formatStateUsing(fn ($state): string => MaterialCategoryFields::formatMeasure($state))
                                    ->suffix(fn ($record): string => ' ' . ($record->materialStock?->material?->unit?->code ?? ''))
                                    ->badge()
                                    ->color('warning'),
                            ])
                            ->columns(5)
                            ->columnSpanFull(),
                    ]),
                Section::make('Riwayat Pembayaran & Bukti')
                    ->description('Daftar pembayaran beserta bukti transfer yang diunggah.')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->iconColor('primary')
                    ->visible(fn (CustomerOrder $record): bool => $record->orderPayments()->exists())
                    ->schema([
                        RepeatableEntry::make('orderPayments')
                            ->label('')
                            ->schema([
                                TextEntry::make('paid_at')
                                    ->label('Tanggal')
                                    ->dateTime('d M Y H:i'),
                                TextEntry::make('payment_kind')
                                    ->label('Jenis')
                                    ->badge()
                                    ->formatStateUsing(fn ($record): string => $record->payment_kind_label)
                                    ->color(fn ($record): string => match ($record->payment_kind) {
                                        'full' => 'success',
                                        'down_payment' => 'warning',
                                        default => 'info',
                                    }),
                                TextEntry::make('amount')
                                    ->label('Jumlah')
                                    ->money('IDR', locale: 'id')
                                    ->badge()
                                    ->color('primary'),
                                TextEntry::make('proof_link')
                                    ->label('Bukti')
                                    ->state(fn ($record): string => $record->hasViewableProof() ? 'Lihat bukti' : 'Belum ada')
                                    ->url(fn ($record): ?string => $record->proof_url)
                                    ->openUrlInNewTab()
                                    ->color(fn ($record): string => $record->hasViewableProof() ? 'primary' : 'gray'),
                                TextEntry::make('recordedBy.name')
                                    ->label('Dicatat Oleh')
                                    ->placeholder('-'),
                                TextEntry::make('notes')
                                    ->label('Catatan')
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                            ])
                            ->columns(5)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
