<?php

namespace App\Filament\Resources\ProcurementReports\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\ProcurementReport;

class ProcurementReportHistoryStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Riwayat Persetujuan Pembelian';
    }

    protected function getBoardDescription(): string
    {
        return 'Ringkasan laporan pembelian yang sudah direview: disetujui, ditolak, dan yang direview bulan ini.';
    }

    protected function getBoardCards(): array
    {
        $approved = ProcurementReport::query()
            ->history()
            ->where('status', ProcurementReport::STATUS_APPROVED)
            ->count();

        $rejected = ProcurementReport::query()
            ->history()
            ->where('status', ProcurementReport::STATUS_REJECTED)
            ->count();

        $reviewedThisMonth = ProcurementReport::query()
            ->history()
            ->whereMonth('reviewed_at', now()->month)
            ->whereYear('reviewed_at', now()->year)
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
            [
                'label' => 'Direview Bulan Ini',
                'value' => $reviewedThisMonth,
                'meta' => now()->translatedFormat('F Y'),
                'tone' => 'primary',
            ],
        ];
    }
}
