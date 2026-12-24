<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockProcurement extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_CANCELLED = 'cancelled';

    public const CONDITION_OUT_OF_STOCK = 'habis';

    public const CONDITION_LOW_STOCK = 'menipis';

    /** Mengembalikan daftar status pengadaan yang masih berjalan. */
    /** @return list<string> */
    public static function activeStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_PROCESSING,
        ];
    }

    /** Mengembalikan daftar status pengadaan yang sudah diterima atau dibatalkan. */
    /** @return list<string> */
    public static function historyStatuses(): array
    {
        return [
            self::STATUS_RECEIVED,
            self::STATUS_CANCELLED,
        ];
    }

    /** Scope query pengadaan stok yang masih aktif. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::activeStatuses());
    }

    /** Scope query pengadaan stok yang sudah masuk riwayat. */
    public function scopeHistory(Builder $query): Builder
    {
        return $query->whereIn('status', self::historyStatuses());
    }

    protected $fillable = [
        'code',
        'material_stock_id',
        'supplier_id',
        'stock_snapshot',
        'minimum_stock_snapshot',
        'quantity_needed',
        'purchase_price',
        'stock_condition',
        'status',
        'notes',
        'rejection_reason',
        'processed_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'stock_snapshot' => 'integer',
            'minimum_stock_snapshot' => 'integer',
            'quantity_needed' => 'integer',
            'purchase_price' => 'decimal:2',
            'processed_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /** Menghitung total harga beli pengadaan berdasarkan jumlah dan harga per unit. */
    public function getTotalPurchasePriceAttribute(): float
    {
        if (blank($this->purchase_price) || blank($this->quantity_needed)) {
            return 0;
        }

        return (float) $this->purchase_price * (int) $this->quantity_needed;
    }

    public function materialStock(): BelongsTo
    {
        return $this->belongsTo(MaterialStock::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function procurementReports(): HasMany
    {
        return $this->hasMany(ProcurementReport::class);
    }

    /** Relasi laporan pengadaan yang masih menunggu persetujuan. */
    public function pendingReport(): HasOne
    {
        return $this->hasOne(ProcurementReport::class)
            ->where('status', ProcurementReport::STATUS_PENDING)
            ->latestOfMany();
    }

    /** Relasi laporan pengadaan terakhir yang sudah disetujui. */
    public function latestApprovedReport(): HasOne
    {
        return $this->hasOne(ProcurementReport::class)
            ->where('status', ProcurementReport::STATUS_APPROVED)
            ->latestOfMany();
    }

    /** Memeriksa apakah ada laporan pengadaan yang belum ditinjau owner. */
    public function hasPendingReport(): bool
    {
        return $this->pendingReport()->exists();
    }

    /** Menentukan apakah pengadaan dapat diajukan laporan ke owner. */
    public function canSubmitReport(): bool
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        if ($this->relationLoaded('pendingReport')) {
            return $this->pendingReport === null;
        }

        return ! $this->hasPendingReport();
    }

    /** Memeriksa apakah pengadaan masih dalam tahap aktif. */
    public function isActive(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_PROCESSING,
        ], true);
    }

    /** Label tampilan status pengadaan stok bahan. */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_PROCESSING => 'Sedang Dipesan',
            self::STATUS_RECEIVED => 'Diterima',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    /** Label tampilan kondisi stok bahan saat pengadaan diajukan. */
    public function getStockConditionLabelAttribute(): string
    {
        return match ($this->stock_condition) {
            self::CONDITION_OUT_OF_STOCK => 'Habis',
            self::CONDITION_LOW_STOCK => 'Stok Menipis',
            default => $this->stock_condition,
        };
    }
}
