<?php

namespace App\Filament\Resources\FinishedGoodRestockReports\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\FinishedGoodRestock;
use App\Models\FinishedGoodRestockReport;

class FinishedGoodRestockReportStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Setujui Restock';
    }

    protected function getBoardDescription(): string
    {
        return 'Setujui pengajuan restock pegawai dan terima hasil Bagian Produksi. Pantau juga yang sudah disetujui dan sedang dikerjakan.';
    }

    protected function getBoardCards(): array
    {
        $pendingRequest = FinishedGoodRestockReport::query()
            ->needsOwnerAction()
            ->where(function ($query): void {
                $query->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
                    ->orWhereNull('type');
            })
            ->count();
        $pendingCompletion = FinishedGoodRestockReport::query()
            ->needsOwnerAction()
            ->where('type', FinishedGoodRestockReport::TYPE_COMPLETION)
            ->count();
        $awaitingProduksi = FinishedGoodRestockReport::query()
            ->where('status', FinishedGoodRestockReport::STATUS_APPROVED)
            ->where(function ($query): void {
                $query->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
                    ->orWhereNull('type');
            })
            ->whereHas(
                'finishedGoodRestock',
                fn ($query) => $query->where('status', FinishedGoodRestock::STATUS_APPROVED),
            )
            ->count();

        return [
            [
                'label' => 'Pengajuan Pegawai',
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
