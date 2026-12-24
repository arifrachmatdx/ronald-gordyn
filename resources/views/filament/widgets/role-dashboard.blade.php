<x-filament-widgets::widget>
    @php
        $pollingInterval = $this->getPollingInterval();
    @endphp

    <div
        @if ($pollingInterval)
            wire:poll.{{ $pollingInterval }}
        @endif
        class="rg-dash"
    >
        <div class="rg-dash__hero">
            <div class="rg-dash__hero-text">
                <p class="rg-dash__eyebrow">Ringkasan hari ini</p>
                <h2 class="rg-dash__title">{{ $this->getTitle() }}</h2>
                <p class="rg-dash__desc">{{ $this->getDescription() }}</p>
            </div>
        </div>

        @if (count($this->getCards()) > 0)
            <div class="rg-dash__board" style="--rg-dash-cols: {{ min(4, max(1, count($this->getCards()))) }}">
                @foreach ($this->getCards() as $card)
                    <div class="rg-dash__card rg-dash__card--{{ $card['tone'] }}">
                        <span class="rg-dash__card-label">{{ $card['label'] }}</span>
                        <span class="rg-dash__card-value">{{ $card['value'] }}</span>
                        @if (filled($card['meta']))
                            <span class="rg-dash__card-meta">{{ $card['meta'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="rg-dash__tip">
            <span class="rg-dash__tip-icon" aria-hidden="true">→</span>
            <p class="rg-dash__tip-text">{{ $this->getTip() }}</p>
        </div>
    </div>
</x-filament-widgets::widget>
