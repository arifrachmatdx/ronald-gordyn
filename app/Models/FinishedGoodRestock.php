<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FinishedGoodRestock extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const CONDITION_OUT_OF_STOCK = 'habis';

    public const CONDITION_LOW_STOCK = 'menipis';

    public const WORK_QUEUED = 'queued';

    public const WORK_CUTTING = 'cutting';

    public const WORK_SEWING = 'sewing';

    public const WORK_FINISHING = 'finishing';

    public const WORK_READY = 'ready';

    /** Mengembalikan daftar status restock yang masih berjalan. */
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

    /** Mengembalikan daftar status restock yang sudah selesai atau dibatalkan. */
    /** @return list<string> */
    public static function historyStatuses(): array
    {
        return [
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    /** Scope query restock yang masih aktif. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::activeStatuses());
    }

    /** Scope query restock yang sudah masuk riwayat. */
    public function scopeHistory(Builder $query): Builder
    {
        return $query->whereIn('status', self::historyStatuses());
    }

    protected $fillable = [
        'code',
        'finished_good_stock_id',
        'production_id',
        'stock_snapshot',
        'minimum_stock_snapshot',
        'quantity_needed',
        'unit_selling_price',
        'stock_condition',
        'status',
        'work_status',
        'work_notes',
        'confirmed_by',
        'confirmed_at',
        'notes',
        'rejection_reason',
        'processed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'stock_snapshot' => 'integer',
            'minimum_stock_snapshot' => 'integer',
            'quantity_needed' => 'integer',
            'unit_selling_price' => 'decimal:2',
            'processed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** Menghitung total harga jual restock berdasarkan jumlah dan harga per unit. */
    public function getTotalSellingPriceAttribute(): float
    {
        if (blank($this->unit_selling_price) || blank($this->quantity_needed)) {
            return 0;
        }

        return (float) $this->unit_selling_price * (int) $this->quantity_needed;
    }

    public function finishedGoodStock(): BelongsTo
    {
        return $this->belongsTo(FinishedGoodStock::class);
    }

    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function restockReports(): HasMany
    {
        return $this->hasMany(FinishedGoodRestockReport::class);
    }

    public function stockReductions(): HasMany
    {
        return $this->hasMany(FinishedGoodRestockStockReduction::class);
    }

    /** Relasi laporan pengajuan restock yang masih menunggu persetujuan. */
    public function pendingReport(): HasOne
    {
        return $this->hasOne(FinishedGoodRestockReport::class)
            ->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
            ->where('status', FinishedGoodRestockReport::STATUS_PENDING)
            ->latestOfMany();
    }

    /** Relasi laporan penyelesaian restock yang menunggu penerimaan owner. */
    public function pendingCompletionReport(): HasOne
    {
        return $this->hasOne(FinishedGoodRestockReport::class)
            ->where('type', FinishedGoodRestockReport::TYPE_COMPLETION)
            ->where('status', FinishedGoodRestockReport::STATUS_PENDING)
            ->latestOfMany();
    }

    /** Relasi laporan pengajuan restock terakhir yang sudah disetujui. */
    public function latestApprovedReport(): HasOne
    {
        return $this->hasOne(FinishedGoodRestockReport::class)
            ->where('status', FinishedGoodRestockReport::STATUS_APPROVED)
            ->latestOfMany();
    }

    /** Memeriksa apakah ada laporan pengajuan restock yang belum ditinjau. */
    public function hasPendingReport(): bool
    {
        return $this->pendingReport()->exists();
    }

    /** Menentukan apakah restock dapat diajukan laporan ke owner. */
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

    /** Memeriksa apakah ada laporan penyelesaian yang menunggu penerimaan owner. */
    public function hasPendingCompletionReport(): bool
    {
        if ($this->relationLoaded('pendingCompletionReport')) {
            return $this->pendingCompletionReport !== null;
        }

        return $this->pendingCompletionReport()->exists();
    }

    /** Menentukan apakah laporan penyelesaian restock dapat dikirim ke owner. */
    public function canSubmitCompletionReport(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS
            && $this->work_status === self::WORK_READY
            && ! $this->hasPendingCompletionReport();
    }

    /** Menentukan apakah produksi dari restock dapat dimulai (saat ini dinonaktifkan). */
    public function canStartProduction(): bool
    {
        return false;
    }

    /** Menentukan apakah bagian produksi dapat mengonfirmasi antrian restock. */
    public function canConfirmWarehouse(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->isWarehouseQueued()
            && blank($this->confirmed_by);
    }

    /** Menentukan apakah pengerjaan restock dapat dimulai oleh Bagian Produksi. */
    public function canStartWork(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->isWarehouseQueued()
            && filled($this->confirmed_by);
    }

    /** Memeriksa apakah restock masih menunggu konfirmasi atau antrian Bagian Produksi. */
    public function isWarehouseQueued(): bool
    {
        return $this->work_status === null || $this->work_status === self::WORK_QUEUED;
    }

    /** Menentukan apakah status pengerjaan restock boleh diperbarui. */
    public function canUpdateWorkStatus(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    /** Memeriksa apakah restock berada di antrian Bagian Produksi (disetujui atau sedang dikerjakan). */
    public function isWarehouseQueue(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_IN_PROGRESS], true);
    }

    /** Scope query restock yang menunggu atau sedang dikerjakan Bagian Produksi. */
    public function scopeWarehouseQueue(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_APPROVED,
            self::STATUS_IN_PROGRESS,
        ]);
    }

    /** Scope query restock yang dipantau owner setelah disetujui. */
    public function scopeOwnerTracked(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_APPROVED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_PROCESSING,
        ]);
    }

    /** Scope query restock pending yang belum memiliki laporan pengajuan. */
    public function scopePendingWithoutReport(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PENDING)
            ->whereDoesntHave('restockReports', function (Builder $query): void {
                $query
                    ->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
                    ->where('status', FinishedGoodRestockReport::STATUS_PENDING);
            });
    }

    /** Scope query restock pending yang sudah memiliki laporan menunggu persetujuan. */
    public function scopePendingWithReport(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PENDING)
            ->whereHas('restockReports', function (Builder $query): void {
                $query
                    ->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
                    ->where('status', FinishedGoodRestockReport::STATUS_PENDING);
            });
    }

    /** Memeriksa apakah restock masih dalam tahap aktif. */
    public function isActive(): bool
    {
        return in_array($this->status, self::activeStatuses(), true);
    }

    /** Label tampilan status restock dengan konteks alur Bagian Produksi dan owner. */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => $this->resolvePendingStatusLabel(),
            self::STATUS_APPROVED => filled($this->confirmed_by) ? 'Menunggu Pengerjaan' : 'Menunggu Produksi',
            self::STATUS_IN_PROGRESS => $this->work_status === self::WORK_READY
                ? ($this->hasPendingCompletionReport() ? 'Selesai (Menunggu Pegawai)' : 'Siap Dilaporkan')
                : 'Sedang Dikerjakan Produksi',
            self::STATUS_PROCESSING => 'Sedang Diproduksi',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    /** Label tampilan untuk tahap pengerjaan restock di Bagian Produksi. */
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

    /** Opsi tahap pengerjaan restock yang dapat dipilih Bagian Produksi. */
    public static function workStatusOptions(): array
    {
        return [
            self::WORK_CUTTING => 'Pemotongan',
            self::WORK_SEWING => 'Penjahitan',
            self::WORK_FINISHING => 'Finishing',
            self::WORK_READY => 'Selesai (Menunggu Pegawai)',
        ];
    }

    /** Label tampilan kondisi stok barang jadi saat restock diajukan. */
    public function getStockConditionLabelAttribute(): string
    {
        return match ($this->stock_condition) {
            self::CONDITION_OUT_OF_STOCK => 'Habis',
            self::CONDITION_LOW_STOCK => 'Stok Menipis',
            default => $this->stock_condition,
        };
    }

    /** Menentukan label status untuk restock yang masih pending berdasarkan laporan. */
    protected function resolvePendingStatusLabel(): string
    {
        if ($this->hasPendingReport()) {
            return 'Menunggu persetujuan pemilik';
        }

        if (filled($this->rejection_reason)) {
            return 'Perlu Ajukan Ulang';
        }

        return 'Perlu Ajukan Laporan';
    }
}
