<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Material extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_category_id',
        'material_sub_category_id',
        'unit_id',
        'code',
        'name',
        'brand',
        'color',
        'pattern',
        'width_cm',
        'length_cm',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'width_cm' => 'decimal:2',
            'length_cm' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'material_category_id');
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(MaterialSubCategory::class, 'material_sub_category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function materialStock(): HasOne
    {
        return $this->hasOne(MaterialStock::class);
    }

    /** Bahan lain dalam sub-kategori yang sama (beda merek/warna/varian). */
    public function siblingsInSubCategory(): Collection
    {
        if ($this->siblingsInSubCategoryCache !== null) {
            return $this->siblingsInSubCategoryCache;
        }

        if (blank($this->material_sub_category_id)) {
            return $this->siblingsInSubCategoryCache = collect();
        }

        return $this->siblingsInSubCategoryCache = static::query()
            ->with(['unit', 'materialStock', 'category'])
            ->where('material_sub_category_id', $this->material_sub_category_id)
            ->whereKeyNot($this->getKey())
            ->orderBy('name')
            ->get();
    }

    /** @var Collection<int, Material>|null */
    protected ?Collection $siblingsInSubCategoryCache = null;
}
