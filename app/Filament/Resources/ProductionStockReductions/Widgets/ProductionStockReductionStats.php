<?php

namespace App\Filament\Resources\ProductionStockReductions\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\ProductionStockReduction;

class ProductionStockReductionStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Riwayat Pengurangan Stok';
    }

    protected function getBoardDescription(): string
    {
        return 'Catatan bahan yang berkurang karena dipakai produksi.';
    }

    protected function getBoardCards(): array
    {
        $today = ProductionStockReduction::query()->whereDate('reduced_at', today())->count();
        $todayQuantity = ProductionStockReduction::query()->whereDate('reduced_at', today())->sum('quantity_reduced');
        $total = ProductionStockReduction::query()->count();

        return [
            [
                'label' => 'Hari ini',
                'value' => $today,
                'meta' => "Total unit bahan: {$todayQuantity}",
                'tone' => 'primary',
            ],
            [
                'label' => 'Total catatan',
                'value' => $total,
                'meta' => 'Semua pengurangan produksi',
                'tone' => 'danger',
            ],
        ];
    }
}
