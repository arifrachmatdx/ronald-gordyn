<?php

namespace App\Filament\Widgets;

use App\Models\CustomerOrder;
use App\Models\CustomOrderReport;
use App\Models\FinishedGoodRestockReport;
use App\Models\FinishedGoodStock;
use App\Models\MaterialStock;
use App\Models\ProductionReport;
use App\Support\PanelAccess;

class PegawaiOverview extends RoleDashboardWidget
{
    public static function canView(): bool
    {
        return PanelAccess::isPegawai();
    }

    protected function getBoardTitle(): string
    {
        return 'Tugas Anda hari ini';
    }

    protected function getBoardDescription(): string
    {
        return 'Fokus pada pesanan pelanggan, penerimaan barang dari produksi, dan stok yang mulai menipis.';
    }

    protected function getBoardTip(): string
    {
        $toReceive = $this->toReceiveCount();

        if ($toReceive > 0) {
            return "Ada {$toReceive} barang siap diterima. Buka Terima Hasil Produksi, Terima Hasil Restock, atau Terima Pesanan Custom.";
        }

        $pending = CustomerOrder::query()
            ->where('status', CustomerOrder::STATUS_PENDING)
            ->count();

        if ($pending > 0) {
            return "Ada {$pending} pesanan yang masih menunggu. Lengkapi data, catat pembayaran, atau laporkan ke produksi jika custom.";
        }

        if ($this->lowStockCount() > 0) {
            return 'Stok menipis. Ajukan pembelian bahan atau restock barang jadi dari menu Restock.';
        }

        return 'Tidak ada barang menunggu penerimaan. Anda bisa mencatat pesanan baru atau mengecek stok.';
    }

    protected function getBoardCards(): array
    {
        $activeOrders = CustomerOrder::query()->active()->count();
        $pendingOrders = CustomerOrder::query()
            ->where('status', CustomerOrder::STATUS_PENDING)
            ->count();

        $receiveProduction = ProductionReport::query()
            ->where('status', ProductionReport::STATUS_PENDING)
            ->where('type', ProductionReport::TYPE_COMPLETION)
            ->count();

        $receiveRestock = FinishedGoodRestockReport::query()
            ->where('status', FinishedGoodRestockReport::STATUS_PENDING)
            ->where('type', FinishedGoodRestockReport::TYPE_COMPLETION)
            ->count();

        $receiveCustom = CustomOrderReport::query()
            ->where('status', CustomOrderReport::STATUS_IN_PROGRESS)
            ->where('work_status', CustomOrderReport::WORK_READY)
            ->count();

        $toReceive = $receiveProduction + $receiveRestock + $receiveCustom;
        $lowStock = $this->lowStockCount();

        return [
            [
                'label' => 'Pesanan sedang berjalan',
                'value' => $activeOrders,
                'meta' => $pendingOrders > 0
                    ? "{$pendingOrders} di antaranya masih menunggu tindak lanjut"
                    : 'Semua pesanan aktif sudah dalam proses',
                'tone' => $pendingOrders > 0 ? 'wait' : 'info',
            ],
            [
                'label' => 'Barang perlu diterima',
                'value' => $toReceive,
                'meta' => $toReceive > 0
                    ? "{$receiveProduction} produksi · {$receiveRestock} restock · {$receiveCustom} custom"
                    : 'Belum ada hasil yang menunggu penerimaan',
                'tone' => $toReceive > 0 ? 'wait' : 'done',
            ],
            [
                'label' => 'Hubungi Customer',
                'value' => $receiveCustom,
                'meta' => $receiveCustom > 0
                    ? 'Terima dulu, lalu hubungi pelanggan via WhatsApp'
                    : 'Tidak ada pesanan custom yang siap sekarang',
                'tone' => $receiveCustom > 0 ? 'info' : 'primary',
            ],
            [
                'label' => 'Stok menipis',
                'value' => $lowStock,
                'meta' => $lowStock > 0
                    ? 'Pertimbangkan ajukan bahan atau restock'
                    : 'Stok masih dalam batas aman',
                'tone' => $lowStock > 0 ? 'danger' : 'done',
            ],
        ];
    }

    protected function toReceiveCount(): int
    {
        return ProductionReport::query()
            ->where('status', ProductionReport::STATUS_PENDING)
            ->where('type', ProductionReport::TYPE_COMPLETION)
            ->count()
            + FinishedGoodRestockReport::query()
                ->where('status', FinishedGoodRestockReport::STATUS_PENDING)
                ->where('type', FinishedGoodRestockReport::TYPE_COMPLETION)
                ->count()
            + CustomOrderReport::query()
                ->where('status', CustomOrderReport::STATUS_IN_PROGRESS)
                ->where('work_status', CustomOrderReport::WORK_READY)
                ->count();
    }

    protected function lowStockCount(): int
    {
        return MaterialStock::query()->requiringProcurement()->count()
            + FinishedGoodStock::query()->requiringRestock()->count();
    }
}
