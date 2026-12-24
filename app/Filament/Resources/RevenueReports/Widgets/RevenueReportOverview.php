<?php

namespace App\Filament\Resources\RevenueReports\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Support\RevenueReport;

class RevenueReportOverview extends ResourceBoardWidget
{
    protected static ?int $sort = -2;

    protected function getBoardTitle(): string
    {
        return 'Laporan Omzet';
    }

    protected function getBoardDescription(): string
    {
        if (RevenueReport::availablePeriodOptions() === []) {
            return 'Belum ada data pembayaran. Filter dan unduhan muncul setelah ada transaksi dari pesanan.';
        }

        return 'Ringkasan omzet berdasarkan <b>filter periode</b> yang aktif di tabel.';
    }

    protected function getBoardCards(): array
    {
        if (RevenueReport::availablePeriodOptions() === []) {
            return [
                [
                    'label' => 'Total omzet',
                    'value' => 'Rp 0',
                    'meta' => 'Belum ada transaksi',
                    'tone' => 'wait',
                ],
            ];
        }

        $filters = RevenueReport::resolveFiltersFromRequest();

        if ($filters === []) {
            return [
                [
                    'label' => 'Total omzet',
                    'value' => 'Rp 0',
                    'meta' => 'Pilih periode di filter',
                    'tone' => 'wait',
                ],
            ];
        }

        $payments = RevenueReport::paymentsForFilters($filters);
        $summary = RevenueReport::summarize($payments);

        $period = $filters['period'] ?? RevenueReport::defaultPeriod() ?? RevenueReport::PERIOD_THIS_MONTH;

        return [
            [
                'label' => 'Total omzet',
                'value' => RevenueReport::formatRupiah($summary['total']),
                'meta' => RevenueReport::periodLabel($period),
                'tone' => 'done',
            ],
            [
                'label' => 'Transaksi',
                'value' => (string) $summary['count'],
                'meta' => $summary['unique_orders'] . ' pesanan unik',
                'tone' => 'info',
            ],
            [
                'label' => 'Rata-rata',
                'value' => RevenueReport::formatRupiah($summary['average']),
                'meta' => 'Per transaksi',
                'tone' => 'type',
            ],
            [
                'label' => 'DP + Cicilan',
                'value' => RevenueReport::formatRupiah($summary['down_payment'] + $summary['installment']),
                'meta' => 'Lunas: ' . RevenueReport::formatRupiah($summary['full']),
                'tone' => 'wait',
            ],
        ];
    }
}
