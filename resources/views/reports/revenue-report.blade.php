<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Omzet — PD Ronald Gordyn</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1c1917;
            background: #fafaf9;
            line-height: 1.5;
            font-size: 13px;
        }
        .page {
            max-width: 960px;
            margin: 0 auto;
            background: #fff;
            box-shadow: 0 4px 24px rgba(74, 52, 19, 0.08);
        }
        .header {
            background: linear-gradient(135deg, #4a3413 0%, #8a5e1f 50%, #b07d2b 100%);
            color: #fff;
            padding: 2rem 2.5rem;
        }
        .header-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .header-logo {
            width: 52px; height: 52px;
            border-radius: 12px;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.25);
            display: grid; place-items: center;
            font-weight: 800; font-size: 1.1rem;
        }
        .header h1 { font-size: 1.5rem; font-weight: 700; letter-spacing: -0.02em; }
        .header p { opacity: 0.88; font-size: 0.85rem; margin-top: 0.15rem; }
        .header-meta {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid rgba(255,255,255,0.2);
        }
        .header-meta dt { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.06em; opacity: 0.75; }
        .header-meta dd { font-weight: 600; margin-top: 0.15rem; }
        .body { padding: 2rem 2.5rem; }
        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .summary-card {
            border: 1px solid #e7e5e4;
            border-radius: 10px;
            padding: 1rem 1.1rem;
            background: #fafaf9;
        }
        .summary-card.highlight {
            background: linear-gradient(135deg, #fef3c7 0%, #fffbeb 100%);
            border-color: #d4a24e;
        }
        .summary-card .label { font-size: 0.72rem; color: #78716c; text-transform: uppercase; letter-spacing: 0.04em; }
        .summary-card .value { font-size: 1.15rem; font-weight: 700; color: #4a3413; margin-top: 0.25rem; }
        .summary-card.highlight .value { color: #92400e; font-size: 1.35rem; }
        .breakdown {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
            margin-bottom: 2rem;
        }
        .breakdown-item {
            text-align: center;
            padding: 0.75rem;
            border-radius: 8px;
            background: #f5f5f4;
            border: 1px solid #e7e5e4;
        }
        .breakdown-item .label { font-size: 0.72rem; color: #78716c; }
        .breakdown-item .value { font-weight: 600; color: #44403c; margin-top: 0.15rem; }
        h2.section-title {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #78716c;
            margin-bottom: 0.75rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #b07d2b;
            display: inline-block;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5rem;
            font-size: 0.82rem;
        }
        thead th {
            background: #4a3413;
            color: #fff;
            font-weight: 600;
            text-align: left;
            padding: 0.65rem 0.75rem;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        thead th:first-child { border-radius: 8px 0 0 0; }
        thead th:last-child { border-radius: 0 8px 0 0; }
        tbody td {
            padding: 0.6rem 0.75rem;
            border-bottom: 1px solid #e7e5e4;
            vertical-align: top;
        }
        tbody tr:nth-child(even) { background: #fafaf9; }
        tbody tr:hover { background: #fffbeb; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .amount { font-weight: 600; color: #166534; white-space: nowrap; }
        tfoot td {
            padding: 0.85rem 0.75rem;
            font-weight: 700;
            background: #fef3c7;
            border-top: 2px solid #b07d2b;
            color: #4a3413;
        }
        .footer {
            padding: 1.25rem 2.5rem;
            background: #fafaf9;
            border-top: 1px solid #e7e5e4;
            font-size: 0.72rem;
            color: #78716c;
            text-align: center;
        }
        .badge {
            display: inline-block;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 600;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: #e0f2fe; color: #0369a1; }
        .badge-gray { background: #f5f5f4; color: #57534e; }
        @media print {
            body { background: #fff; }
            .page { box-shadow: none; max-width: 100%; }
            tbody tr:hover { background: inherit; }
        }
    </style>
</head>
<body>
    <div class="page">
        <header class="header">
            <div class="header-brand">
                <div class="header-logo">RG</div>
                <div>
                    <h1>Laporan Omzet</h1>
                    <p>PD Ronald Gordyn — Sistem Manajemen Penjualan</p>
                </div>
            </div>
            <dl class="header-meta">
                <div>
                    <dt>Periode</dt>
                    <dd>{{ $periodLabel }}</dd>
                </div>
                <div>
                    <dt>Dicetak</dt>
                    <dd>{{ $generatedAt }}</dd>
                </div>
                <div>
                    <dt>Oleh</dt>
                    <dd>{{ $generatedBy }}</dd>
                </div>
            </dl>
        </header>

        <div class="body">
            <div class="summary">
                <div class="summary-card highlight">
                    <div class="label">Total Omzet</div>
                    <div class="value">{{ App\Support\RevenueReport::formatRupiah($summary['total']) }}</div>
                </div>
                <div class="summary-card">
                    <div class="label">Jumlah Transaksi</div>
                    <div class="value">{{ number_format($summary['count'], 0, ',', '.') }}</div>
                </div>
                <div class="summary-card">
                    <div class="label">Rata-rata / Transaksi</div>
                    <div class="value">{{ App\Support\RevenueReport::formatRupiah($summary['average']) }}</div>
                </div>
                <div class="summary-card">
                    <div class="label">Jumlah Pesanan</div>
                    <div class="value">{{ number_format($summary['unique_orders'], 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="breakdown">
                <div class="breakdown-item">
                    <div class="label">Pelunasan Penuh</div>
                    <div class="value">{{ App\Support\RevenueReport::formatRupiah($summary['full']) }}</div>
                </div>
                <div class="breakdown-item">
                    <div class="label">DP (50%)</div>
                    <div class="value">{{ App\Support\RevenueReport::formatRupiah($summary['down_payment']) }}</div>
                </div>
                <div class="breakdown-item">
                    <div class="label">Cicilan</div>
                    <div class="value">{{ App\Support\RevenueReport::formatRupiah($summary['installment']) }}</div>
                </div>
            </div>

            <h2 class="section-title">Rincian Pembayaran</h2>

            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width:36px">No</th>
                        <th>Tanggal</th>
                        <th>No. Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Jenis</th>
                        <th>Cara Bayar</th>
                        <th>Jenis Bayar</th>
                        <th class="text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $index => $payment)
                        @php $order = $payment->customerOrder; @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $payment->paid_at?->format('d/m/Y H:i') }}</td>
                            <td><strong>{{ $order?->code ?? '-' }}</strong></td>
                            <td>{{ $order?->customer?->name ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $order?->isCustom() ? 'badge-info' : 'badge-success' }}">
                                    {{ $order?->order_type_label ?? '-' }}
                                </span>
                            </td>
                            <td><span class="badge badge-gray">{{ $order?->payment_type_label ?? '-' }}</span></td>
                            <td>
                                <span class="badge {{ match($payment->payment_kind) {
                                    'full' => 'badge-success',
                                    'down_payment' => 'badge-warning',
                                    default => 'badge-info',
                                } }}">{{ $payment->payment_kind_label }}</span>
                            </td>
                            <td class="text-right amount">{{ App\Support\RevenueReport::formatRupiah((float) $payment->amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center" style="padding:2rem;color:#78716c">
                                Tidak ada data pembayaran pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($payments->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="7" class="text-right">TOTAL OMZET</td>
                            <td class="text-right amount">{{ App\Support\RevenueReport::formatRupiah($summary['total']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <footer class="footer">
            Dokumen ini digenerate otomatis oleh sistem PD Ronald Gordyn.
            Omzet dihitung berdasarkan pembayaran yang benar-benar diterima.
        </footer>
    </div>
</body>
</html>
