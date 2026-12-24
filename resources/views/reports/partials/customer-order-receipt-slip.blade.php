@php
    /** @var \App\Models\CustomerOrder $order */
    /** @var string $copyLabel */
    /** @var string $copyHint */
    /** @var string $documentNumber */
    /** @var list<array{label: string, quantity: float|int, unit_price: float, subtotal: float, quantity_unit?: string}> $lineItems */
    /** @var \Illuminate\Support\Collection $payments */
    /** @var string $receiptKind */
    $receiptKind = $receiptKind ?? 'full';
    $isDownPayment = $receiptKind === 'dp';
    $amountPaid = (float) ($amountPaid ?? $order->amount_paid);
    $remainingAmount = (float) ($remainingAmount ?? max(0, (float) $order->total_amount - $amountPaid));
@endphp

<article class="slip {{ $isDownPayment ? 'slip--dp' : 'slip--full' }}">
    <header class="slip-header">
        <div>
            <span class="slip-copy">{{ $copyLabel }}</span>
            <span class="slip-copy-hint">{{ $copyHint }}</span>
        </div>
        <div class="slip-brand">
            <div class="slip-logo">RG</div>
            <div>
                <h2>PD Ronald Gordyn</h2>
                <p>{{ $isDownPayment ? 'Bukti Uang Muka (DP)' : 'Bukti Pembayaran' }}</p>
            </div>
        </div>
        <span class="slip-paid">{{ $isDownPayment ? 'DP' : 'LUNAS' }}</span>
    </header>

    <dl class="slip-meta">
        <div>
            <dt>No. Dokumen</dt>
            <dd>{{ $documentNumber }}</dd>
        </div>
        <div>
            <dt>No. Pesanan</dt>
            <dd>{{ $order->code }}</dd>
        </div>
        <div>
            <dt>Pelanggan</dt>
            <dd>{{ $order->customer?->name ?? '-' }}</dd>
        </div>
        <div>
            <dt>Telepon</dt>
            <dd>{{ $order->customer?->phone ?? '-' }}</dd>
        </div>
        <div>
            <dt>Jenis</dt>
            <dd>{{ $order->order_type_label }}</dd>
        </div>
        <div>
            <dt>{{ $isDownPayment ? 'Tgl. DP' : 'Tgl. Lunas' }}</dt>
            <dd>
                @if ($isDownPayment)
                    {{ $payments->first()?->paid_at?->translatedFormat('d/m/Y H:i') ?? $printedAt }}
                @else
                    {{ $order->fully_paid_at?->translatedFormat('d/m/Y H:i') ?? '-' }}
                @endif
            </dd>
        </div>
        <div>
            <dt>Bayar</dt>
            <dd>{{ $order->payment_type_label }}</dd>
        </div>
        <div>
            <dt>Dicetak</dt>
            <dd>{{ $printedAt }}</dd>
        </div>
    </dl>

    <div class="slip-body">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Produk</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Harga</th>
                    <th class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lineItems as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td><strong>{{ $item['label'] }}</strong></td>
                        <td class="text-right">
                            {{ \App\Support\MaterialCategoryFields::formatMeasure($item['quantity']) }}{{ ! empty($item['quantity_unit']) ? ' ' . $item['quantity_unit'] : '' }}
                        </td>
                        <td class="text-right">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</td>
                        <td class="text-right"><strong>Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right">TOTAL PESANAN</td>
                    <td class="text-right total">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                </tr>
                @if ($isDownPayment)
                    <tr>
                        <td colspan="4" class="text-right">DP DIBAYAR (50%)</td>
                        <td class="text-right total">Rp {{ number_format($amountPaid, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-right">SISA PEMBAYARAN</td>
                        <td class="text-right">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</td>
                    </tr>
                @endif
            </tfoot>
        </table>

        @if ($payments->isNotEmpty())
            <table class="slip-payments">
                <thead>
                    <tr>
                        <th colspan="3">Riwayat Pembayaran</th>
                    </tr>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th class="text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_at?->format('d/m/Y') }}</td>
                            <td>{{ $payment->payment_kind_label }}</td>
                            <td class="text-right">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($order->isCustom() && filled($order->windowDimensionsSummary()))
            <p class="slip-notes"><strong>Ukuran jendela:</strong> {{ $order->windowDimensionsSummary() }}</p>
        @endif

        @if ($isDownPayment)
            <p class="slip-notes">
                <strong>Catatan:</strong> Ini adalah bukti pembayaran uang muka (DP).
                Sisa tagihan Rp {{ number_format($remainingAmount, 0, ',', '.') }} wajib dilunasi sesuai kesepakatan.
                Bon/resi lunas dicetak setelah pembayaran penuh.
            </p>
        @elseif (filled($order->notes))
            <p class="slip-notes"><strong>Catatan:</strong> {{ $order->notes }}</p>
        @endif
    </div>

    <footer class="slip-footer">
        @if ($copyLabel === 'RESI' || str_starts_with($copyLabel, 'RESI'))
            <p>{{ $isDownPayment ? 'Simpan bukti DP ini sebagai pengingat sisa pembayaran.' : 'Terima kasih atas kepercayaan Anda.' }}</p>
        @else
            <p>Arsip internal — simpan sebagai bukti transaksi.</p>
        @endif
        <p class="slip-footer-meta">Dicetak oleh {{ $printedBy }}</p>
    </footer>
</article>
