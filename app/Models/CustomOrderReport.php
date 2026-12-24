<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomOrderReport extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    public const WORK_QUEUED = 'queued';

    public const WORK_CUTTING = 'cutting';

    public const WORK_SEWING = 'sewing';

    public const WORK_FINISHING = 'finishing';

    public const WORK_READY = 'ready';

    protected $fillable = [
        'code',
        'customer_order_id',
        'status',
        'work_status',
        'notes',
        'work_notes',
        'rejection_reason',
        'submitted_by',
        'confirmed_by',
        'confirmed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customerOrder(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /** Memeriksa apakah laporan custom masih menunggu konfirmasi Bagian Produksi. */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Memeriksa apakah laporan custom sudah dikonfirmasi Bagian Produksi. */
    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    /** Memeriksa apakah pesanan custom sedang dikerjakan Bagian Produksi. */
    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    /** Memeriksa apakah pesanan custom sudah selesai dikerjakan. */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /** Memeriksa apakah laporan custom ditolak oleh Bagian Produksi. */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /** Memeriksa apakah laporan custom masih dalam alur aktif. */
    public function isActive(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
            self::STATUS_IN_PROGRESS,
        ], true);
    }

    /** Menentukan apakah Bagian Produksi dapat mengonfirmasi laporan custom. */
    public function canConfirm(): bool
    {
        return $this->isPending();
    }

    /** Menentukan apakah pengerjaan pesanan custom dapat dimulai. */
    public function canStartWork(): bool
    {
        return $this->isConfirmed();
    }

    /** Menentukan apakah status pengerjaan pesanan custom boleh diperbarui. */
    public function canUpdateWorkStatus(): bool
    {
        return $this->isInProgress();
    }

    /** Menentukan apakah pesanan custom dapat diselesaikan setelah siap diambil. */
    public function canComplete(): bool
    {
        return $this->isInProgress() && $this->work_status === self::WORK_READY;
    }

    /** Label tampilan status laporan pesanan custom. */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Konfirmasi',
            self::STATUS_CONFIRMED => 'Dikonfirmasi',
            self::STATUS_IN_PROGRESS => 'Sedang Dikerjakan',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_REJECTED => 'Ditolak',
            default => $this->status,
        };
    }

    /** Label tampilan tahap pengerjaan pesanan custom. */
    public function getWorkStatusLabelAttribute(): string
    {
        return match ($this->work_status) {
            self::WORK_QUEUED => 'Antrian',
            self::WORK_CUTTING => 'Pemotongan',
            self::WORK_SEWING => 'Penjahitan',
            self::WORK_FINISHING => 'Finishing',
            self::WORK_READY => 'Selesai (Menunggu Pegawai)',
            default => '-',
        };
    }

    /** Opsi tahap pengerjaan pesanan custom yang dapat dipilih Bagian Produksi. */
    public static function workStatusOptions(): array
    {
        return [
            self::WORK_CUTTING => 'Pemotongan',
            self::WORK_SEWING => 'Penjahitan',
            self::WORK_FINISHING => 'Finishing',
            self::WORK_READY => 'Selesai (Menunggu Pegawai)',
        ];
    }

    /** Scope query laporan custom yang masih aktif. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
            self::STATUS_IN_PROGRESS,
        ]);
    }

    /** Scope query laporan custom yang sudah selesai atau ditolak. */
    public function scopeHistory(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_COMPLETED,
            self::STATUS_REJECTED,
        ]);
    }
}
