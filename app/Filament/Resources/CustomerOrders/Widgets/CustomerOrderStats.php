<?php

namespace App\Filament\Resources\CustomerOrders\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\CustomerOrder;

class CustomerOrderStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Pesanan Pelanggan';
    }

    protected function getBoardDescription(): string
    {
        return 'Catat pesanan gorden, terima pembayaran, dan pantau status sampai selesai. Klik <b>Buat Pesanan</b> untuk mulai.';
    }

    protected function getBoardCards(): array
    {
        $pending = CustomerOrder::query()->where('status', CustomerOrder::STATUS_PENDING)->count();
        $active = CustomerOrder::query()->active()->count();
        $completed = CustomerOrder::query()->where('status', CustomerOrder::STATUS_COMPLETED)->count();
        $revenue = (float) CustomerOrder::query()
            ->where('status', CustomerOrder::STATUS_COMPLETED)
            ->sum('total_amount');
        $custom = CustomerOrder::query()->where('order_type', CustomerOrder::TYPE_CUSTOM)->count();
        $ready = CustomerOrder::query()->where('order_type', CustomerOrder::TYPE_READY_MADE)->count();

        return [
            [
                'label' => 'Menunggu',
                'value' => $pending,
                'meta' => "{$active} pesanan masih berjalan",
                'tone' => 'wait',
            ],
            [
                'label' => 'Selesai',
                'value' => $completed,
                'meta' => 'Rp ' . number_format($revenue, 0, ',', '.') . ' total nilai',
                'tone' => 'done',
            ],
            [
                'label' => 'Jenis pesanan',
                'value' => $custom,
                'meta' => "custom · {$ready} barang jadi",
                'tone' => 'type',
            ],
        ];
    }
}
