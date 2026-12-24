<?php

namespace App\Filament\Resources\FinishedGoods\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\FinishedGoodStock;

class FinishedGoodStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Barang Jadi';
    }

    protected function getBoardDescription(): string
    {
        return 'Stok gorden siap jual. Bertambah otomatis setelah produksi selesai disetujui.';
    }

    protected function getBoardCards(): array
    {
        $totalItems = FinishedGoodStock::query()->count();
        $lowStock = FinishedGoodStock::query()->requiringRestock()->count();
        $totalUnits = (int) FinishedGoodStock::query()->sum('stock');
        $totalValue = FinishedGoodStock::query()->get()->sum(fn (FinishedGoodStock $stock): float => $stock->total_value);

        return [
            [
                'label' => 'Jenis barang jadi',
                'value' => $totalItems,
                'meta' => 'Produk di stok',
                'tone' => 'primary',
            ],
            [
                'label' => 'Stok menipis',
                'value' => $lowStock,
                'meta' => 'Perlu restock',
                'tone' => $lowStock > 0 ? 'danger' : 'done',
            ],
            [
                'label' => 'Total unit',
                'value' => number_format($totalUnits, 0, ',', '.'),
                'meta' => 'Rp ' . number_format($totalValue, 0, ',', '.'),
                'tone' => 'done',
            ],
        ];
    }
}
