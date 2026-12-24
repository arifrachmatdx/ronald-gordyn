<?php

namespace App\Filament\Resources\MaterialStocks\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\MaterialStock;

class MaterialStockStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Stok Bahan';
    }

    protected function getBoardDescription(): string
    {
        return 'Pantau jumlah bahan. Jika menipis, ajukan pengadaan dari menu <b>Ajukan Bahan</b>.';
    }

    protected function getBoardCards(): array
    {
        $total = MaterialStock::count();
        $lowStock = MaterialStock::whereColumn('stock', '<=', 'minimum_stock')->count();
        $stockValue = (float) (MaterialStock::selectRaw('SUM(stock * purchase_price) as total')->value('total') ?? 0);
        $totalUnits = (int) MaterialStock::sum('stock');

        return [
            ['label' => 'Bahan berstok', 'value' => $total, 'meta' => 'Data stok terisi', 'tone' => 'primary'],
            ['label' => 'Total unit', 'value' => number_format($totalUnits, 0, ',', '.'), 'meta' => 'Jumlah seluruh stok', 'tone' => 'type'],
            ['label' => 'Stok menipis', 'value' => $lowStock, 'meta' => 'Perlu diajukan', 'tone' => 'danger'],
            ['label' => 'Nilai stok', 'value' => 'Rp ' . number_format($stockValue, 0, ',', '.'), 'meta' => 'Berdasarkan harga beli', 'tone' => 'done'],
        ];
    }
}
