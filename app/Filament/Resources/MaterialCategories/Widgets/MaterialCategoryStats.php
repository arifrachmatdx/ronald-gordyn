<?php

namespace App\Filament\Resources\MaterialCategories\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\Material;
use App\Models\MaterialCategory;

class MaterialCategoryStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Kategori Bahan';
    }

    protected function getBoardDescription(): string
    {
        return 'Kelompokkan bahan (kain, rel, hook, benang) supaya form spesifikasi lebih jelas.';
    }

    protected function getBoardCards(): array
    {
        return [
            ['label' => 'Total kategori', 'value' => MaterialCategory::count(), 'meta' => 'Semua kategori', 'tone' => 'primary'],
            ['label' => 'Aktif', 'value' => MaterialCategory::where('is_active', true)->count(), 'meta' => 'Bisa dipilih', 'tone' => 'done'],
            ['label' => 'Total bahan', 'value' => Material::count(), 'meta' => 'Di semua kategori', 'tone' => 'type'],
        ];
    }
}
