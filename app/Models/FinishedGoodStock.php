<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FinishedGoodStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_name',
        'stock',
        'minimum_stock',
        'unit_selling_price',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'minimum_stock' => 'integer',
            'unit_selling_price' => 'decimal:2',
        ];
    }

    public function restocks(): HasMany
    {
        return $this->hasMany(FinishedGoodRestock::class);
    }

    /** Relasi restock barang jadi yang masih berjalan untuk produk ini. */
    public function activeRestock(): HasOne
    {
        return $this->hasOne(FinishedGoodRestock::class)
            ->whereIn('status', FinishedGoodRestock::activeStatuses())
            ->latestOfMany();
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    /** Memeriksa apakah stok barang jadi sudah di bawah atau sama dengan stok minimum. */
    public function isLowStock(): bool
    {
        return $this->stock <= $this->minimum_stock;
    }

    /** Memeriksa apakah stok barang jadi habis (nol). */
    public function isOutOfStock(): bool
    {
        return $this->stock === 0;
    }

    /** Menentukan apakah barang jadi perlu diajukan restock. */
    public function requiresRestock(): bool
    {
        return $this->isLowStock();
    }

    /** Scope query stok barang jadi yang memerlukan restock. */
    public function scopeRequiringRestock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'minimum_stock');
    }

    /** Menghitung nilai total stok barang jadi berdasarkan harga jual per unit. */
    public function getTotalValueAttribute(): float
    {
        return round((float) $this->unit_selling_price * (int) $this->stock, 2);
    }
}
