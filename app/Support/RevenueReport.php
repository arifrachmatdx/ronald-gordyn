<?php

namespace App\Support;

use App\Models\OrderPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class RevenueReport
{
    public const PERIOD_TODAY = 'today';

    public const PERIOD_THIS_MONTH = 'this_month';

    public const PERIOD_THIS_YEAR = 'this_year';

    /**
     * Mengembalikan daftar opsi periode laporan omzet.
     *
     * @return array<string, string>
     */
    public static function periodOptions(): array
    {
        return [
            self::PERIOD_TODAY => 'Hari Ini',
            self::PERIOD_THIS_MONTH => 'Bulan Ini',
            self::PERIOD_THIS_YEAR => 'Tahun Ini',
        ];
    }

    /**
     * Hanya periode yang sudah punya data pembayaran.
     *
     * @return array<string, string>
     */
    public static function availablePeriodOptions(): array
    {
        return collect(self::periodOptions())
            ->filter(fn (string $label, string $period): bool => self::hasDataForPeriod($period))
            ->all();
    }

    /** Memeriksa apakah periode laporan memiliki data pembayaran. */
    public static function hasDataForPeriod(string $period): bool
    {
        $query = OrderPayment::query();

        self::applyPeriodFilter($query, ['period' => $period]);

        return $query->exists();
    }

    /** Mengembalikan periode default pertama yang memiliki data pembayaran. */
    public static function defaultPeriod(): ?string
    {
        foreach (array_keys(self::periodOptions()) as $period) {
            if (self::hasDataForPeriod($period)) {
                return $period;
            }
        }

        return null;
    }

    /** Mengembalikan label tampilan untuk periode laporan. */
    public static function periodLabel(string $period, ?Carbon $from = null, ?Carbon $to = null): string
    {
        return self::periodOptions()[$period] ?? $period;
    }

    /**
     * Menyelesaikan filter periode dari request HTTP atau periode default.
     *
     * @return array<string, mixed>
     */
    public static function resolveFiltersFromRequest(): array
    {
        $fromRequest = request()->input('filters.period');

        if (is_array($fromRequest) && filled($fromRequest['period'] ?? null)) {
            return $fromRequest;
        }

        $default = self::defaultPeriod();

        return $default ? ['period' => $default] : [];
    }

    /**
     * Menormalkan struktur filter periode dari berbagai format input.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public static function normalizeFilters(array $filters): array
    {
        if (isset($filters['period']) && is_array($filters['period'])) {
            return $filters['period'];
        }

        return $filters;
    }

    /**
     * Menerapkan filter periode (hari ini, bulan ini, tahun ini) ke query pembayaran.
     *
     * @param  array<string, mixed>  $filters
     */
    public static function applyPeriodFilter(Builder $query, array $filters): Builder
    {
        $filters = self::normalizeFilters($filters);

        $period = $filters['period'] ?? self::defaultPeriod() ?? self::PERIOD_THIS_MONTH;

        return match ($period) {
            self::PERIOD_TODAY => $query->whereBetween('paid_at', [
                now()->startOfDay(),
                now()->endOfDay(),
            ]),
            self::PERIOD_THIS_MONTH => $query->whereBetween('paid_at', [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ]),
            self::PERIOD_THIS_YEAR => $query->whereBetween('paid_at', [
                now()->startOfYear(),
                now()->endOfYear(),
            ]),
            default => $query->whereBetween('paid_at', [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ]),
        };
    }

    /**
     * Mengambil daftar pembayaran sesuai filter periode yang diterapkan.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, OrderPayment>
     */
    public static function paymentsForFilters(array $filters): Collection
    {
        $query = OrderPayment::query()
            ->with(['customerOrder.customer', 'recordedBy']);

        self::applyPeriodFilter($query, $filters);

        return $query->orderBy('paid_at')->get();
    }

    /**
     * Menghitung ringkasan omzet dari koleksi pembayaran.
     *
     * @param  Collection<int, OrderPayment>  $payments
     * @return array{
     *     total: float,
     *     count: int,
     *     average: float,
     *     full: float,
     *     down_payment: float,
     *     installment: float,
     *     unique_orders: int,
     * }
     */
    public static function summarize(Collection $payments): array
    {
        $total = (float) $payments->sum('amount');
        $count = $payments->count();

        return [
            'total' => $total,
            'count' => $count,
            'average' => $count > 0 ? round($total / $count, 2) : 0,
            'full' => (float) $payments->where('payment_kind', OrderPayment::KIND_FULL)->sum('amount'),
            'down_payment' => (float) $payments->where('payment_kind', OrderPayment::KIND_DOWN_PAYMENT)->sum('amount'),
            'installment' => (float) $payments->where('payment_kind', OrderPayment::KIND_INSTALLMENT)->sum('amount'),
            'unique_orders' => $payments->pluck('customer_order_id')->unique()->count(),
        ];
    }

    /** Memformat nominal omzet ke mata uang Rupiah (Rp). */
    public static function formatRupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Mengekspor laporan omzet ke format CSV.
     *
     * @param  Collection<int, OrderPayment>  $payments
     */
    public static function toCsv(Collection $payments, string $periodLabel, array $summary, ?string $generatedBy = null): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['LAPORAN OMZET']);
        fputcsv($handle, ['PD Ronald Gordyn']);
        fputcsv($handle, []);
        fputcsv($handle, ['Periode Laporan', $periodLabel]);
        fputcsv($handle, ['Dicetak Pada', now()->translatedFormat('l, d F Y H:i')]);
        fputcsv($handle, ['Dicetak Oleh', $generatedBy ?? '-']);
        fputcsv($handle, []);
        fputcsv($handle, ['RINGKASAN']);
        fputcsv($handle, ['Total Omzet', self::formatRupiah($summary['total'])]);
        fputcsv($handle, ['Jumlah Transaksi', $summary['count']]);
        fputcsv($handle, ['Rata-rata per Transaksi', self::formatRupiah($summary['average'])]);
        fputcsv($handle, ['Jumlah Pesanan', $summary['unique_orders']]);
        fputcsv($handle, ['Pelunasan Penuh', self::formatRupiah($summary['full'])]);
        fputcsv($handle, ['DP (50%)', self::formatRupiah($summary['down_payment'])]);
        fputcsv($handle, ['Cicilan', self::formatRupiah($summary['installment'])]);
        fputcsv($handle, []);
        fputcsv($handle, [
            'No',
            'Tanggal Bayar',
            'No. Pesanan',
            'Pelanggan',
            'Jenis Pesanan',
            'Cara Pembayaran',
            'Jenis Bayar',
            'Jumlah (Rp)',
            'Dicatat Oleh',
        ]);

        foreach ($payments->values() as $index => $payment) {
            $order = $payment->customerOrder;

            fputcsv($handle, [
                $index + 1,
                $payment->paid_at?->format('d/m/Y H:i'),
                $order?->code ?? '-',
                $order?->customer?->name ?? '-',
                $order?->order_type_label ?? '-',
                $order?->payment_type_label ?? '-',
                $payment->payment_kind_label,
                number_format((float) $payment->amount, 0, ',', '.'),
                $payment->recordedBy?->name ?? '-',
            ]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['', '', '', '', '', '', 'TOTAL OMZET', number_format($summary['total'], 0, ',', '.'), '']);

        rewind($handle);

        return stream_get_contents($handle) ?: '';
    }

    /**
     * Merender laporan omzet ke HTML untuk tampilan atau cetak.
     *
     * @param  Collection<int, OrderPayment>  $payments
     */
    public static function toHtml(Collection $payments, string $periodLabel, array $summary, ?string $generatedBy = null): string
    {
        return view('reports.revenue-report', [
            'payments' => $payments,
            'periodLabel' => $periodLabel,
            'summary' => $summary,
            'generatedAt' => now()->translatedFormat('l, d F Y H:i'),
            'generatedBy' => $generatedBy ?? 'Sistem',
        ])->render();
    }
}
