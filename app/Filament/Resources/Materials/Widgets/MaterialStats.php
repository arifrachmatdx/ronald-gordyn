<?php

namespace App\Filament\Resources\Materials\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\Material;

class MaterialStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Bahan';
    }

    protected function getBoardDescription(): string
    {
        return 'Katalog bahan pembuatan gorden. Saat menambah bahan, isi juga stok & harga awal agar langsung muncul di Stok Bahan.';
    }

    protected function getBoardCards(): array
    {
        $total = Material::count();
        $active = Material::where('is_active', true)->count();
        $withStock = Material::whereHas('materialStock')->count();

        return [
            ['label' => 'Total bahan', 'value' => $total, 'meta' => 'Semua bahan terdaftar', 'tone' => 'primary'],
            ['label' => 'Aktif', 'value' => $active, 'meta' => 'Siap dipakai', 'tone' => 'done'],
            ['label' => 'Sudah punya stok', 'value' => $withStock, 'meta' => 'Ada data stok', 'tone' => 'type'],
        ];
    }
}
