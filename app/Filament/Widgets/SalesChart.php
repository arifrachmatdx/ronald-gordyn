<?php

namespace App\Filament\Widgets;

use App\Models\CustomerOrder;
use App\Support\PanelAccess;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SalesChart extends ChartWidget
{
    protected ?string $heading = 'Omzet 6 bulan terakhir';

    protected ?string $description = 'Total pembayaran dari pesanan yang sudah selesai, dikelompokkan per bulan.';

    protected static ?int $sort = -1;

    protected ?string $pollingInterval = '5s';

    public static function canView(): bool
    {
        return PanelAccess::isOwnerOrSuperAdmin();
    }

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $labels = [];
        $values = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);

            $values[] = (float) CustomerOrder::query()
                ->where('status', CustomerOrder::STATUS_COMPLETED)
                ->whereMonth('completed_at', $month->month)
                ->whereYear('completed_at', $month->year)
                ->sum('amount_paid');

            $labels[] = $month->translatedFormat('M Y');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pendapatan',
                    'data' => $values,
                    'backgroundColor' => 'rgba(176, 125, 43, 0.75)',
                    'borderColor' => '#b07d2b',
                    'borderRadius' => 6,
                    'maxBarThickness' => 48,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value),
                    },
                },
            },
            plugins: {
                legend: { display: false },
            },
        }
        JS);
    }
}
