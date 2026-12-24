<?php

namespace App\Models;

use App\Support\CustomerOrderPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerOrder extends Model
{
    use HasFactory;

    public const TYPE_READY_MADE = 'ready_made';

    public const TYPE_CUSTOM = 'custom';

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_TYPE_FULL = 'full';

    public const PAYMENT_TYPE_INSTALLMENT = 'installment';

    protected $fillable = [
        'code',
        'customer_id',
        'order_type',
        'status',
        'product_name',
        'quantity',
        'window_dimensions',
        'recommended_unit_price',
        'unit_selling_price',
        'total_amount',
        'payment_type',
        'amount_paid',
        'fully_paid_at',
        'notes',
        'created_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'window_dimensions' => 'array',
            'recommended_unit_price' => 'decimal:2',
            'unit_selling_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'fully_paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomerOrderItem::class);
    }

    public function materialItems(): HasMany
    {
        return $this->hasMany(CustomerOrderMaterialItem::class);
    }

    public function orderPayments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->orderBy('paid_at');
    }

    public function customOrderReport(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CustomOrderReport::class)->latestOfMany();
    }

    /** Relasi laporan custom yang masih aktif (menunggu, dikonfirmasi, atau sedang dikerjakan). */
    public function activeCustomOrderReport(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CustomOrderReport::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->whereIn('status', [
                CustomOrderReport::STATUS_PENDING,
                CustomOrderReport::STATUS_CONFIRMED,
                CustomOrderReport::STATUS_IN_PROGRESS,
            ]),
        );
    }

    /** Memeriksa apakah pesanan memiliki laporan custom yang belum selesai. */
    public function hasActiveCustomReport(): bool
    {
        if ($this->relationLoaded('activeCustomOrderReport')) {
            return $this->activeCustomOrderReport !== null;
        }

        return $this->activeCustomOrderReport()->exists();
    }

    /** Menentukan apakah pesanan custom dapat dilaporkan ke Bagian Produksi. */
    public function canSubmitCustomReport(): bool
    {
        return $this->isCustom()
            && $this->isPending()
            && ! $this->hasActiveCustomReport();
    }

    /** Memeriksa apakah pesanan bertipe barang jadi. */
    public function isReadyMade(): bool
    {
        return $this->order_type === self::TYPE_READY_MADE;
    }

    /** Memeriksa apakah pesanan bertipe custom. */
    public function isCustom(): bool
    {
        return $this->order_type === self::TYPE_CUSTOM;
    }

    /** Memeriksa apakah pesanan masih menunggu konfirmasi. */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Menentukan apakah data pesanan masih boleh diubah. */
    public function isEditable(): bool
    {
        if ($this->isCustom() && $this->hasActiveCustomReport()) {
            return false;
        }

        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true);
    }

    /** Label tampilan untuk jenis pesanan. */
    public function getOrderTypeLabelAttribute(): string
    {
        return match ($this->order_type) {
            self::TYPE_READY_MADE => 'Barang Jadi',
            self::TYPE_CUSTOM => 'Custom',
            default => $this->order_type,
        };
    }

    /** Label tampilan untuk status pesanan. */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_CONFIRMED => 'Dikonfirmasi',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    /** Label tampilan untuk tipe pembayaran (lunas atau dicicil). */
    public function getPaymentTypeLabelAttribute(): string
    {
        return match ($this->payment_type) {
            self::PAYMENT_TYPE_FULL => 'Lunas',
            self::PAYMENT_TYPE_INSTALLMENT => 'Dicicil',
            default => $this->payment_type ?? '-',
        };
    }

    /** Label tampilan untuk status pembayaran pesanan. */
    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'partial' => 'Belum Lunas',
            'unpaid' => 'Belum Bayar',
            default => '-',
        };
    }

    /** Menghitung status pembayaran: lunas, sebagian, atau belum bayar. */
    public function getPaymentStatusAttribute(): string
    {
        if ((float) $this->total_amount <= 0) {
            return 'unpaid';
        }

        if (CustomerOrderPayment::isFullyPaid($this)) {
            return 'paid';
        }

        if ((float) $this->amount_paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    /** Menghitung sisa tagihan yang belum dibayar. */
    public function getRemainingAmountAttribute(): float
    {
        return CustomerOrderPayment::remainingAmount($this);
    }

    /** Memeriksa apakah pembayaran pesanan menggunakan skema cicilan. */
    public function isInstallment(): bool
    {
        return $this->payment_type === self::PAYMENT_TYPE_INSTALLMENT;
    }

    /** Memeriksa apakah masih ada sisa pembayaran cicilan. */
    public function hasOutstandingPayment(): bool
    {
        return $this->isInstallment() && $this->remaining_amount > 0;
    }

    /**
     * Daftar ukuran jendela yang sudah dinormalisasi.
     *
     * @return list<array{width: float, height: float|null}>
     */
    public function normalizedWindowDimensions(): array
    {
        return collect($this->window_dimensions ?? [])
            ->map(function (mixed $item): ?array {
                if (! is_array($item)) {
                    return null;
                }

                $width = isset($item['width']) ? (float) $item['width'] : 0;

                if ($width <= 0) {
                    return null;
                }

                $height = isset($item['height']) && $item['height'] !== '' && $item['height'] !== null
                    ? (float) $item['height']
                    : null;

                return [
                    'width' => $width,
                    'height' => ($height !== null && $height > 0) ? $height : null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /** Ringkasan teks ukuran tiap jendela untuk tampilan. */
    public function windowDimensionsSummary(): ?string
    {
        $windows = $this->normalizedWindowDimensions();

        if ($windows === []) {
            return null;
        }

        return collect($windows)
            ->map(function (array $window, int $index): string {
                $label = 'Jendela ' . ($index + 1) . ': L '
                    . \App\Support\MaterialCategoryFields::formatMeasure($window['width']) . ' m';

                if ($window['height'] !== null) {
                    $label .= ' × T '
                        . \App\Support\MaterialCategoryFields::formatMeasure($window['height']) . ' m';
                }

                return $label;
            })
            ->implode(' · ');
    }

    /**
     * Ringkasan bahan dikelompokkan per jendela.
     *
     * @return list<array{window: int, label: string, materials: list<string>}>
     */
    public function materialsByWindowSummary(): array
    {
        $this->loadMissing(['materialItems.materialStock.material.unit']);

        $dimensions = $this->normalizedWindowDimensions();
        $grouped = $this->materialItems->groupBy(fn ($item) => $item->window_index ?: 1);
        $windowCount = max(
            (int) $this->quantity,
            count($dimensions),
            $grouped->keys()->filter()->max() ?: 0,
            1,
        );

        $rows = [];

        for ($i = 1; $i <= $windowCount; $i++) {
            $dim = $dimensions[$i - 1] ?? null;
            $label = "Jendela {$i}";

            if ($dim) {
                $label .= ' · L ' . \App\Support\MaterialCategoryFields::formatMeasure($dim['width']) . ' m';
                if ($dim['height'] !== null) {
                    $label .= ' × T ' . \App\Support\MaterialCategoryFields::formatMeasure($dim['height']) . ' m';
                }
            }

            $materials = ($grouped->get($i) ?? collect())
                ->map(function ($item): string {
                    $name = $item->materialStock?->material?->name ?? 'Bahan';
                    $qty = \App\Support\MaterialCategoryFields::formatMeasure($item->quantity_total);
                    $unit = $item->materialStock?->material?->unit?->code ?? '';

                    return "{$name} (penghabisan {$qty} {$unit})";
                })
                ->values()
                ->all();

            if ($i === 1 && $materials === []) {
                $materials = $this->materialItems
                    ->whereNull('window_index')
                    ->map(function ($item): string {
                        $name = $item->materialStock?->material?->name ?? 'Bahan';
                        $qty = \App\Support\MaterialCategoryFields::formatMeasure($item->quantity_total);
                        $unit = $item->materialStock?->material?->unit?->code ?? '';

                        return "{$name} · {$qty} {$unit}";
                    })
                    ->values()
                    ->all();
            }

            $rows[] = [
                'window' => $i,
                'label' => $label,
                'materials' => $materials,
            ];
        }

        return $rows;
    }

    /** Scope query pesanan yang masih menunggu atau dikonfirmasi. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
        ]);
    }
}
