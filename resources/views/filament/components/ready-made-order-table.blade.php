@php
    /** @var list<array{name: string, quantity: float|int, unit_price: float, subtotal: float, stock: int|float|null, kind?: string, quantity_unit?: string}> $items */
    $grandTotal = collect($items)->sum('subtotal');
@endphp

<div class="rg-price-breakdown">
    @if ($items === [])
        <div class="rg-price-breakdown__empty">
            <p>Pilih barang jadi (dan bahan tambahan jika perlu) untuk melihat ringkasan pesanan.</p>
        </div>
    @else
        <div class="rg-price-breakdown__card">
            <div class="rg-price-breakdown__header">
                <h3 class="rg-price-breakdown__title">{{ $title ?? 'Ringkasan Pesanan' }}</h3>
                <span class="rg-price-breakdown__badge">{{ count($items) }} item</span>
            </div>

            <div class="rg-price-breakdown__scroll">
                <table class="rg-price-breakdown__table">
                    <thead>
                        <tr>
                            <th class="rg-price-breakdown__col-no">#</th>
                            <th class="rg-price-breakdown__col-name">Item</th>
                            <th class="rg-price-breakdown__col-num">Jumlah</th>
                            <th class="rg-price-breakdown__col-num">Harga / Unit</th>
                            <th class="rg-price-breakdown__col-num">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $index => $item)
                            @php
                                $qtyUnit = $item['quantity_unit'] ?? 'unit';
                                $isAddon = ($item['kind'] ?? '') === 'addon';
                            @endphp
                            <tr>
                                <td class="rg-price-breakdown__col-no">{{ $index + 1 }}</td>
                                <td class="rg-price-breakdown__col-name">
                                    {{ $item['name'] }}
                                    @if ($isAddon)
                                        <span class="rg-order-stock-hint">Bahan tambahan</span>
                                    @endif
                                    @if (isset($item['stock']))
                                        <span class="rg-order-stock-hint">
                                            Stok: {{ \App\Support\MaterialCategoryFields::formatMeasure($item['stock']) }}{{ $isAddon && $qtyUnit !== 'unit' ? " {$qtyUnit}" : ($isAddon ? '' : ' unit') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="rg-price-breakdown__col-num">
                                    <span class="rg-price-breakdown__qty">{{ \App\Support\MaterialCategoryFields::formatMeasure($item['quantity']) }} {{ $qtyUnit }}</span>
                                </td>
                                <td class="rg-price-breakdown__col-num rg-price-breakdown__money">
                                    Rp {{ number_format($item['unit_price'], 0, ',', '.') }}
                                </td>
                                <td class="rg-price-breakdown__col-num rg-price-breakdown__money rg-price-breakdown__money--strong">
                                    Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="rg-price-breakdown__foot-row rg-price-breakdown__foot-row--grand">
                            <td colspan="4" class="rg-price-breakdown__foot-label">
                                <strong>Total Pesanan</strong>
                            </td>
                            <td class="rg-price-breakdown__col-num rg-price-breakdown__money rg-price-breakdown__money--grand">
                                Rp {{ number_format($grandTotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
