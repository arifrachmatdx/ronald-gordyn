<?php

namespace App\Filament\Widgets;

use App\Models\Production;
use App\Support\PanelAccess;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ProduksiWorkQueue extends TableWidget
{
    protected static ?int $sort = -1;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelAccess::isBagianProduksi();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Daftar pekerjaan produksi')
            ->description('Urutan kerja barang jadi. Konfirmasi yang baru masuk, lalu perbarui tahap pengerjaan sampai selesai.')
            ->poll('5s')
            ->query(
                Production::query()
                    ->warehouseQueue()
                    ->with(['finishedGoodStock'])
                    ->latest('updated_at')
            )
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('product_name')
                    ->label('Barang jadi')
                    ->weight('medium')
                    ->description(fn (Production $record): string => 'Jumlah: ' . $record->quantity . ' unit'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Production $record): string => $record->status_label)
                    ->color(fn (Production $record): string => match ($record->status) {
                        Production::STATUS_APPROVED => 'warning',
                        Production::STATUS_IN_PROGRESS => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('work_status')
                    ->label('Tahap pengerjaan')
                    ->badge()
                    ->formatStateUsing(fn (Production $record): string => $record->work_status_label)
                    ->color(fn (Production $record): string => match ($record->work_status) {
                        Production::WORK_READY => 'success',
                        Production::WORK_CUTTING,
                        Production::WORK_SEWING,
                        Production::WORK_FINISHING => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y H:i'),
            ])
            ->emptyStateHeading('Belum ada pekerjaan produksi')
            ->emptyStateDescription('Saat Owner mengajukan produksi baru, daftarnya akan muncul di sini untuk dikonfirmasi dan dikerjakan.');
    }
}
