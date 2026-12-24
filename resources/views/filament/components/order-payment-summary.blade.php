@php
    $totalFormatted = 'Rp ' . number_format((float) $total, 0, ',', '.');
    $dpFormatted = 'Rp ' . number_format((float) $downPayment, 0, ',', '.');
    $remainingFormatted = 'Rp ' . number_format((float) $remaining, 0, ',', '.');
    $isInstallment = $paymentType === 'installment';
    $isReadyMade = ($orderType ?? null) === 'ready_made';
@endphp

<div class="rg-order-payment">
    <div class="rg-order-payment__total">
        <span class="rg-order-payment__label">Total Pesanan</span>
        <span class="rg-order-payment__amount">{{ $totalFormatted }}</span>
    </div>

    @if ($isInstallment)
        <div class="rg-order-payment__grid">
            <div class="rg-order-payment__chip rg-order-payment__chip--dp">
                <span class="rg-order-payment__chip-label">DP (50%)</span>
                <span class="rg-order-payment__chip-value">{{ $dpFormatted }}</span>
            </div>
            <div class="rg-order-payment__chip">
                <span class="rg-order-payment__chip-label">Sisa</span>
                <span class="rg-order-payment__chip-value">{{ $remainingFormatted }}</span>
            </div>
        </div>
        <p class="rg-order-payment__hint">Setelah simpan, langsung cetak <strong>bon DP</strong>. Pelunasan nanti juga cetak bon tanpa unggah bukti.</p>
    @elseif ($isReadyMade)
        <p class="rg-order-payment__hint">Barang jadi dibayar lunas. Setelah simpan, langsung cetak <strong>bon</strong> (tanpa unggah bukti).</p>
    @else
        <p class="rg-order-payment__hint">Setelah simpan, langsung cetak <strong>bon lunas</strong> sebesar {{ $totalFormatted }} (tanpa unggah bukti).</p>
    @endif
</div>
