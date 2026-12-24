<?php

namespace App\Filament\Resources\CustomOrderReports\Schemas;

use App\Models\CustomOrderReport;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CustomOrderReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Laporan')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->schema([
                        TextEntry::make('code')
                            ->label('No. Laporan')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('status')
                            ->label('Status Laporan')
                            ->badge()
                            ->formatStateUsing(fn (CustomOrderReport $record): string => $record->status_label),
                        TextEntry::make('work_status')
                            ->label('Status Pengerjaan')
                            ->badge()
                            ->formatStateUsing(fn (CustomOrderReport $record): string => $record->work_status_label)
                            ->placeholder('-'),
                        TextEntry::make('submittedBy.name')
                            ->label('Dilaporkan Oleh')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Tanggal Laporan')
                            ->dateTime('d M Y H:i'),
                        TextEntry::make('confirmedBy.name')
                            ->label('Dikonfirmasi Oleh')
                            ->placeholder('-')
                            ->visible(fn (CustomOrderReport $record): bool => filled($record->confirmed_by)),
                        TextEntry::make('confirmed_at')
                            ->label('Tanggal Konfirmasi')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn (CustomOrderReport $record): bool => filled($record->confirmed_at)),
                        TextEntry::make('notes')
                            ->label('Catatan Pegawai')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('work_notes')
                            ->label('Catatan Pengerjaan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->color('danger')
                            ->visible(fn (CustomOrderReport $record): bool => filled($record->rejection_reason))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Detail Pesanan Custom')
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->schema([
                        TextEntry::make('customerOrder.code')
                            ->label('No. Pesanan')
                            ->badge(),
                        TextEntry::make('customerOrder.customer.name')
                            ->label('Pelanggan'),
                        TextEntry::make('customerOrder.customer.phone')
                            ->label('Telepon')
                            ->placeholder('-'),
                        TextEntry::make('customerOrder.product_name')
                            ->label('Nama / Jenis Gorden'),
                        TextEntry::make('customerOrder.quantity')
                            ->label('Total Jendela')
                            ->suffix(' jendela'),
                        TextEntry::make('customerOrder.window_summary')
                            ->label('Spesifikasi Jendela')
                            ->state(function ($record): string {
                                $rows = $record->customerOrder?->materialsByWindowSummary() ?? [];

                                if ($rows === []) {
                                    return '-';
                                }

                                return collect($rows)
                                    ->map(function (array $row): string {
                                        $materials = $row['materials'] === []
                                            ? 'belum ada bahan'
                                            : implode(', ', $row['materials']);

                                        return $row['label'] . ' — ' . $materials;
                                    })
                                    ->implode("\n");
                            })
                            ->columnSpanFull(),
                        TextEntry::make('customerOrder.unit_selling_price')
                            ->label('Harga Jual per Meter')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('customerOrder.total_amount')
                            ->label('Total Pesanan')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('customerOrder.notes')
                            ->label('Catatan Pesanan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
