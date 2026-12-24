<?php

namespace App\Filament\Resources\Productions\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\Production;

class ProductionHistoryStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Riwayat Produksi';
    }

    protected function getBoardDescription(): string
    {
        return 'Ringkasan produksi yang sudah selesai: hari ini, total selesai, dan akumulasi unit barang jadi.';
    }

    protected function getBoardCards(): array
    {
        $completed = Production::query()
            ->where('status', Production::STATUS_COMPLETED)
            ->count();

        $totalUnits = Production::query()
            ->where('status', Production::STATUS_COMPLETED)
            ->sum('quantity');

        $today = Production::query()
            ->where('status', Production::STATUS_COMPLETED)
            ->whereDate('produced_at', today())
            ->count();

        return [
            [
                'label' => 'Selesai Hari Ini',
                'value' => $today,
                'meta' => today()->translatedFormat('d F Y'),
                'tone' => 'primary',
            ],
            [
                'label' => 'Total Selesai',
                'value' => $completed,
                'meta' => 'Semua produksi selesai',
                'tone' => 'done',
            ],
            [
                'label' => 'Unit Barang Jadi',
                'value' => $totalUnits,
                'meta' => 'Akumulasi unit selesai',
                'tone' => 'info',
            ],
        ];
    }
}
