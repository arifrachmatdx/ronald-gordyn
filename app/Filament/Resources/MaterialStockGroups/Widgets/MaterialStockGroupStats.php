<?php

namespace App\Filament\Resources\MaterialStockGroups\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\MaterialCategory;
use App\Models\MaterialStock;
use App\Models\MaterialSubCategory;

class MaterialStockGroupStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Stok Bahan';
    }

    protected function getBoardDescription(): string
    {
        return 'Alur: <b>Kategori</b> → <b>Sub-kategori</b> → <b>Data bahan & stok</b>. Jika menipis, ajukan dari menu <b>Ajukan Bahan</b>.';
    }

    protected function getBoardCards(): array
    {
        $categories = MaterialCategory::query()->whereHas('materialStocks')->count();
        $groups = MaterialSubCategory::query()->whereHas('materialStocks')->count();
        $total = MaterialStock::count();
        $lowStock = MaterialStock::whereColumn('stock', '<=', 'minimum_stock')->count();
        $stockValue = (float) (MaterialStock::selectRaw('SUM(stock * purchase_price) as total')->value('total') ?? 0);

        return [
            ['label' => 'Kategori', 'value' => $categories, 'meta' => 'Dengan stok', 'tone' => 'primary'],
            ['label' => 'Sub-kategori', 'value' => $groups, 'meta' => 'Kelompok varian', 'tone' => 'type'],
            ['label' => 'Varian berstok', 'value' => $total, 'meta' => 'SKU / bahan', 'tone' => 'type'],
            ['label' => 'Stok menipis', 'value' => $lowStock, 'meta' => 'Perlu diajukan', 'tone' => 'danger'],
            ['label' => 'Nilai stok', 'value' => 'Rp ' . number_format($stockValue, 0, ',', '.'), 'meta' => 'Berdasarkan harga beli', 'tone' => 'done'],
        ];
    }
}
