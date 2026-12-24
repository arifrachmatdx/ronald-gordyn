<?php

namespace App\Filament\Resources\ProductionReports\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\Production;
use App\Models\ProductionReport;

class ProductionReportStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Setujui Produksi';
    }

    protected function getBoardDescription(): string
    {
        return 'Setujui pengajuan produksi dan terima hasil Bagian Produksi. Pantau juga yang sudah disetujui dan sedang dikerjakan.';
    }

    protected function getBoardCards(): array
    {
        $pendingRequest = ProductionReport::query()
            ->needsOwnerAction()
            ->where(function ($query): void {
                $query->where('type', ProductionReport::TYPE_REQUEST)
                    ->orWhereNull('type');
            })
            ->count();
        $pendingCompletion = ProductionReport::query()
            ->needsOwnerAction()
            ->where('type', ProductionReport::TYPE_COMPLETION)
            ->count();
        $awaitingProduksi = ProductionReport::query()
            ->where('status', ProductionReport::STATUS_APPROVED)
            ->where(function ($query): void {
                $query->where('type', ProductionReport::TYPE_REQUEST)
                    ->orWhereNull('type');
            })
            ->whereHas(
                'production',
                fn ($query) => $query->where('status', Production::STATUS_APPROVED),
            )
            ->count();

        return [
            [
                'label' => 'Pengajuan Produksi',
                'value' => $pendingRequest,
                'meta' => 'Menunggu persetujuan pemilik',
                'tone' => 'wait',
            ],
            [
                'label' => 'Hasil Produksi',
                'value' => $pendingCompletion,
                'meta' => 'Menunggu penerimaan stok',
                'tone' => 'info',
            ],
            [
                'label' => 'Sedang di Produksi',
                'value' => $awaitingProduksi,
                'meta' => 'Sudah disetujui, dikerjakan Bagian Produksi',
                'tone' => 'done',
            ],
        ];
    }
}
