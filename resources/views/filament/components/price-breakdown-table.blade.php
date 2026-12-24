@php
    /** @var list<array{name: string, quantity_per_unit: int|float, unit_price: float, subtotal: float, unit: string}> $breakdown */
    /** @var string $mode 'per_unit' (produksi) | 'total' (pesanan custom) */
    $mode = $mode ?? 'per_unit';
    $isTotalMode = $mode === 'total';
    $totalCost = collect($breakdown)->sum('subtotal');
    $productionQty = max(1, (int) ($quantity ?? 1));
    $windows = max(0, (int) ($windows ?? $meters ?? 0));
    $grandTotal = $isTotalMode ? $totalCost : ($totalCost * $productionQty);
    $hasMultipleUnits = ! $isTotalMode && $productionQty > 1;
    $recommendedPerMeter = ($isTotalMode && $windows > 0 && $totalCost > 0)
        ? round($totalCost / $windows, 2)
        : 0;
@endphp

<div class="rg-price-breakdown">
    @if ($breakdown === [])
        <div class="rg-price-breakdown__empty">
            <p>
                @if ($isTotalMode)
                    Pilih bahan dan isi total penghabisan untuk melihat rincian biaya.
                @else
                    Pilih bahan dan isi jumlah per unit untuk melihat rincian biaya.
                @endif
            </p>
        </div>
    @else
        <div class="rg-price-breakdown__card">
            @if (! empty($title))
                <div class="rg-price-breakdown__header">
                    <h3 class="rg-price-breakdown__title">{{ $title }}</h3>
                    <span class="rg-price-breakdown__badge">{{ count($breakdown) }} bahan</span>
                </div>
            @endif

            <div class="rg-price-breakdown__scroll">
                <table class="rg-price-breakdown__table">
                    <thead>
                        <tr>
                            <th class="rg-price-breakdown__col-no">#</th>
                            <th class="rg-price-breakdown__col-name">Bahan</th>
                            <th class="rg-price-breakdown__col-num">
                                {{ $isTotalMode ? 'Total Penghabisan' : 'Jumlah / Unit' }}
                            </th>
                            @if ($hasMultipleUnits)
                                <th class="rg-price-breakdown__col-num">Total Kebutuhan</th>
                            @endif
                            <th class="rg-price-breakdown__col-num">Harga Satuan</th>
                            <th class="rg-price-breakdown__col-num">
                                {{ $isTotalMode ? 'Subtotal' : 'Subtotal / Unit' }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($breakdown as $index => $item)
                            @php
                                $unit = $item['unit'] !== '' ? " {$item['unit']}" : '';
                                $totalNeeded = $item['quantity_per_unit'] * $productionQty;
                            @endphp
                            <tr>
                                <td class="rg-price-breakdown__col-no">{{ $index + 1 }}</td>
                                <td class="rg-price-breakdown__col-name">{{ $item['name'] }}</td>
                                <td class="rg-price-breakdown__col-num">
                                    <span class="rg-price-breakdown__qty">{{ \App\Support\MaterialCategoryFields::formatMeasure($item['quantity_per_unit']) }}{{ $unit }}</span>
                                </td>
                                @if ($hasMultipleUnits)
                                    <td class="rg-price-breakdown__col-num">
                                        <span class="rg-price-breakdown__qty rg-price-breakdown__qty--total">{{ \App\Support\MaterialCategoryFields::formatMeasure($totalNeeded) }}{{ $unit }}</span>
                                    </td>
                                @endif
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
                        @if ($isTotalMode)
                            <tr class="rg-price-breakdown__foot-row">
                                <td colspan="4" class="rg-price-breakdown__foot-label">
                                    Total Biaya Bahan
                                </td>
                                <td class="rg-price-breakdown__col-num rg-price-breakdown__money rg-price-breakdown__money--highlight">
                                    Rp {{ number_format($totalCost, 0, ',', '.') }}
                                </td>
                            </tr>
                            @if ($recommendedPerMeter > 0)
                                <tr class="rg-price-breakdown__foot-row rg-price-breakdown__foot-row--grand">
                                    <td colspan="4" class="rg-price-breakdown__foot-label">
                                        Rekomendasi Harga per Meter
                                        <strong>(÷ {{ number_format($windows, 0, ',', '.') }} jendela)</strong>
                                    </td>
                                    <td class="rg-price-breakdown__col-num rg-price-breakdown__money rg-price-breakdown__money--grand">
                                        Rp {{ number_format($recommendedPerMeter, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endif
                        @else
                            <tr class="rg-price-breakdown__foot-row">
                                <td colspan="{{ $hasMultipleUnits ? 5 : 4 }}" class="rg-price-breakdown__foot-label">
                                    Harga per Unit
                                </td>
                                <td class="rg-price-breakdown__col-num rg-price-breakdown__money rg-price-breakdown__money--highlight">
                                    Rp {{ number_format($totalCost, 0, ',', '.') }}
                                </td>
                            </tr>
                            @if ($hasMultipleUnits)
                                <tr class="rg-price-breakdown__foot-row rg-price-breakdown__foot-row--grand">
                                    <td colspan="5" class="rg-price-breakdown__foot-label">
                                        Total Produksi <strong>{{ number_format($productionQty, 0, ',', '.') }} unit</strong>
                                    </td>
                                    <td class="rg-price-breakdown__col-num rg-price-breakdown__money rg-price-breakdown__money--grand">
                                        Rp {{ number_format($grandTotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endif
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
