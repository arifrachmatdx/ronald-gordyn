<?php

namespace App\Filament\Resources\ProcurementReports\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\ProcurementReport;
use App\Models\StockProcurement;

class ProcurementReportStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Setujui Pembelian';
    }

    protected function getBoardDescription(): string
    {
        return 'Setujui atau tolak pengajuan pembelian bahan. Setelah disetujui, pantau yang belum dipesan lewat <b>WhatsApp</b>.';
    }

    protected function getBoardCards(): array
    {
        $pending = ProcurementReport::query()
            ->where('status', ProcurementReport::STATUS_PENDING)
            ->count();

        $awaitingWhatsApp = ProcurementReport::query()
            ->where('status', ProcurementReport::STATUS_APPROVED)
            ->whereHas(
                'stockProcurement',
                fn ($query) => $query->where('status', StockProcurement::STATUS_APPROVED),
            )
            ->count();

        return [
            [
                'label' => 'Menunggu Persetujuan',
                'value' => $pending,
                'meta' => 'Perlu disetujui atau ditolak',
                'tone' => 'wait',
            ],
            [
                'label' => 'Menunggu WhatsApp',
                'value' => $awaitingWhatsApp,
                'meta' => 'Sudah disetujui, belum dipesan',
                'tone' => 'done',
            ],
        ];
    }
}
