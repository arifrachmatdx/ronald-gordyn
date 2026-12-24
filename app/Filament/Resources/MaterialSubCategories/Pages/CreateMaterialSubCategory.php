<?php

namespace App\Filament\Resources\MaterialSubCategories\Pages;

use App\Filament\Resources\MaterialSubCategories\MaterialSubCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMaterialSubCategory extends CreateRecord
{
    protected static string $resource = MaterialSubCategoryResource::class;

    protected static ?string $title = 'Tambah Sub-kategori Bahan';

    public function getSubheading(): ?string
    {
        return 'Pilih kategori induk, lalu isi nama sub-kategori untuk mengelompokkan varian bahan.';
    }
}
