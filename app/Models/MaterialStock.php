<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaterialStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_id',
        'purchase_price',
        'selling_price',
        'stock',
        'minimum_stock',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock' => 'decimal:2',
            'minimum_stock' => 'decimal:2',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /** Relasi pengadaan stok bahan yang masih berjalan untuk material ini. */
    public function activeProcurement(): HasOne
    {
        return $this->hasOne(StockProcurement::class)
            ->whereIn('status', [
                StockProcurement::STATUS_PENDING,
                StockProcurement::STATUS_APPROVED,
                StockProcurement::STATUS_PROCESSING,
            ])
            ->latestOfMany();
    }

    public function productionItems(): HasMany
    {
        return $this->hasMany(ProductionItem::class);
    }

    public function stockReductions(): HasMany
    {
        return $this->hasMany(ProductionStockReduction::class)->latest('reduced_at');
    }

    /** Memeriksa apakah stok bahan sudah di bawah atau sama dengan stok minimum. */
    public function isLowStock(): bool
    {
        return $this->stock <= $this->minimum_stock;
    }

    /** Memeriksa apakah stok bahan habis (nol). */
    public function isOutOfStock(): bool
    {
        return $this->stock === 0;
    }

    /** Menentukan apakah material perlu diajukan pengadaan stok. */
    public function requiresProcurement(): bool
    {
        return $this->isLowStock();
    }

    /** Scope query stok bahan yang memerlukan pengadaan. */
    public function scopeRequiringProcurement(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'minimum_stock');
    }
}
