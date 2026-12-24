<?php

namespace App\Filament\Resources\CustomOrderReports\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\CustomOrderReport;
use App\Support\PanelAccess;

class CustomOrderReportStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Pesanan Custom';
    }

    protected function getBoardDescription(): string
    {
        if (PanelAccess::isBagianProduksi()) {
            return 'Dapur pesanan custom: baca resep per jendela & bahan, lalu kerjakan tahap potong → jahit → finishing.';
        }

        return 'Antrian pesanan custom dari pelanggan. Kerjakan dan perbarui status sampai siap.';
    }

    protected function getBoardCards(): array
    {
        $active = CustomOrderReport::query()->active()->count();
        $history = CustomOrderReport::query()->history()->count();

        return [
            [
                'label' => 'Sedang aktif',
                'value' => $active,
                'meta' => 'Perlu dikerjakan',
                'tone' => 'wait',
            ],
            [
                'label' => 'Riwayat',
                'value' => $history,
                'meta' => 'Sudah selesai / ditutup',
                'tone' => 'done',
            ],
        ];
    }
}
