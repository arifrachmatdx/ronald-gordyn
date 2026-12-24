<?php

namespace App\Filament\Widgets;

use App\Models\CustomOrderReport;
use App\Models\FinishedGoodRestock;
use App\Models\Production;
use App\Support\PanelAccess;

class ProduksiOverview extends RoleDashboardWidget
{
    public static function canView(): bool
    {
        return PanelAccess::isBagianProduksi();
    }

    protected function getBoardTitle(): string
    {
        return 'Antrian kerja Anda';
    }

    protected function getBoardDescription(): string
    {
        return 'Lihat pekerjaan yang menunggu konfirmasi, yang sedang dikerjakan, dan yang sudah selesai untuk diserahkan ke Pegawai.';
    }

    protected function getBoardTip(): string
    {
        $waiting = Production::query()
            ->warehouseQueue()
            ->where('status', Production::STATUS_APPROVED)
            ->whereNull('confirmed_by')
            ->count();

        $customPending = CustomOrderReport::query()
            ->where('status', CustomOrderReport::STATUS_PENDING)
            ->count();

        if ($waiting > 0) {
            return "Ada {$waiting} produksi baru. Buka Antrian Produksi, konfirmasi tugas, lalu mulai pengerjaan.";
        }

        if ($customPending > 0) {
            return "Ada {$customPending} pesanan custom menunggu. Buka Pesanan Custom untuk konfirmasi atau mulai kerja.";
        }

        $inProgress = Production::query()
            ->where('status', Production::STATUS_IN_PROGRESS)
            ->where('work_status', '!=', Production::WORK_READY)
            ->count();

        if ($inProgress > 0) {
            return 'Ada pekerjaan yang sedang berjalan. Perbarui status (pemotongan → penjahitan → finishing) sampai selesai.';
        }

        return 'Antrian kosong untuk saat ini. Cek kembali nanti jika Owner atau Pegawai mengirim pekerjaan baru.';
    }

    protected function getBoardCards(): array
    {
        $waitingConfirm = Production::query()
            ->warehouseQueue()
            ->where('status', Production::STATUS_APPROVED)
            ->whereNull('confirmed_by')
            ->count();

        $inProgress = Production::query()
            ->where('status', Production::STATUS_IN_PROGRESS)
            ->where('work_status', '!=', Production::WORK_READY)
            ->count();

        $customPending = CustomOrderReport::query()
            ->where('status', CustomOrderReport::STATUS_PENDING)
            ->count();

        $customWorking = CustomOrderReport::query()
            ->whereIn('status', [
                CustomOrderReport::STATUS_CONFIRMED,
                CustomOrderReport::STATUS_IN_PROGRESS,
            ])
            ->where(function ($query): void {
                $query->whereNull('work_status')
                    ->orWhere('work_status', '!=', CustomOrderReport::WORK_READY);
            })
            ->count();

        $restockQueue = FinishedGoodRestock::query()
            ->warehouseQueue()
            ->count();

        $readyForPegawai = Production::query()
            ->where('work_status', Production::WORK_READY)
            ->where('status', Production::STATUS_IN_PROGRESS)
            ->count()
            + CustomOrderReport::query()
                ->where('status', CustomOrderReport::STATUS_IN_PROGRESS)
                ->where('work_status', CustomOrderReport::WORK_READY)
                ->count();

        return [
            [
                'label' => 'Produksi menunggu konfirmasi',
                'value' => $waitingConfirm,
                'meta' => $waitingConfirm > 0
                    ? 'Konfirmasi dulu sebelum mulai mengerjakan'
                    : 'Tidak ada produksi baru yang menunggu',
                'tone' => $waitingConfirm > 0 ? 'wait' : 'done',
            ],
            [
                'label' => 'Sedang dikerjakan',
                'value' => $inProgress + $customWorking,
                'meta' => ($inProgress + $customWorking) > 0
                    ? "{$inProgress} produksi barang jadi · {$customWorking} pesanan custom"
                    : 'Belum ada pekerjaan aktif',
                'tone' => ($inProgress + $customWorking) > 0 ? 'info' : 'primary',
            ],
            [
                'label' => 'Pesanan custom baru',
                'value' => $customPending,
                'meta' => $customPending > 0
                    ? 'Perlu dikonfirmasi atau ditolak'
                    : 'Tidak ada laporan custom baru',
                'tone' => $customPending > 0 ? 'wait' : 'done',
            ],
            [
                'label' => 'Antrian restock',
                'value' => $restockQueue,
                'meta' => $readyForPegawai > 0
                    ? "{$readyForPegawai} pekerjaan sudah selesai, menunggu Pegawai menerima"
                    : ($restockQueue > 0
                        ? 'Ada restock yang perlu dikerjakan'
                        : 'Antrian restock kosong'),
                'tone' => $restockQueue > 0 ? 'info' : 'primary',
            ],
        ];
    }
}
