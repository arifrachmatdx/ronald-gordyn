<?php

namespace App\Filament\Resources\FinishedGoodRestockReports\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\FinishedGoodRestockReport;

class FinishedGoodRestockReportHistoryStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Riwayat Persetujuan Restock';
    }

    protected function getBoardDescription(): string
    {
        return 'Ringkasan laporan restock yang sudah direview: disetujui dan ditolak.';
    }

    protected function getBoardCards(): array
    {
        $approved = FinishedGoodRestockReport::query()->where('status', FinishedGoodRestockReport::STATUS_APPROVED)->count();
        $rejected = FinishedGoodRestockReport::query()->where('status', FinishedGoodRestockReport::STATUS_REJECTED)->count();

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
