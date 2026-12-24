<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementReport extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /** Scope query laporan pengadaan yang masih membutuhkan tindakan. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('status', self::STATUS_PENDING)
                ->orWhere(function (Builder $query): void {
                    $query->where('status', self::STATUS_APPROVED)
                        ->whereHas(
                            'stockProcurement',
                            fn (Builder $query): Builder => $query->where(
                                'status',
                                StockProcurement::STATUS_APPROVED,
                            ),
                        );
                });
        });
    }

    /** Scope query laporan pengadaan yang sudah masuk riwayat. */
    public function scopeHistory(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('status', self::STATUS_REJECTED)
                ->orWhere(function (Builder $query): void {
                    $query->where('status', self::STATUS_APPROVED)
                        ->whereHas(
                            'stockProcurement',
                            fn (Builder $query): Builder => $query->where(
                                'status',
                                '!=',
                                StockProcurement::STATUS_APPROVED,
                            ),
                        );
                });
        });
    }

    protected $fillable = [
        'code',
        'stock_procurement_id',
        'supplier_id',
        'recommended_quantity',
        'quantity',
        'purchase_price',
        'status',
        'notes',
        'rejection_reason',
        'submitted_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'recommended_quantity' => 'integer',
            'quantity' => 'integer',
            'purchase_price' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    /** Menghitung total harga beli laporan pengadaan berdasarkan jumlah dan harga per unit. */
    public function getTotalPurchasePriceAttribute(): float
    {
        return (float) $this->purchase_price * (int) $this->quantity;
    }

    public function stockProcurement(): BelongsTo
    {
        return $this->belongsTo(StockProcurement::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Label tampilan status laporan pengadaan dengan konteks alur WhatsApp. */
    public function getStatusLabelAttribute(): string
    {
        if ($this->isAwaitingWhatsApp()) {
            return 'Menunggu WhatsApp';
        }

        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Persetujuan',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            default => $this->status,
        };
    }

    /** Memeriksa apakah laporan pengadaan masih menunggu tinjauan owner. */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Memeriksa apakah laporan pengadaan sudah disetujui owner. */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /** Memeriksa apakah laporan sudah disetujui dan menunggu pesan WhatsApp ke supplier. */
    public function isAwaitingWhatsApp(): bool
    {
        return $this->isApproved()
            && $this->stockProcurement?->status === StockProcurement::STATUS_APPROVED;
    }
}
