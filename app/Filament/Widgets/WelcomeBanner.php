<?php

namespace App\Filament\Widgets;

use App\Models\CustomerOrder;
use App\Models\CustomOrderReport;
use App\Models\FinishedGoodRestockReport;
use App\Models\ProcurementReport;
use App\Models\Production;
use App\Models\ProductionReport;
use App\Support\PanelAccess;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class WelcomeBanner extends Widget
{
    protected string $view = 'filament.widgets.welcome-banner';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -3;

    public function getGreeting(): string
    {
        $hour = (int) Carbon::now()->format('H');

        return match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    public function getUserName(): string
    {
        return Auth::user()?->name ?? 'Pengguna';
    }

    public function getTodayLabel(): string
    {
        return Carbon::now()->translatedFormat('l, d F Y');
    }

    public function getActiveOrders(): int
    {
        return CustomerOrder::query()->active()->count();
    }

    public function getDescription(): string
    {
        return match (true) {
            PanelAccess::isBagianProduksi() => 'Kerjakan antrian produksi dan pesanan custom sampai siap diserahkan ke Pegawai.',
            PanelAccess::isPegawai() => 'Catat pesanan, terima barang yang sudah selesai, lalu hubungi pelanggan bila perlu.',
            PanelAccess::isOwnerOrSuperAdmin() => 'Setujui pengajuan, pantau omzet, dan ajukan produksi bila stok barang jadi perlu ditambah.',
            default => 'Selamat datang di sistem manajemen PD Ronald Gordyn.',
        };
    }

    public function getActionHint(): string
    {
        return match (true) {
            PanelAccess::isBagianProduksi() => 'Langkah awal: buka Antrian Produksi atau Pesanan Custom.',
            PanelAccess::isPegawai() => 'Langkah awal: buka Pesanan Pelanggan atau cek barang yang perlu diterima.',
            PanelAccess::isOwnerOrSuperAdmin() => 'Langkah awal: cek Omzet, Persetujuan, atau Ajukan Produksi.',
            default => 'Pilih menu di sidebar sesuai tugas Anda.',
        };
    }

    public function showOrderChip(): bool
    {
        return ! PanelAccess::isBagianProduksi();
    }

    public function getPrimaryChipLabel(): string
    {
        return PanelAccess::isPegawai()
            ? 'Pesanan<br>sedang berjalan'
            : 'Pesanan<br>aktif di sistem';
    }

    public function getAttentionCount(): int
    {
        if (PanelAccess::isBagianProduksi()) {
            return Production::query()
                ->warehouseQueue()
                ->where('status', Production::STATUS_APPROVED)
                ->whereNull('confirmed_by')
                ->count()
                + CustomOrderReport::query()
                    ->where('status', CustomOrderReport::STATUS_PENDING)
                    ->count();
        }

        if (PanelAccess::isPegawai()) {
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

    public function getAttentionLabel(): string
    {
        return match (true) {
            PanelAccess::isBagianProduksi() => 'Menunggu<br>dikerjakan',
            PanelAccess::isPegawai() => 'Perlu<br>diterima',
            default => 'Perlu<br>persetujuan',
        };
    }
}
