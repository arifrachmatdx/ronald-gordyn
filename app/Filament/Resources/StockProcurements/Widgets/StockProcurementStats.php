<?php

namespace App\Filament\Resources\StockProcurements\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\StockProcurement;
use App\Support\PanelAccess;

class StockProcurementStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return PanelAccess::isOwnerOrSuperAdmin()
            ? 'Proses Pengadaan Bahan'
            : 'Ajukan Bahan';
    }

    protected function getBoardDescription(): string
    {
        return PanelAccess::isOwnerOrSuperAdmin()
            ? 'Pantau pengadaan bahan yang masih berjalan: menunggu, sedang dipesan, dan stok habis.'
            : 'Ajukan pembelian bahan yang kurang. Lihat status menunggu, sedang dipesan, dan prioritas <b>stok habis</b>.';
    }

    protected function getBoardCards(): array
    {
        $pending = StockProcurement::query()
            ->active()
            ->where('status', StockProcurement::STATUS_PENDING)
            ->count();

        $ordering = StockProcurement::query()
            ->active()
            ->where('status', StockProcurement::STATUS_PROCESSING)
            ->count();

        $urgent = StockProcurement::query()
            ->active()
            ->where('stock_condition', StockProcurement::CONDITION_OUT_OF_STOCK)
            ->count();

        return [
            [
                'label' => 'Menunggu',
                'value' => $pending,
                'meta' => 'Belum diajukan / menunggu persetujuan',
                'tone' => 'wait',
            ],
            [
                'label' => 'Sedang Dipesan',
                'value' => $ordering,
                'meta' => 'Menunggu barang datang',
                'tone' => 'info',
            ],
            [
                'label' => 'Stok Habis',
                'value' => $urgent,
                'meta' => 'Prioritas tinggi',
                'tone' => 'danger',
            ],
        ];
    }
}
