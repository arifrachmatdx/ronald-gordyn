<?php

namespace App\Filament\Resources\Suppliers\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\Supplier;

class SupplierStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Supplier';
    }

    protected function getBoardDescription(): string
    {
        return 'Pemasok bahan. Dipakai saat proses pengadaan.';
    }

    protected function getBoardCards(): array
    {
        return [
            ['label' => 'Total supplier', 'value' => Supplier::count(), 'meta' => 'Pemasok terdaftar', 'tone' => 'primary'],
            ['label' => 'Aktif', 'value' => Supplier::where('is_active', true)->count(), 'meta' => 'Siap dipilih pengadaan', 'tone' => 'done'],
        ];
    }
}
