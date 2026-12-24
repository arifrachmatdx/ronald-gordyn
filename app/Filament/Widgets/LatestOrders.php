<?php

namespace App\Filament\Widgets;

use App\Models\CustomerOrder;
use App\Support\PanelAccess;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        return PanelAccess::isPegawai();
    }

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pesanan pelanggan terbaru')
            ->description('Lima pesanan terakhir. Buka detail untuk catat pembayaran, cetak bon, atau hubungi pelanggan.')
            ->recordUrl(null)
            ->poll('5s')
            ->query(CustomerOrder::query()->with('customer')->latest())
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('code')
                    ->label('No. pesanan')
                    ->badge()
                    ->color('primary')
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->weight('medium')
                    ->placeholder('Tanpa nama')
                    ->description(fn (CustomerOrder $record): string => $record->order_type_label),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (CustomerOrder $record): string => $record->status_label)
                    ->color(fn (CustomerOrder $record): string => match ($record->status) {
                        CustomerOrder::STATUS_PENDING => 'warning',
                        CustomerOrder::STATUS_CONFIRMED => 'info',
                        CustomerOrder::STATUS_COMPLETED => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Dicatat')
                    ->dateTime('d M Y H:i'),
            ])
            ->emptyStateHeading('Belum ada pesanan')
            ->emptyStateDescription('Saat Anda membuat pesanan baru, daftarnya akan tampil di sini.');
    }
}
