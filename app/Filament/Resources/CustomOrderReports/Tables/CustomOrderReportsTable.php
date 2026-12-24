<?php

namespace App\Filament\Resources\CustomOrderReports\Tables;

use App\Filament\Resources\CustomOrderReports\Actions\CompleteCustomOrderReportAction;
use App\Filament\Resources\CustomOrderReports\Actions\ConfirmCustomOrderReportAction;
use App\Filament\Resources\CustomOrderReports\Actions\RejectCustomOrderReportAction;
use App\Filament\Resources\CustomOrderReports\Actions\StartCustomOrderWorkAction;
use App\Filament\Resources\CustomOrderReports\Actions\UpdateCustomOrderWorkStatusAction;
use App\Filament\Resources\CustomerOrders\Actions\ContactCustomerWhatsAppAction;
use App\Filament\Resources\CustomerOrders\Actions\PrintCustomerOrderDownPaymentReceiptAction;
use App\Filament\Resources\CustomerOrders\Actions\PrintCustomerOrderReceiptAction;
use App\Models\CustomOrderReport;
use App\Support\Filament\ProductionKitchen;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CustomOrderReportsTable
{
    public static function configure(Table $table): Table
    {
        $table = ResourceTables::modern($table)->poll('5s');

        if (ProductionKitchen::shouldUseKitchenLayout()) {
            return ProductionKitchen::applyKitchenLayout(
                $table,
                'filament.tables.kitchen-recipe-card',
                [
                    'customerOrder.code',
                    'customerOrder.product_name',
                    'customerOrder.customer.name',
                ],
            )
                ->defaultSort('created_at', 'desc')
                ->recordActions([
                    ConfirmCustomOrderReportAction::make(),
                    RejectCustomOrderReportAction::make(),
                    StartCustomOrderWorkAction::make(),
                    UpdateCustomOrderWorkStatusAction::make(),
                    CompleteCustomOrderReportAction::make(),
                    ContactCustomerWhatsAppAction::make(),
                    PrintCustomerOrderDownPaymentReceiptAction::make(),
                    PrintCustomerOrderReceiptAction::make(),
                ])
                ->emptyStateHeading('Dapur kosong — belum ada pesanan custom')
                ->emptyStateDescription('Resep muncul setelah pegawai melaporkan pesanan custom.');
        }

        return $table
            ->columns([
                TextColumn::make('customerOrder.code')
                    ->label('No. Pesanan')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customerOrder.customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (CustomOrderReport $record): ?string => $record->customerOrder?->customer?->phone),
                TextColumn::make('customerOrder.product_name')
                    ->label('Produk Custom')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('customerOrder.quantity')
                    ->label('Total Jendela')
                    ->suffix(' jendela')
                    ->numeric(decimalPlaces: 0),
                TextColumn::make('customerOrder.total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (CustomOrderReport $record): string => $record->status_label)
                    ->color(fn (CustomOrderReport $record): string => match ($record->status) {
                        CustomOrderReport::STATUS_PENDING => 'warning',
                        CustomOrderReport::STATUS_CONFIRMED => 'info',
                        CustomOrderReport::STATUS_IN_PROGRESS => 'primary',
                        CustomOrderReport::STATUS_COMPLETED => 'success',
                        CustomOrderReport::STATUS_REJECTED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('work_status')
                    ->label('Pengerjaan')
                    ->badge()
                    ->formatStateUsing(fn (CustomOrderReport $record): string => $record->work_status_label)
                    ->color(fn (CustomOrderReport $record): string => match ($record->work_status) {
                        CustomOrderReport::WORK_READY => 'success',
                        CustomOrderReport::WORK_CUTTING,
                        CustomOrderReport::WORK_SEWING,
                        CustomOrderReport::WORK_FINISHING => 'warning',
                        default => 'gray',
                    })
                    ->visible(fn (): bool => ResourceTables::existsWhere(
                        CustomOrderReport::class,
                        fn ($query) => $query->whereNotNull('work_status'),
                        'custom_order_report:work_status',
                    )),
                TextColumn::make('created_at')
                    ->label('Dilaporkan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        CustomOrderReport::STATUS_PENDING => 'Menunggu Konfirmasi',
                        CustomOrderReport::STATUS_CONFIRMED => 'Dikonfirmasi',
                        CustomOrderReport::STATUS_IN_PROGRESS => 'Sedang Dikerjakan',
                        CustomOrderReport::STATUS_COMPLETED => 'Selesai',
                        CustomOrderReport::STATUS_REJECTED => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                ConfirmCustomOrderReportAction::make(),
                RejectCustomOrderReportAction::make(),
                StartCustomOrderWorkAction::make(),
                UpdateCustomOrderWorkStatusAction::make(),
                CompleteCustomOrderReportAction::make(),
                ContactCustomerWhatsAppAction::make(),
                PrintCustomerOrderDownPaymentReceiptAction::make(),
                PrintCustomerOrderReceiptAction::make(),
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateHeading('Belum ada laporan pesanan custom')
            ->emptyStateDescription('Laporan akan muncul setelah pegawai melaporkan pesanan custom.');
    }
}
