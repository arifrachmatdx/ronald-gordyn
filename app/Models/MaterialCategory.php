<?php

namespace App\Models;

use App\Support\MaterialCategoryFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class MaterialCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'enabled_fields',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'enabled_fields' => 'array',
        ];
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function subCategories(): HasMany
    {
        return $this->hasMany(MaterialSubCategory::class);
    }

    public function materialStocks(): HasManyThrough
    {
        return $this->hasManyThrough(
            MaterialStock::class,
            Material::class,
            'material_category_id',
            'material_id',
            'id',
            'id',
        );
    }

    /**
     * @return list<string>
     */
    public function specificationFields(): array
    {
        return MaterialCategoryFields::fieldsForCategory($this);
    }

    /** Menentukan apakah field tertentu ditampilkan berdasarkan kategori material. */
    public function showsField(string $field): bool
    {
        return MaterialCategoryFields::isVisibleForRecord($this, $field);
    }
}
