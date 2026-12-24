@php
/**
 * @var bool $hasProductName
 * @var bool $hasWindowsSized
 * @var bool $hasMaterials
 * @var bool $hasEstimate
 * @var bool $hasPayment
 */
$steps = [
    [
        'num' => '1',
        'title' => 'Model & jendela',
        'hint' => 'Isi model gorden dan jumlah jendela',
        'done' => (bool) ($hasProductName ?? false),
    ],
    [
        'num' => '2',
        'title' => 'Ukuran & bahan',
        'hint' => 'Isi lebar tiap jendela, lalu pilih bahan',
        'done' => (bool) (($hasWindowsSized ?? false) && ($hasMaterials ?? false)),
    ],
    [
        'num' => '3',
        'title' => 'Cek bon',
        'hint' => 'Pastikan total estimasi sudah muncul',
        'done' => (bool) ($hasEstimate ?? false),
    ],
    [
        'num' => '4',
        'title' => 'Pembayaran',
        'hint' => 'Pilih cara bayar, lalu simpan untuk cetak bon',
        'done' => (bool) ($hasPayment ?? false),
    ],
];

$doneCount = collect($steps)->where('done', true)->count();
$next = collect($steps)->firstWhere('done', false);
@endphp

<div class="rg-order-guide">
    <div class="rg-order-guide__head">
        <div>
            <p class="rg-order-guide__eyebrow">Panduan pengisian</p>
            <h3 class="rg-order-guide__title">Pesanan Custom — lanjutkan dari model & jendela</h3>
        </div>
        <div class="rg-order-guide__progress">
            <span>{{ $doneCount }}/{{ count($steps) }} selesai</span>
        </div>
    </div>

    <ol class="rg-order-guide__steps">
        @foreach ($steps as $step)
            <li @class([
                'rg-order-guide__step',
                'is-done' => $step['done'],
                'is-next' => ! $step['done'] && ($next['num'] ?? null) === $step['num'],
            ])>
                <span class="rg-order-guide__num">
                    @if ($step['done'])
                        ✓
                    @else
                        {{ $step['num'] }}
                    @endif
                </span>
                <span class="rg-order-guide__copy">
                    <strong>{{ $step['title'] }}</strong>
                    <small>{{ $step['hint'] }}</small>
                </span>
            </li>
        @endforeach
    </ol>

    @if ($next)
        <p class="rg-order-guide__next">
            Lanjut: <strong>{{ $next['title'] }}</strong> — {{ $next['hint'] }}.
        </p>
    @else
        <p class="rg-order-guide__next is-complete">
            Semua langkah siap. Anda bisa simpan pesanan.
        </p>
    @endif
</div>

<style>
    .rg-order-guide {
        margin-bottom: 0.25rem;
        border: 1px solid rgba(176, 125, 43, 0.28);
        border-radius: 1rem;
        overflow: hidden;
        background: linear-gradient(180deg, #fffaf0 0%, #fff 100%);
    }
    .dark .rg-order-guide {
        background: linear-gradient(180deg, rgba(226, 181, 106, 0.1) 0%, rgba(0,0,0,0.15) 100%);
        border-color: rgba(226, 181, 106, 0.28);
    }
    .rg-order-guide__head {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        align-items: flex-start;
        padding: 0.85rem 1rem 0.7rem;
        border-bottom: 1px solid rgba(176, 125, 43, 0.16);
    }
    .rg-order-guide__eyebrow {
        margin: 0;
        font-size: 0.68rem;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #92400e;
        font-weight: 700;
    }
    .dark .rg-order-guide__eyebrow { color: #f0d7a4; }
    .rg-order-guide__title {
        margin: 0.15rem 0 0;
        font-size: 0.95rem;
        font-weight: 700;
        color: #1c1917;
    }
    .dark .rg-order-guide__title { color: #f5f5f4; }
    .rg-order-guide__progress {
        flex-shrink: 0;
        font-size: 0.75rem;
        font-weight: 650;
        color: #92400e;
        background: rgba(176, 125, 43, 0.12);
        border-radius: 999px;
        padding: 0.3rem 0.65rem;
    }
    .dark .rg-order-guide__progress { color: #f0d7a4; background: rgba(226, 181, 106, 0.16); }

    .rg-order-guide__steps {
        list-style: none;
        margin: 0;
        padding: 0.75rem 0.85rem;
        display: grid;
        gap: 0.45rem;
    }
    @media (min-width: 900px) {
        .rg-order-guide__steps {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.55rem;
        }
    }
    .rg-order-guide__step {
        display: flex;
        gap: 0.55rem;
        align-items: flex-start;
        padding: 0.55rem 0.6rem;
        border-radius: 0.75rem;
        border: 1px solid transparent;
        background: rgba(0,0,0,0.02);
    }
    .dark .rg-order-guide__step { background: rgba(255,255,255,0.03); }
    .rg-order-guide__step.is-done {
        background: rgba(22, 163, 74, 0.08);
        border-color: rgba(22, 163, 74, 0.2);
    }
    .rg-order-guide__step.is-next {
        background: rgba(176, 125, 43, 0.1);
        border-color: rgba(176, 125, 43, 0.35);
        box-shadow: 0 0 0 1px rgba(176, 125, 43, 0.08);
    }
    .rg-order-guide__num {
        width: 1.55rem;
        height: 1.55rem;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.72rem;
        font-weight: 700;
        background: #e7e5e4;
        color: #44403c;
    }
    .dark .rg-order-guide__num { background: rgba(255,255,255,0.12); color: #e7e5e4; }
    .is-done .rg-order-guide__num { background: #16a34a; color: #fff; }
    .is-next .rg-order-guide__num { background: #b07d2b; color: #fff; }
    .rg-order-guide__copy {
        display: grid;
        gap: 0.1rem;
        min-width: 0;
    }
    .rg-order-guide__copy strong {
        font-size: 0.8rem;
        color: #1c1917;
    }
    .dark .rg-order-guide__copy strong { color: #f5f5f4; }
    .rg-order-guide__copy small {
        font-size: 0.7rem;
        color: #78716c;
        line-height: 1.3;
    }
    .dark .rg-order-guide__copy small { color: #cbb892; }

    .rg-order-guide__next {
        margin: 0;
        padding: 0.7rem 1rem 0.85rem;
        border-top: 1px solid rgba(176, 125, 43, 0.14);
        font-size: 0.8rem;
        color: #78716c;
        background: rgba(176, 125, 43, 0.05);
    }
    .dark .rg-order-guide__next { color: #cbb892; background: rgba(226, 181, 106, 0.06); }
    .rg-order-guide__next.is-complete {
        color: #166534;
        background: rgba(22, 163, 74, 0.08);
    }
    .dark .rg-order-guide__next.is-complete { color: #86efac; }
</style>
