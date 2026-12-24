<?php

namespace App\Filament\Resources\CustomerOrders\Tables;

use App\Filament\Resources\CustomerOrders\Actions\CancelCustomerOrderAction;
use App\Filament\Resources\CustomerOrders\Actions\CompleteCustomerOrderAction;
use App\Filament\Resources\CustomerOrders\Actions\ContactCustomerWhatsAppAction;
use App\Filament\Resources\CustomerOrders\Actions\PrintCustomerOrderDownPaymentReceiptAction;
use App\Filament\Resources\CustomerOrders\Actions\PrintCustomerOrderReceiptAction;
use App\Filament\Resources\CustomerOrders\Actions\RecordCustomerOrderPaymentAction;
use App\Filament\Resources\CustomerOrders\Actions\SubmitCustomOrderReportAction;
use App\Models\CustomerOrder;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CustomerOrdersTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->poll('5s')
            ->columns([
                TextColumn::make('code')
                    ->label('No. Pesanan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    ->copyable()
                    ->copyMessage('Nomor pesanan disalin'),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (CustomerOrder $record): ?string => $record->customer?->phone),
                TextColumn::make('order_type')
                    ->label('Jenis')
                    ->formatStateUsing(fn (CustomerOrder $record): string => $record->order_type_label)
                    ->badge()
                    ->color(fn (CustomerOrder $record): string => $record->isCustom() ? 'info' : 'success')
                    ->sortable(),
                TextColumn::make('order_summary')
                    ->label('Isi Pesanan')
                    ->state(function (CustomerOrder $record): string {
                        if ($record->isCustom()) {
                            return $record->product_name ?? '-';
                        }

                        $count = $record->items_count ?? $record->items()->count();

                        return "{$count} jenis barang jadi";
                    })
                    ->wrap()
                    ->limit(48),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->alignEnd()
                    ->weight('bold'),
                TextColumn::make('payment_type')
                    ->label('Bayar')
                    ->formatStateUsing(fn (CustomerOrder $record): string => $record->payment_type_label)
                    ->description(fn (CustomerOrder $record): ?string => $record->isInstallment()
                        ? $record->payment_status_label
                        : 'Sekali bayar')
                    ->sortable(),
                TextColumn::make('amount_paid')
                    ->label('Sudah Dibayar')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->alignEnd()
                    ->visible(fn (): bool => ResourceTables::existsWhere(
                        CustomerOrder::class,
                        fn ($query) => $query->where('amount_paid', '>', 0),
                        'customer_order:amount_paid',
                    )),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (CustomerOrder $record): string => $record->status_label)
                    ->color(fn (CustomerOrder $record): string => match ($record->status) {
                        CustomerOrder::STATUS_PENDING => 'warning',
                        CustomerOrder::STATUS_CONFIRMED => 'info',
                        CustomerOrder::STATUS_COMPLETED => 'success',
                        CustomerOrder::STATUS_CANCELLED => 'gray',
                        default => 'gray',
                    })
                    ->description(fn (CustomerOrder $record): ?string => $record->isCustom() && $record->activeCustomOrderReport
                        ? 'Produksi: ' . $record->activeCustomOrderReport->status_label
                        : null)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('order_type')
                    ->label('Jenis')
                    ->options([
                        CustomerOrder::TYPE_READY_MADE => 'Barang Jadi',
                        CustomerOrder::TYPE_CUSTOM => 'Custom',
                    ]),
                SelectFilter::make('payment_type')
                    ->label('Cara Bayar')
                    ->options([
                        CustomerOrder::PAYMENT_TYPE_FULL => 'Lunas',
                        CustomerOrder::PAYMENT_TYPE_INSTALLMENT => 'Dicicil',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        CustomerOrder::STATUS_PENDING => 'Menunggu',
                        CustomerOrder::STATUS_CONFIRMED => 'Dikonfirmasi',
                        CustomerOrder::STATUS_COMPLETED => 'Selesai',
                        CustomerOrder::STATUS_CANCELLED => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                SubmitCustomOrderReportAction::make(),
                RecordCustomerOrderPaymentAction::make(),
                PrintCustomerOrderDownPaymentReceiptAction::make(),
                PrintCustomerOrderReceiptAction::make(),
                ContactCustomerWhatsAppAction::make(),
                CompleteCustomerOrderAction::make(),
                EditAction::make()
                    ->visible(fn (CustomerOrder $record): bool => $record->isEditable()),
                CancelCustomerOrderAction::make(),
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->striped()
            ->emptyStateHeading('Belum ada pesanan')
            ->emptyStateDescription('Belum ada data. Klik tombol Buat Pesanan di kanan atas untuk mencatat pesanan baru.')
            ->emptyStateIcon('heroicon-o-shopping-bag');
    }
}
