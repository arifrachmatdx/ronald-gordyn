<?php

namespace App\Filament\Resources\StockProcurements\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\StockProcurement;

class StockProcurementHistoryStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Riwayat Pengadaan Bahan';
    }

    protected function getBoardDescription(): string
    {
        return 'Ringkasan pengadaan yang sudah selesai: diterima, dibatalkan, dan yang masuk bulan ini.';
    }

    protected function getBoardCards(): array
    {
        $received = StockProcurement::query()
            ->history()
            ->where('status', StockProcurement::STATUS_RECEIVED)
            ->count();

        $cancelled = StockProcurement::query()
            ->history()
            ->where('status', StockProcurement::STATUS_CANCELLED)
            ->count();

        $receivedThisMonth = StockProcurement::query()
            ->history()
            ->where('status', StockProcurement::STATUS_RECEIVED)
            ->whereMonth('received_at', now()->month)
            ->whereYear('received_at', now()->year)
            ->count();

        return [
            [
                'label' => 'Diterima',
                'value' => $received,
                'meta' => 'Pengadaan selesai & stok ditambah',
                'tone' => 'done',
            ],
            [
                'label' => 'Dibatalkan',
                'value' => $cancelled,
                'meta' => 'Dibatalkan otomatis / manual',
                'tone' => 'type',
            ],
            [
                'label' => 'Diterima Bulan Ini',
                'value' => $receivedThisMonth,
                'meta' => now()->translatedFormat('F Y'),
                'tone' => 'primary',
            ],
        ];
    }
}
