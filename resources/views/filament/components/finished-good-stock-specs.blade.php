@php
    $stockId = (int) ($stockId ?? 0);
    $stock = $stockId > 0
        ? \App\Models\FinishedGoodStock::query()->find($stockId)
        : null;

    $composition = [];
    if ($stock) {
        $items = \App\Support\ProductionFlow::referenceItemsForFinishedGoodStock($stock);
        $stockIds = collect($items)->pluck('material_stock_id')->filter()->unique()->values();
        $materials = $stockIds->isNotEmpty()
            ? \App\Models\MaterialStock::query()
                ->with(['material.unit', 'material.category', 'material.subCategory'])
                ->whereIn('id', $stockIds)
                ->get()
                ->keyBy('id')
            : collect();

        foreach ($items as $item) {
            $materialStock = $materials->get((int) ($item['material_stock_id'] ?? 0));
            $material = $materialStock?->material;
            if (! $material) {
                continue;
            }

            $qty = \App\Support\MaterialCategoryFields::formatMeasure($item['quantity_per_unit'] ?? 0);
            $unit = $material->unit?->code ?? '';
            $line = $material->name . ' · ' . $qty . ($unit !== '' ? " {$unit}" : '') . '/unit';

            if (filled($material->category?->name)) {
                $line .= ' · ' . $material->category->name;
            }

            $dims = \App\Support\MaterialCategoryFields::formatFabricDimensions($material);
            if (filled($dims)) {
                $line .= ' · ' . $dims;
            }

            $composition[] = $line;
        }
    }
@endphp

@if (! $stock)
    <div class="rg-material-specs rg-material-specs--empty">
        Pilih barang jadi untuk melihat spesifikasi.
    </div>
@else
    <div class="rg-material-specs">
        <div class="rg-material-specs__title">Spesifikasi Barang Jadi</div>
        <div class="rg-material-specs__name">{{ $stock->product_name }}</div>
        <dl class="rg-material-specs__grid">
            <div class="rg-material-specs__row">
                <dt>Stok</dt>
                <dd>{{ number_format((int) $stock->stock, 0, ',', '.') }} unit</dd>
            </div>
            <div class="rg-material-specs__row">
                <dt>Harga / Unit</dt>
                <dd>Rp {{ number_format((float) $stock->unit_selling_price, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <div class="rg-material-specs__title" style="margin-top: 0.7rem;">Komposisi Bahan</div>
        @if ($composition === [])
            <p class="rg-material-specs--empty" style="margin: 0.25rem 0 0; border: 0; padding: 0; background: transparent;">
                Belum ada riwayat produksi. Komposisi muncul setelah barang jadi pernah diproduksi (kain & perlengkapan).
            </p>
        @else
            <ul style="margin: 0.35rem 0 0; padding-left: 1.1rem; display: grid; gap: 0.2rem; font-size: 0.8rem;">
                @foreach ($composition as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
