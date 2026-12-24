<?php

namespace App\Filament\Resources\Units\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\Unit;

class UnitStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Satuan';
    }

    protected function getBoardDescription(): string
    {
        return 'Satuan hitung bahan, misalnya Meter (m), Pcs, atau Roll.';
    }

    protected function getBoardCards(): array
    {
        return [
            ['label' => 'Total satuan', 'value' => Unit::count(), 'meta' => 'Semua satuan', 'tone' => 'primary'],
            ['label' => 'Aktif', 'value' => Unit::where('is_active', true)->count(), 'meta' => 'Siap dipakai', 'tone' => 'done'],
            ['label' => 'Tidak aktif', 'value' => Unit::where('is_active', false)->count(), 'meta' => 'Disembunyikan', 'tone' => 'wait'],
        ];
    }
}
