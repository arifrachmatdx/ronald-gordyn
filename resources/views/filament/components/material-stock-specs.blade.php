@php
    $stockId = (int) ($stockId ?? 0);
    $stock = $stockId > 0
        ? \App\Models\MaterialStock::query()
            ->with(['material.unit', 'material.category'])
            ->find($stockId)
        : null;
    $material = $stock?->material;
@endphp

@if (! $material)
    <div class="rg-material-specs rg-material-specs--empty">
        Pilih bahan untuk melihat spesifikasi.
    </div>
@else
    @php
        $unit = $material->unit?->code ?? '';
        $rows = [];

        if (filled($material->category?->name)) {
            $rows[] = ['label' => 'Kategori', 'value' => $material->category->name];
        }
        if (filled($material->brand)) {
            $rows[] = ['label' => 'Merek', 'value' => $material->brand];
        }
        if (filled($material->color)) {
            $rows[] = ['label' => 'Warna', 'value' => $material->color];
        }
        if (filled($material->pattern)) {
            $rows[] = ['label' => 'Motif', 'value' => $material->pattern];
        }
        if (filled($material->length_cm)) {
            $rows[] = [
                'label' => 'Tinggi',
                'value' => \App\Support\MaterialCategoryFields::formatMeasure($material->length_cm) . ' m',
            ];
        }
        if (filled($material->width_cm)) {
            $rows[] = [
                'label' => 'Lebar',
                'value' => \App\Support\MaterialCategoryFields::formatMeasure($material->width_cm) . ' m',
            ];
        }

        $rows[] = [
            'label' => 'Stok',
            'value' => \App\Support\MaterialCategoryFields::formatMeasure($stock->stock)
                . ($unit !== '' ? " {$unit}" : ''),
        ];
        $rows[] = [
            'label' => 'Harga Satuan',
            'value' => 'Rp ' . number_format((float) $stock->selling_price, 0, ',', '.'),
        ];
    @endphp

    <div class="rg-material-specs">
        <div class="rg-material-specs__title">Spesifikasi Bahan</div>
        <div class="rg-material-specs__name">{{ $material->name }}</div>
        <dl class="rg-material-specs__grid">
            @foreach ($rows as $row)
                <div class="rg-material-specs__row">
                    <dt>{{ $row['label'] }}</dt>
                    <dd>{{ $row['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@endif

<style>
    .rg-material-specs {
        margin-top: 0.35rem;
        padding: 0.75rem 0.9rem;
        border-radius: 0.75rem;
        border: 1px solid rgba(176, 125, 43, 0.28);
        background: rgba(176, 125, 43, 0.06);
    }
    .dark .rg-material-specs {
        background: rgba(226, 181, 106, 0.08);
        border-color: rgba(226, 181, 106, 0.28);
    }
    .rg-material-specs--empty {
        color: #78716c;
        font-size: 0.8rem;
        border-style: dashed;
    }
    .dark .rg-material-specs--empty { color: #cbb892; }
    .rg-material-specs__title {
        font-size: 0.68rem;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #92400e;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    .dark .rg-material-specs__title { color: #f0d7a4; }
    .rg-material-specs__name {
        font-size: 0.9rem;
        font-weight: 650;
        margin-bottom: 0.55rem;
        color: #1c1917;
    }
    .dark .rg-material-specs__name { color: #f5f5f4; }
    .rg-material-specs__grid {
        display: grid;
        gap: 0.3rem;
        margin: 0;
    }
    .rg-material-specs__row {
        display: grid;
        grid-template-columns: 7.5rem 1fr;
        gap: 0.5rem;
        font-size: 0.8rem;
        line-height: 1.35;
    }
    .rg-material-specs__row dt {
        margin: 0;
        color: #78716c;
        font-weight: 500;
    }
    .dark .rg-material-specs__row dt { color: #cbb892; }
    .rg-material-specs__row dd {
        margin: 0;
        color: #1c1917;
        font-weight: 600;
    }
    .dark .rg-material-specs__row dd { color: #f5f5f4; }
</style>
