<?php

namespace App\Filament\Resources\Customers\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\Customer;

class CustomerStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Pelanggan';
    }

    protected function getBoardDescription(): string
    {
        return 'Data kontak pelanggan untuk pesanan gorden.';
    }

    protected function getBoardCards(): array
    {
        $newThisMonth = Customer::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        return [
            ['label' => 'Total pelanggan', 'value' => Customer::count(), 'meta' => 'Semua terdaftar', 'tone' => 'primary'],
            ['label' => 'Aktif', 'value' => Customer::where('is_active', true)->count(), 'meta' => 'Siap dipilih di pesanan', 'tone' => 'done'],
            ['label' => 'Baru bulan ini', 'value' => $newThisMonth, 'meta' => now()->translatedFormat('F Y'), 'tone' => 'type'],
        ];
    }
}
