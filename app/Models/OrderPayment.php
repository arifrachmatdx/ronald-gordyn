<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class OrderPayment extends Model
{
    use HasFactory;

    protected $table = 'customer_order_payments';

    public const KIND_FULL = 'full';

    public const KIND_DOWN_PAYMENT = 'down_payment';

    public const KIND_INSTALLMENT = 'installment';

    protected $fillable = [
        'customer_order_id',
        'payment_kind',
        'amount',
        'proof_path',
        'notes',
        'recorded_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function customerOrder(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** Label tampilan jenis pembayaran (lunas, DP, atau cicilan). */
    public function getPaymentKindLabelAttribute(): string
    {
        return match ($this->payment_kind) {
            self::KIND_FULL => 'Pelunasan Penuh',
            self::KIND_DOWN_PAYMENT => 'DP (50%)',
            self::KIND_INSTALLMENT => 'Cicilan',
            default => $this->payment_kind,
        };
    }

    /** Memeriksa apakah bukti pembayaran tersedia dan dapat ditampilkan. */
    public function hasViewableProof(): bool
    {
        return filled($this->proof_path)
            && Storage::disk('public')->exists($this->proof_path);
    }

    /** URL publik bukti pembayaran jika file tersedia di storage. */
    public function getProofUrlAttribute(): ?string
    {
        if (! $this->hasViewableProof()) {
            return null;
        }

        return Storage::disk('public')->url($this->proof_path);
    }
}
