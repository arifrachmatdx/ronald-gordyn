@php
    use App\Support\Filament\ProductionKitchen;

    $record = $getRecord();
    $card = ProductionKitchen::cardData($record);
    $stages = ProductionKitchen::stages();
    $activeStage = $card['stage'] ?? null;
    $stageKeys = collect($stages)->pluck('key')->all();
    $activeIndex = $activeStage ? array_search($activeStage, $stageKeys, true) : false;
@endphp

<div class="rg-kitchen-card">
    <div class="rg-kitchen-card__header">
        <div class="rg-kitchen-card__header-copy">
            <p class="rg-kitchen-card__eyebrow">{{ $card['eyebrow'] }}</p>
            <h3 class="rg-kitchen-card__title">{{ $card['title'] }}</h3>
            @if (filled($card['code']))
                <p class="rg-kitchen-card__code">{{ $card['code'] }}</p>
            @endif
        </div>
        <div class="rg-kitchen-card__badges">
            @if (filled($card['workLabel']))
                <span class="rg-kitchen-card__badge rg-kitchen-card__badge--work">{{ $card['workLabel'] }}</span>
            @endif
            <span class="rg-kitchen-card__badge">{{ $card['status'] }}</span>
        </div>
    </div>

    @if ($card['meta'] !== [])
        <div class="rg-kitchen-card__meta">
            @foreach ($card['meta'] as $meta)
                <span>{{ $meta }}</span>
            @endforeach
        </div>
    @endif

    <div class="rg-kitchen-card__stages" aria-label="Tahapan dapur">
        @foreach ($stages as $index => $stage)
            @php
                $isDone = $activeIndex !== false && $index < $activeIndex;
                $isActive = $activeIndex !== false && $index === $activeIndex;
            @endphp
            <div @class([
                'rg-kitchen-card__stage',
                'is-done' => $isDone,
                'is-active' => $isActive,
            ])>
                <span class="rg-kitchen-card__stage-dot">{{ $isDone ? '✓' : ($index + 1) }}</span>
                <span class="rg-kitchen-card__stage-label">{{ $stage['label'] }}</span>
            </div>
        @endforeach
    </div>

    <div class="rg-kitchen-card__recipe">
        <p class="rg-kitchen-card__recipe-title">Bahan / Resep</p>

        @if ($card['windows'] !== [])
            <div class="rg-kitchen-card__windows">
                @foreach ($card['windows'] as $window)
                    <div class="rg-kitchen-card__window">
                        <strong>{{ $window['label'] }}</strong>
                        @if (($window['materials'] ?? []) === [])
                            <p class="rg-kitchen-card__muted">Belum ada bahan tercatat.</p>
                        @else
                            <ul>
                                @foreach ($window['materials'] as $material)
                                    <li>{{ $material }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif ($card['ingredients'] !== [])
            <ul class="rg-kitchen-card__ingredients">
                @foreach ($card['ingredients'] as $ingredient)
                    <li>{{ $ingredient }}</li>
                @endforeach
            </ul>
        @else
            <p class="rg-kitchen-card__muted">Resep bahan belum tersedia. Buka detail untuk melihat spesifikasi.</p>
        @endif
    </div>

    @if (filled($card['notes']))
        <div class="rg-kitchen-card__notes">
            <span>Catatan dapur</span>
            <p>{{ $card['notes'] }}</p>
        </div>
    @endif
</div>

<style>
    .rg-kitchen-card {
        display: grid;
        gap: 0.85rem;
        padding: 0.15rem 0.1rem 0.35rem;
    }
    .rg-kitchen-card__header {
        display: flex;
        justify-content: space-between;
        gap: 0.75rem;
        align-items: flex-start;
    }
    .rg-kitchen-card__eyebrow {
        margin: 0;
        font-size: 0.68rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        font-weight: 700;
        color: #92400e;
    }
    .dark .rg-kitchen-card__eyebrow { color: #f0d7a4; }
    .rg-kitchen-card__title {
        margin: 0.2rem 0 0;
        font-size: 1.05rem;
        font-weight: 750;
        line-height: 1.25;
        color: #1c1917;
    }
    .dark .rg-kitchen-card__title { color: #f5f5f4; }
    .rg-kitchen-card__code {
        margin: 0.2rem 0 0;
        font-size: 0.75rem;
        color: #78716c;
    }
    .dark .rg-kitchen-card__code { color: #cbb892; }
    .rg-kitchen-card__badges {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        justify-content: flex-end;
    }
    .rg-kitchen-card__badge {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 0.2rem 0.55rem;
        font-size: 0.68rem;
        font-weight: 650;
        background: rgba(176, 125, 43, 0.12);
        color: #78350f;
    }
    .rg-kitchen-card__badge--work {
        background: rgba(37, 99, 235, 0.12);
        color: #1d4ed8;
    }
    .dark .rg-kitchen-card__badge { background: rgba(226, 181, 106, 0.16); color: #f0d7a4; }
    .dark .rg-kitchen-card__badge--work { background: rgba(96, 165, 250, 0.18); color: #bfdbfe; }

    .rg-kitchen-card__meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem 0.75rem;
        font-size: 0.78rem;
        color: #57534e;
    }
    .dark .rg-kitchen-card__meta { color: #cbb892; }

    .rg-kitchen-card__stages {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.35rem;
    }
    .rg-kitchen-card__stage {
        display: grid;
        gap: 0.25rem;
        justify-items: center;
        text-align: center;
        opacity: 0.45;
    }
    .rg-kitchen-card__stage.is-done,
    .rg-kitchen-card__stage.is-active { opacity: 1; }
    .rg-kitchen-card__stage-dot {
        width: 1.45rem;
        height: 1.45rem;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.68rem;
        font-weight: 700;
        background: #e7e5e4;
        color: #44403c;
    }
    .is-done .rg-kitchen-card__stage-dot { background: #16a34a; color: #fff; }
    .is-active .rg-kitchen-card__stage-dot { background: #b07d2b; color: #fff; }
    .rg-kitchen-card__stage-label {
        font-size: 0.62rem;
        font-weight: 600;
        color: #57534e;
        line-height: 1.2;
    }
    .dark .rg-kitchen-card__stage-label { color: #cbb892; }

    .rg-kitchen-card__recipe {
        border: 1px dashed rgba(176, 125, 43, 0.35);
        border-radius: 0.85rem;
        padding: 0.7rem 0.8rem;
        background: rgba(176, 125, 43, 0.05);
    }
    .dark .rg-kitchen-card__recipe {
        background: rgba(226, 181, 106, 0.07);
        border-color: rgba(226, 181, 106, 0.28);
    }
    .rg-kitchen-card__recipe-title {
        margin: 0 0 0.45rem;
        font-size: 0.68rem;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        font-weight: 700;
        color: #92400e;
    }
    .dark .rg-kitchen-card__recipe-title { color: #f0d7a4; }
    .rg-kitchen-card__ingredients,
    .rg-kitchen-card__window ul {
        margin: 0;
        padding-left: 1.1rem;
        display: grid;
        gap: 0.25rem;
        font-size: 0.8rem;
        color: #292524;
        line-height: 1.35;
    }
    .dark .rg-kitchen-card__ingredients,
    .dark .rg-kitchen-card__window ul { color: #f5f5f4; }
    .rg-kitchen-card__windows { display: grid; gap: 0.55rem; }
    .rg-kitchen-card__window strong {
        display: block;
        margin-bottom: 0.25rem;
        font-size: 0.78rem;
        color: #78350f;
    }
    .dark .rg-kitchen-card__window strong { color: #f0d7a4; }
    .rg-kitchen-card__muted {
        margin: 0;
        font-size: 0.78rem;
        color: #a8a29e;
    }
    .rg-kitchen-card__notes {
        border-radius: 0.75rem;
        padding: 0.55rem 0.7rem;
        background: rgba(0,0,0,0.03);
    }
    .dark .rg-kitchen-card__notes { background: rgba(255,255,255,0.04); }
    .rg-kitchen-card__notes span {
        display: block;
        font-size: 0.65rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        color: #78716c;
        margin-bottom: 0.15rem;
    }
    .rg-kitchen-card__notes p {
        margin: 0;
        font-size: 0.8rem;
        color: #44403c;
        line-height: 1.4;
    }
    .dark .rg-kitchen-card__notes p { color: #e7e5e4; }

    /* Kartu di grid Filament */
    .fi-ta-record:has(.rg-kitchen-card) {
        border: 1px solid rgba(176, 125, 43, 0.22) !important;
        border-radius: 1rem !important;
        background: linear-gradient(180deg, #fffaf3 0%, #fff 55%) !important;
        box-shadow: 0 10px 28px -22px rgba(74, 52, 19, 0.55);
        padding: 0.85rem 0.95rem !important;
    }
    .dark .fi-ta-record:has(.rg-kitchen-card) {
        background: linear-gradient(180deg, rgba(226, 181, 106, 0.08) 0%, rgba(0,0,0,0.2) 60%) !important;
        border-color: rgba(226, 181, 106, 0.24) !important;
    }
</style>
