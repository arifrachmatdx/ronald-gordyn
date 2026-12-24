<?php

namespace App\Filament\Resources\ProductionReports\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\ProductionReport;

class ProductionReportHistoryStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Riwayat Persetujuan Produksi';
    }

    protected function getBoardDescription(): string
    {
        return 'Ringkasan laporan produksi yang sudah direview: disetujui dan ditolak.';
    }

    protected function getBoardCards(): array
    {
        $approved = ProductionReport::query()
            ->where('status', ProductionReport::STATUS_APPROVED)
            ->count();

        $rejected = ProductionReport::query()
            ->where('status', ProductionReport::STATUS_REJECTED)
            ->count();

        return [
            [
                'label' => 'Disetujui',
                'value' => $approved,
                'meta' => 'Laporan yang lolos review',
                'tone' => 'done',
            ],
            [
                'label' => 'Ditolak',
                'value' => $rejected,
                'meta' => 'Laporan yang perlu diajukan ulang',
                'tone' => 'danger',
            ],
        ];
    }
}
