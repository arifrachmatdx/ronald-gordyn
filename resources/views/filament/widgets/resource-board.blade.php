<x-filament-widgets::widget>
    @php
        $pollingInterval = $this->getPollingInterval();
    @endphp

    <div
        @if ($pollingInterval)
            wire:poll.{{ $pollingInterval }}
        @endif
        class="rg-resource"
    >
        <div class="rg-resource__hero">
            <h2 class="rg-resource__hero-title">{{ $this->getTitle() }}</h2>
            <p class="rg-resource__hero-desc">{!! $this->getDescription() !!}</p>
        </div>

        @if (count($this->getCards()) > 0)
            <div class="rg-resource__board" style="--rg-board-cols: {{ min(4, max(1, count($this->getCards()))) }}">
                @foreach ($this->getCards() as $card)
                    <div class="rg-resource__card rg-resource__card--{{ $card['tone'] }}">
                        <span class="rg-resource__card-label">{{ $card['label'] }}</span>
                        <span class="rg-resource__card-value">{{ $card['value'] }}</span>
                        @if (filled($card['meta']))
                            <span class="rg-resource__card-meta">{{ $card['meta'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
