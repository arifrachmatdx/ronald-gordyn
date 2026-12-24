<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Production extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const WORK_QUEUED = 'queued';

    public const WORK_CUTTING = 'cutting';

    public const WORK_SEWING = 'sewing';

    public const WORK_FINISHING = 'finishing';

    public const WORK_READY = 'ready';

    /** Mengembalikan daftar status produksi yang masih berjalan. */
    /** @return list<string> */
    public static function activeStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_PROCESSING,
        ];
    }

    /** Mengembalikan daftar status produksi yang sudah selesai atau dibatalkan. */
    /** @return list<string> */
    public static function historyStatuses(): array
    {
        return [
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    /** Scope query produksi yang masih aktif. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::activeStatuses());
    }

    /** Scope query produksi yang sudah masuk riwayat. */
    public function scopeHistory(Builder $query): Builder
    {
        return $query->whereIn('status', self::historyStatuses());
    }

    /** Scope query produksi yang sudah selesai. */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /** Scope query produksi yang menunggu atau sedang dikerjakan Bagian Produksi. */
    public function scopeWarehouseQueue(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_APPROVED,
            self::STATUS_IN_PROGRESS,
        ]);
    }

    /** Scope query produksi yang dipantau owner setelah disetujui. */
    public function scopeOwnerTracked(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_APPROVED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_PROCESSING,
        ]);
    }

    protected $fillable = [
        'code',
        'product_name',
        'quantity',
        'recommended_unit_price',
        'unit_selling_price',
        'finished_good_stock_id',
        'finished_good_restock_id',
        'status',
        'work_status',
        'work_notes',
        'confirmed_by',
        'confirmed_at',
        'notes',
        'submitted_by',
        'rejection_reason',
        'produced_by',
        'produced_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'recommended_unit_price' => 'decimal:2',
            'unit_selling_price' => 'decimal:2',
            'produced_at' => 'datetime',
            'processed_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    /** Menghitung total harga jual berdasarkan harga per unit dan jumlah. */
    public function getTotalSellingPriceAttribute(): float
    {
        return round((float) $this->unit_selling_price * (int) $this->quantity, 2);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function producedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'produced_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function finishedGoodStock(): BelongsTo
    {
        return $this->belongsTo(FinishedGoodStock::class);
    }

    public function finishedGoodRestock(): BelongsTo
    {
        return $this->belongsTo(FinishedGoodRestock::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductionItem::class);
    }

    public function stockReductions(): HasMany
    {
        return $this->hasMany(ProductionStockReduction::class);
    }

    public function productionReports(): HasMany
    {
        return $this->hasMany(ProductionReport::class);
    }

    /** Relasi laporan pengajuan produksi yang masih menunggu persetujuan. */
    public function pendingReport(): HasOne
    {
        return $this->hasOne(ProductionReport::class)
            ->where('type', ProductionReport::TYPE_REQUEST)
            ->where('status', ProductionReport::STATUS_PENDING)
            ->latestOfMany();
    }

    /** Relasi laporan penyelesaian produksi yang menunggu penerimaan owner. */
    public function pendingCompletionReport(): HasOne
    {
        return $this->hasOne(ProductionReport::class)
            ->where('type', ProductionReport::TYPE_COMPLETION)
            ->where('status', ProductionReport::STATUS_PENDING)
            ->latestOfMany();
    }

    /** Memeriksa apakah ada laporan pengajuan produksi yang belum ditinjau. */
    public function hasPendingReport(): bool
    {
        return $this->productionReports()
            ->where('type', ProductionReport::TYPE_REQUEST)
            ->where('status', ProductionReport::STATUS_PENDING)
            ->exists();
    }

    /** Memeriksa apakah ada laporan penyelesaian yang menunggu penerimaan owner. */
    public function hasPendingCompletionReport(): bool
    {
        if ($this->relationLoaded('pendingCompletionReport')) {
            return $this->pendingCompletionReport !== null;
        }

        return $this->pendingCompletionReport()->exists();
    }

    /** Menentukan apakah produksi dapat diajukan laporan ke owner. */
    public function canSubmitReport(): bool
    {
        return $this->status === self::STATUS_PENDING && ! $this->hasPendingReport();
    }

    /** Menentukan apakah bagian produksi dapat mengonfirmasi antrian produksi. */
    public function canConfirmWarehouse(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->isWarehouseQueued()
            && blank($this->confirmed_by);
    }

    /** Menentukan apakah pengerjaan produksi dapat dimulai oleh Bagian Produksi. */
    public function canStartWork(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->isWarehouseQueued()
            && filled($this->confirmed_by);
    }

    /** Memeriksa apakah produksi masih menunggu konfirmasi atau antrian Bagian Produksi. */
    public function isWarehouseQueued(): bool
    {
        return $this->work_status === null || $this->work_status === self::WORK_QUEUED;
    }

    /** Menentukan apakah status pengerjaan produksi boleh diperbarui. */
    public function canUpdateWorkStatus(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    /** Menentukan apakah laporan penyelesaian dapat dikirim ke owner. */
    public function canSubmitCompletionReport(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS
            && $this->work_status === self::WORK_READY
            && ! $this->hasPendingCompletionReport();
    }

    /** Memeriksa apakah produksi masih dalam tahap aktif. */
    public function isActive(): bool
    {
        return in_array($this->status, self::activeStatuses(), true);
    }

    /** Label tampilan status produksi dengan konteks alur Bagian Produksi. */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Persetujuan',
            self::STATUS_APPROVED => filled($this->confirmed_by) ? 'Menunggu Pengerjaan' : 'Menunggu Produksi',
            self::STATUS_IN_PROGRESS => $this->work_status === self::WORK_READY
                ? ($this->hasPendingCompletionReport() ? 'Selesai (Menunggu Pegawai)' : 'Siap Dilaporkan')
                : 'Sedang Dikerjakan Produksi',
            self::STATUS_PROCESSING => 'Menunggu Produksi',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    /** Label tampilan untuk tahap pengerjaan di Bagian Produksi. */
    public function getWorkStatusLabelAttribute(): string
    {
        return match ($this->work_status) {
            null => $this->status === self::STATUS_APPROVED ? 'Antrian Produksi' : '-',
            self::WORK_QUEUED => 'Antrian Produksi',
            self::WORK_CUTTING => 'Pemotongan',
            self::WORK_SEWING => 'Penjahitan',
            self::WORK_FINISHING => 'Finishing',
            self::WORK_READY => 'Selesai (Menunggu Pegawai)',
            default => '-',
        };
    }

    /** Opsi tahap pengerjaan produksi yang dapat dipilih Bagian Produksi. */
    public static function workStatusOptions(): array
    {
        return [
            self::WORK_CUTTING => 'Pemotongan',
            self::WORK_SEWING => 'Penjahitan',
            self::WORK_FINISHING => 'Finishing',
            self::WORK_READY => 'Selesai (Menunggu Pegawai)',
        ];
    }
}
