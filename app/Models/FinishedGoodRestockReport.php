<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinishedGoodRestockReport extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const TYPE_REQUEST = 'request';

    public const TYPE_COMPLETION = 'completion';

    /** Scope query laporan restock yang masih membutuhkan tindakan. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('status', self::STATUS_PENDING)
                ->orWhere(function (Builder $query): void {
                    $query->where('status', self::STATUS_APPROVED)
                        ->where(function (Builder $query): void {
                            $query->where('type', self::TYPE_REQUEST)
                                ->orWhereNull('type');
                        })
                        ->whereHas(
                            'finishedGoodRestock',
                            fn (Builder $query): Builder => $query->where(
                                'status',
                                FinishedGoodRestock::STATUS_APPROVED,
                            ),
                        );
                });
        });
    }

    /** Scope query laporan restock yang menunggu persetujuan owner. */
    public function scopeNeedsOwnerAction(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /** Scope query laporan restock yang sudah masuk riwayat. */
    public function scopeHistory(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('status', self::STATUS_REJECTED)
                ->orWhere(function (Builder $query): void {
                    $query->where('status', self::STATUS_APPROVED)
                        ->whereHas(
                            'finishedGoodRestock',
                            fn (Builder $query): Builder => $query->where(
                                'status',
                                '!=',
                                FinishedGoodRestock::STATUS_APPROVED,
                            ),
                        );
                });
        });
    }

    protected $fillable = [
        'code',
        'type',
        'finished_good_restock_id',
        'recommended_quantity',
        'quantity',
        'unit_selling_price',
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
            'unit_selling_price' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    /** Menghitung total harga jual laporan restock berdasarkan jumlah dan harga per unit. */
    public function getTotalSellingPriceAttribute(): float
    {
        return (float) $this->unit_selling_price * (int) $this->quantity;
    }

    public function finishedGoodRestock(): BelongsTo
    {
        return $this->belongsTo(FinishedGoodRestock::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Label tampilan status laporan restock dengan konteks tipe dan alur. */
    public function getStatusLabelAttribute(): string
    {
        if ($this->isCompletion()) {
            return match ($this->status) {
                self::STATUS_PENDING => 'Menunggu penerimaan Pegawai',
                self::STATUS_APPROVED => 'Stok Diterima',
                self::STATUS_REJECTED => 'Ditolak',
                default => $this->status,
            };
        }

        if ($this->isAwaitingProduction()) {
            return 'Menunggu Produksi';
        }

        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Persetujuan',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            default => $this->status,
        };
    }

    /** Label tampilan jenis laporan restock (pengajuan atau penyelesaian). */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_COMPLETION => 'Laporan Hasil Produksi',
            default => 'Pengajuan Restock',
        };
    }

    /** Memeriksa apakah laporan bertipe pengajuan restock. */
    public function isRequest(): bool
    {
        return blank($this->type) || $this->type === self::TYPE_REQUEST;
    }

    /** Memeriksa apakah laporan bertipe penyelesaian restock dari Bagian Produksi. */
    public function isCompletion(): bool
    {
        return $this->type === self::TYPE_COMPLETION;
    }

    /** Memeriksa apakah laporan restock masih menunggu tinjauan. */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Memeriksa apakah laporan restock sudah disetujui owner. */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /** Memeriksa apakah laporan pengajuan sudah disetujui dan menunggu konfirmasi Bagian Produksi. */
    public function isAwaitingProduction(): bool
    {
        return $this->isRequest()
            && $this->isApproved()
            && $this->finishedGoodRestock?->status === FinishedGoodRestock::STATUS_APPROVED;
    }
}
