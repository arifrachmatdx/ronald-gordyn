<?php

namespace App\Filament\Widgets;

use App\Models\CustomOrderReport;
use App\Models\FinishedGoodRestockReport;
use App\Models\ProductionReport;
use App\Support\PanelAccess;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PegawaiReceiveQueue extends TableWidget
{
    protected static ?int $sort = -1;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelAccess::isPegawai();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Hasil produksi siap diterima')
            ->description('Barang jadi yang sudah selesai dikerjakan. Terima untuk menambah stok. Cek juga menu restock dan pesanan custom.')
            ->poll('5s')
            ->query(
                ProductionReport::query()
                    ->where('status', ProductionReport::STATUS_PENDING)
                    ->where('type', ProductionReport::TYPE_COMPLETION)
                    ->with(['production'])
                    ->latest()
            )
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('code')
                    ->label('No. laporan')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('production.product_name')
                    ->label('Barang jadi')
                    ->weight('medium')
                    ->placeholder('—')
                    ->description(fn (ProductionReport $record): ?string => $record->production
                        ? 'Jumlah: ' . $record->production->quantity . ' unit'
                        : null),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (): string => 'Hasil produksi')
                    ->color('info'),
                TextColumn::make('created_at')
                    ->label('Selesai dikerjakan')
                    ->dateTime('d M Y H:i'),
            ])
            ->emptyStateHeading('Tidak ada hasil produksi menunggu')
            ->emptyStateDescription($this->emptyStateHint());
    }

    protected function emptyStateHint(): string
    {
        $restock = FinishedGoodRestockReport::query()
            ->where('status', FinishedGoodRestockReport::STATUS_PENDING)
            ->where('type', FinishedGoodRestockReport::TYPE_COMPLETION)
            ->count();

        $custom = CustomOrderReport::query()
            ->where('status', CustomOrderReport::STATUS_IN_PROGRESS)
            ->where('work_status', CustomOrderReport::WORK_READY)
            ->count();

        if ($restock === 0 && $custom === 0) {
            return 'Semua penerimaan sudah selesai. Anda bisa kembali ke pesanan pelanggan atau cek stok.';
        }

        $parts = [];

        if ($restock > 0) {
            $parts[] = "{$restock} hasil restock";
        }

        if ($custom > 0) {
            $parts[] = "{$custom} pesanan custom";
        }

        return 'Masih ada ' . implode(' dan ', $parts) . ' siap diterima di menu terkait.';
    }
}
