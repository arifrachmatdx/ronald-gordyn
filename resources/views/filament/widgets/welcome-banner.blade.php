<x-filament-widgets::widget>
    <div class="rg-welcome">
        <span class="rg-welcome__glow rg-welcome__glow--1"></span>
        <span class="rg-welcome__glow rg-welcome__glow--2"></span>

        <div class="rg-welcome__row">
            <div class="rg-welcome__left">
                <div class="rg-mark">RG</div>
                <div>
                    <p class="rg-date">{{ $this->getTodayLabel() }}</p>
                    <h2 class="rg-greeting">{{ $this->getGreeting() }}, {{ $this->getUserName() }}</h2>
                    <p class="rg-desc">
                        {{ $this->getDescription() }}
                    </p>
                    <span class="rg-welcome__hint">{{ $this->getActionHint() }}</span>
                </div>
            </div>

            <div class="rg-chips">
                @if ($this->showOrderChip())
                    <div class="rg-chip">
                        <span class="rg-chip__num">{{ $this->getActiveOrders() }}</span>
                        <span class="rg-chip__label">{!! $this->getPrimaryChipLabel() !!}</span>
                    </div>
                @endif
                <div class="rg-chip">
                    <span class="rg-chip__num">{{ $this->getAttentionCount() }}</span>
                    <span class="rg-chip__label">{!! $this->getAttentionLabel() !!}</span>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
