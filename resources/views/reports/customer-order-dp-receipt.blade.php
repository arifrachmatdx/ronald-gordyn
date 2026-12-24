<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $receiptNumber }} — PD Ronald Gordyn</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1c1917;
            background: #f5f5f4;
            line-height: 1.4;
            font-size: 11px;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: center;
            gap: 0.75rem;
            padding: 0.85rem 1rem;
            background: rgba(255,255,255,0.95);
            border-bottom: 1px solid #e7e5e4;
            backdrop-filter: blur(8px);
        }
        .btn {
            padding: 0.55rem 1.1rem;
            border-radius: 0.55rem;
            border: none;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary { background: linear-gradient(135deg, #8a5e1f, #b07d2b); color: #fff; }
        .btn-secondary { background: #f5f5f4; color: #44403c; border: 1px solid #d6d3d1; }

        .sheet {
            max-width: 210mm;
            margin: 1rem auto 2rem;
            background: #fff;
            box-shadow: 0 8px 32px rgba(74, 52, 19, 0.1);
            border-radius: 8px;
            overflow: hidden;
            padding: 0.75rem;
        }

        .slip {
            border: 1px solid #e7e5e4;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }

        .slip-header {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 0.85rem;
            background: linear-gradient(135deg, #4a3413, #b07d2b);
            color: #fff;
            position: relative;
        }
        .slip--dp .slip-header {
            background: linear-gradient(135deg, #78350f, #d97706);
        }
        .slip-copy {
            display: block;
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: 0.08em;
        }
        .slip-copy-hint {
            display: block;
            font-size: 0.62rem;
            opacity: 0.85;
            margin-top: 0.1rem;
        }
        .slip-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            justify-self: center;
            text-align: left;
        }
        .slip-logo {
            width: 32px; height: 32px;
            border-radius: 6px;
            background: rgba(255,255,255,0.15);
            display: grid; place-items: center;
            font-weight: 800; font-size: 0.75rem;
        }
        .slip-brand h2 { font-size: 0.85rem; font-weight: 700; }
        .slip-brand p { font-size: 0.65rem; opacity: 0.9; }
        .slip-paid {
            padding: 0.2rem 0.45rem;
            border: 1.5px solid rgba(255,255,255,0.7);
            border-radius: 4px;
            font-size: 0.6rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            transform: rotate(6deg);
        }

        .slip-meta {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.4rem 0.75rem;
            padding: 0.55rem 0.85rem;
            background: #fafaf9;
            border-bottom: 1px solid #e7e5e4;
        }
        .slip-meta dt {
            font-size: 0.58rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #78716c;
        }
        .slip-meta dd { font-weight: 600; font-size: 0.72rem; margin-top: 0.05rem; }

        .slip-body { padding: 0.55rem 0.85rem; }
        table { width: 100%; border-collapse: collapse; }
        th {
            font-size: 0.58rem;
            text-transform: uppercase;
            color: #78716c;
            padding: 0.35rem 0.4rem;
            border-bottom: 1px solid #e7e5e4;
            background: #fafaf9;
            text-align: left;
        }
        th.text-right, td.text-right { text-align: right; }
        td {
            padding: 0.4rem;
            border-bottom: 1px solid #f5f5f4;
            font-size: 0.72rem;
        }
        tfoot td {
            background: #fffbeb;
            border-top: 1.5px solid #d4a24e;
            font-weight: 700;
            padding: 0.45rem 0.4rem;
        }
        .slip--dp tfoot td { background: #fff7ed; border-top-color: #fb923c; }
        tfoot .total { color: #92400e; font-size: 0.82rem; }

        .slip-payments { margin-top: 0.45rem; }
        .slip-payments td, .slip-payments th { font-size: 0.65rem; padding: 0.3rem 0.4rem; }

        .slip-notes {
            margin-top: 0.45rem;
            font-size: 0.68rem;
            color: #57534e;
        }

        .slip-footer {
            padding: 0.45rem 0.85rem 0.55rem;
            border-top: 1px dashed #d6d3d1;
            text-align: center;
            font-size: 0.65rem;
            color: #78716c;
        }
        .slip-footer-meta { margin-top: 0.15rem; font-size: 0.6rem; }

        .cut-line {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0.5rem 0;
            color: #a8a29e;
            font-size: 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .cut-line::before,
        .cut-line::after {
            content: '';
            flex: 1;
            border-top: 2px dashed #d6d3d1;
        }

        @media print {
            @page { size: A4 portrait; margin: 8mm; }
            body { background: #fff; font-size: 10px; }
            .toolbar { display: none !important; }
            .sheet {
                margin: 0;
                box-shadow: none;
                border-radius: 0;
                max-width: 100%;
                padding: 0;
                page-break-inside: avoid;
            }
            .slip { page-break-inside: avoid; }
            .cut-line { margin: 3mm 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn btn-primary" onclick="window.print()">🖨️ Cetak Resi DP</button>
        <button type="button" class="btn btn-secondary" onclick="closeReceipt()">Tutup</button>
    </div>

    <script>
        function closeReceipt() {
            if (window.opener && !window.opener.closed) {
                window.close();
                return;
            }

            const returnUrl = @json($returnUrl ?? null);
            if (returnUrl) {
                window.location.href = returnUrl;
                return;
            }

            if (window.history.length > 1) {
                window.history.back();
                return;
            }

            window.location.href = @json(url('/admin/customer-orders'));
        }
    </script>

    <div class="sheet">
        @include('reports.partials.customer-order-receipt-slip', [
            'order' => $order,
            'lineItems' => $lineItems,
            'payments' => $payments,
            'printedAt' => $printedAt,
            'printedBy' => $printedBy,
            'receiptKind' => $receiptKind,
            'amountPaid' => $amountPaid,
            'remainingAmount' => $remainingAmount,
            'copyLabel' => 'BON DP',
            'copyHint' => 'Arsip Toko',
            'documentNumber' => $bonNumber,
        ])

        <div class="cut-line">✂ potong di sini</div>

        @include('reports.partials.customer-order-receipt-slip', [
            'order' => $order,
            'lineItems' => $lineItems,
            'payments' => $payments,
            'printedAt' => $printedAt,
            'printedBy' => $printedBy,
            'receiptKind' => $receiptKind,
            'amountPaid' => $amountPaid,
            'remainingAmount' => $remainingAmount,
            'copyLabel' => 'RESI DP',
            'copyHint' => 'Pelanggan',
            'documentNumber' => $resiNumber,
        ])
    </div>
</body>
</html>
