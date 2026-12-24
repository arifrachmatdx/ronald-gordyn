<?php

namespace App\Filament\Resources\RevenueReports\Tables;

use App\Support\Filament\ResourceTables;
use App\Models\OrderPayment;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\RevenueReport;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RevenueReportsTable
{
    public static function configure(Table $table): Table
    {
        return ResourceTables::modern($table)
            ->heading('Rincian Pembayaran')
            ->description('Setiap baris adalah pembayaran yang diterima dari pelanggan (lunas, DP, atau cicilan).')
            ->columns([
                TextColumn::make('index')
                    ->label('No')
                    ->rowIndex()
                    ->alignCenter()
                    ->width('48px'),
                TextColumn::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->dateTime('d M Y')
                    ->description(fn (OrderPayment $record): string => $record->paid_at?->format('H:i') ?? '')
                    ->sortable(),
                TextColumn::make('customerOrder.code')
                    ->label('No. Pesanan')
                    ->badge()
                    ->color('primary')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customerOrder.customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (OrderPayment $record): ?string => $record->customerOrder?->customer?->phone),
                TextColumn::make('customerOrder.order_type')
                    ->label('Jenis Pesanan')
                    ->badge()
                    ->formatStateUsing(fn (OrderPayment $record): string => $record->customerOrder?->order_type_label ?? '-')
                    ->color(fn (OrderPayment $record): string => $record->customerOrder?->isCustom() ? 'info' : 'success'),
                TextColumn::make('payment_kind')
                    ->label('Jenis Bayar')
                    ->badge()
                    ->formatStateUsing(fn (OrderPayment $record): string => $record->payment_kind_label)
                    ->color(fn (OrderPayment $record): string => match ($record->payment_kind) {
                        OrderPayment::KIND_FULL => 'success',
                        OrderPayment::KIND_DOWN_PAYMENT => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('amount')
                    ->label('Jumlah Diterima')
                    ->money('IDR', locale: 'id')
                    ->weight('bold')
                    ->color('success')
                    ->sortable()
                    ->summarize(
                        Sum::make()
                            ->money('IDR', locale: 'id')
                            ->label('Total Omzet'),
                    ),
                TextColumn::make('recordedBy.name')
                    ->label('Dicatat Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('paid_at', 'desc')
            ->striped()
            ->filters([
                Filter::make('period')
                    ->label('Periode Laporan')
                    ->visible(fn (): bool => RevenueReport::availablePeriodOptions() !== [])
                    ->schema([
                        Select::make('period')
                            ->label('Pilih Periode')
                            ->options(fn (): array => RevenueReport::availablePeriodOptions())
                            ->default(fn (): ?string => RevenueReport::defaultPeriod())
                            ->required()
                            ->native(false)
                            ->prefixIcon(Heroicon::OutlinedCalendarDays),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => RevenueReport::applyPeriodFilter($query, $data))
                    ->default(fn (): array => [
                        'period' => RevenueReport::defaultPeriod(),
                    ])
                    ->indicateUsing(function (array $data): ?string {
                        $period = $data['period'] ?? null;

                        if (blank($period)) {
                            return null;
                        }

                        return RevenueReport::periodLabel($period);
                    }),
            ])
            ->filtersFormColumns(1)
            ->filtersTriggerAction(fn ($action) => $action->button()->label('Filter Periode')->icon(Heroicon::OutlinedFunnel))
            ->persistFiltersInSession()
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->recordActions([
                ResourceDeleteActions::row(),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedBanknotes)
            ->emptyStateHeading('Belum ada data omzet')
            ->emptyStateDescription('Omzet terisi otomatis setelah ada pembayaran di pesanan pelanggan.');
    }
}
