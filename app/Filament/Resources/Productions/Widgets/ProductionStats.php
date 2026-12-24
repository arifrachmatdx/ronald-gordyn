<?php

namespace App\Filament\Resources\Productions\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\Production;
use App\Support\PanelAccess;

class ProductionStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return PanelAccess::isBagianProduksi()
            ? 'Antrian Produksi'
            : 'Ajukan Produksi';
    }

    protected function getBoardDescription(): string
    {
        if (PanelAccess::isBagianProduksi()) {
            return 'Dapur produksi: baca resep bahan, konfirmasi tugas, kerjakan tahap potong → jahit → finishing, lalu tandai <b>siap</b>.';
        }

        return 'Ajukan produksi pesanan custom. Pantau yang menunggu Bagian Produksi, sedang dikerjakan, dan menunggu penerimaan.';
    }

    protected function getBoardCards(): array
    {
        if (PanelAccess::isBagianProduksi()) {
            $waitingConfirm = Production::query()
                ->warehouseQueue()
                ->where('status', Production::STATUS_APPROVED)
                ->whereNull('confirmed_by')
                ->count();
            $inProgress = Production::query()
                ->where('status', Production::STATUS_IN_PROGRESS)
                ->count();
            $ready = Production::query()
                ->warehouseQueue()
                ->where('work_status', Production::WORK_READY)
                ->count();

            return [
                [
                    'label' => 'Menunggu Konfirmasi',
                    'value' => $waitingConfirm,
                    'meta' => 'Perlu dikonfirmasi Bagian Produksi',
                    'tone' => 'wait',
                ],
                [
                    'label' => 'Sedang Dikerjakan',
                    'value' => $inProgress,
                    'meta' => 'Sedang diproses',
                    'tone' => 'info',
                ],
                [
                    'label' => 'Selesai (Menunggu Pegawai)',
                    'value' => $ready,
                    'meta' => 'Siap dilanjutkan',
                    'tone' => 'done',
                ],
            ];
        }

        $waitingProduksi = Production::query()->ownerTracked()->where('status', Production::STATUS_APPROVED)->count();
        $inProgress = Production::query()->ownerTracked()->where('status', Production::STATUS_IN_PROGRESS)->count();
        $awaitingAcceptance = Production::query()
            ->where('status', Production::STATUS_IN_PROGRESS)
            ->where('work_status', Production::WORK_READY)
            ->whereHas('pendingCompletionReport')
            ->count();

        return [
            [
                'label' => 'Menunggu Produksi',
                'value' => $waitingProduksi,
                'meta' => 'Sudah disetujui, menunggu Bagian Produksi',
                'tone' => 'wait',
            ],
            [
                'label' => 'Dikerjakan Produksi',
                'value' => $inProgress,
                'meta' => 'Sedang diproses Bagian Produksi',
                'tone' => 'info',
            ],
            [
                'label' => 'Menunggu Penerimaan',
                'value' => $awaitingAcceptance,
                'meta' => 'Hasil siap diterima',
                'tone' => 'done',
            ],
        ];
    }
}
