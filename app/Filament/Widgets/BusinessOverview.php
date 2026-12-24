<?php

namespace App\Filament\Widgets;

use App\Models\CustomerOrder;
use App\Models\FinishedGoodRestockReport;
use App\Models\FinishedGoodStock;
use App\Models\MaterialStock;
use App\Models\ProcurementReport;
use App\Models\Production;
use App\Support\PanelAccess;

class BusinessOverview extends RoleDashboardWidget
{
    public static function canView(): bool
    {
        return PanelAccess::isOwnerOrSuperAdmin();
    }

    protected function getBoardTitle(): string
    {
        return 'Yang perlu Anda pantau';
    }

    protected function getBoardDescription(): string
    {
        return 'Angka di bawah membantu Anda memutuskan apa yang perlu disetujui, dicek omzetnya, atau dipantau dari sisi stok dan produksi.';
    }

    protected function getBoardTip(): string
    {
        $pending = $this->pendingApprovalsCount();

        if ($pending > 0) {
            return "Ada {$pending} laporan menunggu keputusan. Buka menu Persetujuan untuk menyetujui atau menolak.";
        }

        $low = $this->lowStockCount();

        if ($low > 0) {
            return 'Stok mulai menipis di sistem. Minta Pegawai mengajukan pembelian bahan atau restock, lalu setujui di menu Persetujuan.';
        }

        return 'Tidak ada persetujuan tertunda. Anda bisa mengecek Omzet atau mengajukan produksi barang jadi baru.';
    }

    protected function getBoardCards(): array
    {
        $pendingApprovals = $this->pendingApprovalsCount();

        $monthlyRevenue = (float) CustomerOrder::query()
            ->where('status', CustomerOrder::STATUS_COMPLETED)
            ->whereMonth('completed_at', now()->month)
            ->whereYear('completed_at', now()->year)
            ->sum('amount_paid');

        $activeProduction = Production::query()->active()->count();
        $lowStock = $this->lowStockCount();
        $lowMaterials = MaterialStock::query()->requiringProcurement()->count();
        $lowFinished = FinishedGoodStock::query()->requiringRestock()->count();

        return [
            [
                'label' => 'Menunggu persetujuan',
                'value' => $pendingApprovals,
                'meta' => $pendingApprovals > 0
                    ? 'Pembelian bahan atau pengajuan restock perlu keputusan Anda'
                    : 'Semua pengajuan sudah ditindaklanjuti',
                'tone' => $pendingApprovals > 0 ? 'wait' : 'done',
            ],
            [
                'label' => 'Pendapatan bulan ini',
                'value' => 'Rp ' . number_format($monthlyRevenue, 0, ',', '.'),
                'meta' => 'Dari pesanan yang sudah selesai dibayar',
                'tone' => 'success',
            ],
            [
                'label' => 'Produksi berjalan',
                'value' => $activeProduction,
                'meta' => $activeProduction > 0
                    ? 'Sedang dikerjakan Bagian Produksi'
                    : 'Belum ada produksi aktif saat ini',
                'tone' => $activeProduction > 0 ? 'info' : 'primary',
            ],
            [
                'label' => 'Stok perlu perhatian',
                'value' => $lowStock,
                'meta' => $lowStock > 0
                    ? "{$lowMaterials} bahan dan {$lowFinished} barang jadi di bawah batas minimum"
                    : 'Stok bahan dan barang jadi masih aman',
                'tone' => $lowStock > 0 ? 'danger' : 'done',
            ],
        ];
    }

    protected function pendingApprovalsCount(): int
    {
        return ProcurementReport::query()
            ->where('status', ProcurementReport::STATUS_PENDING)
            ->count()
            + FinishedGoodRestockReport::query()
                ->where('status', FinishedGoodRestockReport::STATUS_PENDING)
                ->where(function ($query): void {
                    $query->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
                        ->orWhereNull('type');
                })
                ->count();
    }

    protected function lowStockCount(): int
    {
        return MaterialStock::query()->requiringProcurement()->count()
            + FinishedGoodStock::query()->requiringRestock()->count();
    }
}
