<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class MaterialSubCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_category_id',
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'material_category_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function materialStocks(): HasManyThrough
    {
        return $this->hasManyThrough(
            MaterialStock::class,
            Material::class,
            'material_sub_category_id',
            'material_id',
            'id',
            'id',
        );
    }

    public function totalStock(): float
    {
        return (float) $this->materialStocks()->sum('stock');
    }

    public function hasLowStock(): bool
    {
        return $this->materialStocks()
            ->whereColumn('material_stocks.stock', '<=', 'material_stocks.minimum_stock')
            ->exists();
    }
}
