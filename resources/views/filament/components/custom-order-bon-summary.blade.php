@php
/**
 * @var list<array{
 *   index: int,
 *   width: float,
 *   height: float|null,
 *   materials: list<array{name: string, specs: string|null, quantity: float, unit: string, unit_price: float, subtotal: float}>
 * }> $windows
 * @var float $totalWidth
 * @var float $materialCost
 * @var float $unitSellingPrice
 * @var float $orderTotal
 * @var int $windowCount
 * @var string|null $productName
 */
$windows = $windows ?? [];
$totalWidth = (float) ($totalWidth ?? 0);
$materialCost = (float) ($materialCost ?? 0);
$unitSellingPrice = (float) ($unitSellingPrice ?? 0);
$orderTotal = (float) ($orderTotal ?? 0);
$windowCount = (int) ($windowCount ?? count($windows));
$productName = $productName ?? null;
$formatRp = fn (float $amount): string => 'Rp ' . number_format($amount, 0, ',', '.');
$formatM = fn (float $value): string => \App\Support\MaterialCategoryFields::formatMeasure($value);
@endphp

<div class="rg-custom-bon">
    @if ($windows === [])
        <div class="rg-custom-bon__empty">
            <p>Isi lebar tiap jendela, pilih bahan, dan isi jumlah terpakai (kecuali kain) untuk melihat rincian seperti bon.</p>
        </div>
    @else
        <div class="rg-custom-bon__card">
            <div class="rg-custom-bon__header">
                <div>
                    <p class="rg-custom-bon__eyebrow">Rincian Pesanan Custom</p>
                    <h3 class="rg-custom-bon__title">{{ $productName ?: 'Bon Estimasi' }}</h3>
                </div>
                <div class="rg-custom-bon__header-meta">
                    <span>{{ $windowCount }} jendela</span>
                    <span>Total lebar {{ $formatM($totalWidth) }} m</span>
                </div>
            </div>

            @foreach ($windows as $window)
                <section class="rg-custom-bon__window">
                    <div class="rg-custom-bon__window-head">
                        <strong>Jendela {{ $window['index'] }}</strong>
                        <span>
                            Lebar {{ $formatM($window['width']) }} m
                            @if ($window['height'] !== null)
                                · Tinggi {{ $formatM($window['height']) }} m
                            @endif
                        </span>
                    </div>

                    @if (($window['materials'] ?? []) === [])
                        <p class="rg-custom-bon__muted">Belum ada bahan dipilih.</p>
                    @else
                        <table class="rg-custom-bon__table">
                            <thead>
                                <tr>
                                    <th>Bahan & Spesifikasi</th>
                                    <th class="num">Jumlah Terpakai</th>
                                    <th class="num">Harga Satuan</th>
                                    <th class="num">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($window['materials'] as $material)
                                    <tr>
                                        <td>
                                            <strong>{{ $material['name'] }}</strong>
                                            @if (filled($material['specs']))
                                                <div class="rg-custom-bon__specs">{{ $material['specs'] }}</div>
                                            @endif
                                        </td>
                                        <td class="num">{{ $formatM($material['quantity']) }} {{ $material['unit'] }}</td>
                                        <td class="num">{{ $formatRp($material['unit_price']) }}</td>
                                        <td class="num"><strong>{{ $formatRp($material['subtotal']) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
            @endforeach

            <div class="rg-custom-bon__totals">
                <div class="rg-custom-bon__total-row rg-custom-bon__total-row--grand">
                    <div class="rg-custom-bon__total-copy">
                        <span class="rg-custom-bon__total-label">Total Pesanan</span>
                        <span class="rg-custom-bon__total-hint">Estimasi dari seluruh bahan yang dipilih</span>
                    </div>
                    <strong class="rg-custom-bon__total-amount">{{ $formatRp($orderTotal) }}</strong>
                </div>
            </div>
        </div>
    @endif
</div>

<style>
    .rg-custom-bon__empty {
        padding: 1rem 1.1rem;
        border: 1px dashed rgba(176, 125, 43, 0.35);
        border-radius: 0.9rem;
        color: #78716c;
        background: rgba(176, 125, 43, 0.04);
        font-size: 0.875rem;
    }
    .dark .rg-custom-bon__empty { color: #cbb892; background: rgba(255,255,255,0.03); }

    .rg-custom-bon__card {
        border: 1px solid rgba(176, 125, 43, 0.28);
        border-radius: 1rem;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 8px 24px -18px rgba(74, 52, 19, 0.45);
    }
    .dark .rg-custom-bon__card { background: rgba(0,0,0,0.22); border-color: rgba(226, 181, 106, 0.28); }

    .rg-custom-bon__header {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        align-items: flex-start;
        padding: 0.95rem 1.1rem;
        background: linear-gradient(135deg, #4a3413, #b07d2b);
        color: #fff;
    }
    .rg-custom-bon__eyebrow {
        font-size: 0.68rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        opacity: 0.85;
        margin-bottom: 0.2rem;
    }
    .rg-custom-bon__title { font-size: 1.05rem; font-weight: 700; }
    .rg-custom-bon__header-meta {
        display: grid;
        gap: 0.2rem;
        text-align: right;
        font-size: 0.78rem;
        opacity: 0.95;
    }

    .rg-custom-bon__window {
        padding: 0.85rem 1.1rem 1rem;
        border-bottom: 1px solid rgba(176, 125, 43, 0.16);
    }
    .rg-custom-bon__window:last-of-type { border-bottom: none; }
    .rg-custom-bon__window-head {
        display: flex;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.55rem;
        font-size: 0.875rem;
    }
    .rg-custom-bon__window-head span { color: #78716c; }
    .dark .rg-custom-bon__window-head span { color: #cbb892; }
    .rg-custom-bon__muted { font-size: 0.8rem; color: #a8a29e; }

    .rg-custom-bon__table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
    }
    .rg-custom-bon__table th {
        text-align: left;
        font-size: 0.68rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #78716c;
        padding: 0.35rem 0.4rem;
        border-bottom: 1px solid rgba(176, 125, 43, 0.18);
        background: rgba(176, 125, 43, 0.05);
    }
    .rg-custom-bon__table td {
        padding: 0.5rem 0.4rem;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        vertical-align: top;
    }
    .dark .rg-custom-bon__table td { border-bottom-color: rgba(255,255,255,0.06); }
    .rg-custom-bon__table .num { text-align: right; white-space: nowrap; }
    .rg-custom-bon__specs {
        margin-top: 0.2rem;
        color: #78716c;
        font-size: 0.74rem;
        line-height: 1.35;
    }
    .dark .rg-custom-bon__specs { color: #cbb892; }

    .rg-custom-bon__totals {
        padding: 1rem 1.1rem 1.15rem;
        background: linear-gradient(180deg, #fff8eb 0%, #f8efd8 100%);
        border-top: 1px solid rgba(176, 125, 43, 0.22);
    }
    .dark .rg-custom-bon__totals {
        background: linear-gradient(180deg, rgba(226, 181, 106, 0.12) 0%, rgba(226, 181, 106, 0.06) 100%);
        border-top-color: rgba(226, 181, 106, 0.22);
    }
    .rg-custom-bon__total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }
    .rg-custom-bon__total-row--grand {
        margin: 0;
        padding: 0;
        border: 0;
        color: #78350f;
    }
    .dark .rg-custom-bon__total-row--grand { color: #f0d7a4; }
    .rg-custom-bon__total-copy {
        display: grid;
        gap: 0.15rem;
        min-width: 0;
    }
    .rg-custom-bon__total-label {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #92400e;
    }
    .dark .rg-custom-bon__total-label { color: #f0d7a4; }
    .rg-custom-bon__total-hint {
        font-size: 0.74rem;
        color: #a16207;
        line-height: 1.35;
    }
    .dark .rg-custom-bon__total-hint { color: #cbb892; }
    .rg-custom-bon__total-amount {
        flex-shrink: 0;
        font-size: 1.2rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #78350f;
        background: rgba(255, 255, 255, 0.7);
        border: 1px solid rgba(176, 125, 43, 0.28);
        border-radius: 0.75rem;
        padding: 0.45rem 0.75rem;
        box-shadow: 0 4px 12px -8px rgba(74, 52, 19, 0.45);
    }
    .dark .rg-custom-bon__total-amount {
        color: #fff7ed;
        background: rgba(0, 0, 0, 0.28);
        border-color: rgba(226, 181, 106, 0.3);
    }
</style>
