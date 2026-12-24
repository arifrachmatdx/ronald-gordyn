@php
    /** @var list<array{material_name: string, unit: string, quantity_needed: int, quantity_available: int, shortfall: int}> $shortfalls */
@endphp

@if ($shortfalls !== [])
    <div class="rg-shortage-alert">
        <div class="rg-shortage-alert__header">
            <span class="rg-shortage-alert__icon" aria-hidden="true">⚠️</span>
            <div>
                <h3 class="rg-shortage-alert__title">Stok bahan tidak mencukupi</h3>
                <p class="rg-shortage-alert__desc">
                    Produksi tidak dapat diajukan. Ajukan bahan berikut terlebih dahulu di menu Restock.
                </p>
            </div>
        </div>

        <ul class="rg-shortage-alert__list">
            @foreach ($shortfalls as $item)
                <li class="rg-shortage-alert__item">
                    <div class="rg-shortage-alert__info">
                        <strong>{{ $item['material_name'] }}</strong>
                        <span>
                            Butuh {{ number_format($item['quantity_needed'], 0, ',', '.') }} {{ $item['unit'] }},
                            tersedia {{ number_format($item['quantity_available'], 0, ',', '.') }} {{ $item['unit'] }}
                            (kurang {{ number_format($item['shortfall'], 0, ',', '.') }} {{ $item['unit'] }})
                        </span>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif
