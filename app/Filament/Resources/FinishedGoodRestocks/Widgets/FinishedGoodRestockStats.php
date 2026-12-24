<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\FinishedGoodRestock;
use App\Support\PanelAccess;

class FinishedGoodRestockStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        if (PanelAccess::isBagianProduksi()) {
            return 'Antrian Restock';
        }

        return PanelAccess::isOwnerOrSuperAdmin()
            ? 'Data Restock'
            : 'Ajukan Restock';
    }

    protected function getBoardDescription(): string
    {
        if (PanelAccess::isBagianProduksi()) {
            return 'Dapur restock barang jadi: baca resep target unit, konfirmasi, kerjakan tahap, lalu tandai <b>siap</b>.';
        }

        if (PanelAccess::isOwnerOrSuperAdmin()) {
            return 'Pantau restock yang menunggu Bagian Produksi, sedang dikerjakan, dan menunggu penerimaan stok.';
        }

        return 'Ajukan restock barang jadi. Lengkapi laporan, tunggu persetujuan, lalu pantau yang masih dalam proses.';
    }

    protected function getBoardCards(): array
    {
        if (PanelAccess::isBagianProduksi()) {
            $waitingConfirm = FinishedGoodRestock::query()
                ->warehouseQueue()
                ->where('status', FinishedGoodRestock::STATUS_APPROVED)
                ->whereNull('confirmed_by')
                ->count();
            $inProgress = FinishedGoodRestock::query()
                ->where('status', FinishedGoodRestock::STATUS_IN_PROGRESS)
                ->count();
            $ready = FinishedGoodRestock::query()
                ->warehouseQueue()
                ->where('work_status', FinishedGoodRestock::WORK_READY)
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

        if (PanelAccess::isOwnerOrSuperAdmin()) {
            $waitingProduksi = FinishedGoodRestock::query()->ownerTracked()->where('status', FinishedGoodRestock::STATUS_APPROVED)->count();
            $inProgress = FinishedGoodRestock::query()->ownerTracked()->where('status', FinishedGoodRestock::STATUS_IN_PROGRESS)->count();
            $awaitingAcceptance = FinishedGoodRestock::query()
                ->where('status', FinishedGoodRestock::STATUS_IN_PROGRESS)
                ->where('work_status', FinishedGoodRestock::WORK_READY)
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

        $needsReport = FinishedGoodRestock::query()->active()->pendingWithoutReport()->count();
        $awaitingApproval = FinishedGoodRestock::query()->active()->pendingWithReport()->count();
        $inPipeline = FinishedGoodRestock::query()
            ->active()
            ->whereIn('status', [
                FinishedGoodRestock::STATUS_APPROVED,
                FinishedGoodRestock::STATUS_IN_PROGRESS,
            ])
            ->count();

        return [
            [
                'label' => 'Perlu Ajukan Laporan',
                'value' => $needsReport,
                'meta' => 'Lengkapi laporan dulu',
                'tone' => 'danger',
            ],
            [
                'label' => 'Menunggu Persetujuan',
                'value' => $awaitingApproval,
                'meta' => 'Menunggu review pemilik',
                'tone' => 'wait',
            ],
            [
                'label' => 'Dalam Proses',
                'value' => $inPipeline,
                'meta' => 'Sudah disetujui / dikerjakan',
                'tone' => 'info',
            ],
        ];
    }
}
