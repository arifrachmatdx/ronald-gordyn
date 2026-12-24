<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'customer_order_id',
        'user_id',
        'role_name',
        'category',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function customerOrder(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function getActionLabelAttribute(): string
    {
        return \App\Support\ActivityLogger::actionLabel($this->action);
    }

    public function getReferenceLabelAttribute(): string
    {
        $props = $this->properties ?? [];

        if (filled($props['reference'] ?? null)) {
            return (string) $props['reference'];
        }

        if ($this->customerOrder?->code) {
            return (string) $this->customerOrder->code;
        }

        return '—';
    }

    public function getReferenceDetailAttribute(): ?string
    {
        $props = $this->properties ?? [];

        if (filled($props['product_name'] ?? null)) {
            return (string) $props['product_name'];
        }

        if (filled($props['entity'] ?? null)) {
            return (string) $props['entity'];
        }

        return $this->customerOrder?->customer?->name;
    }

    public function scopeForCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeForPeriod(Builder $query, string $period, ?string $from = null, ?string $to = null): Builder
    {
        return match ($period) {
            'today' => $query->whereBetween('created_at', [
                now()->startOfDay(),
                now()->endOfDay(),
            ]),
            'this_month' => $query->whereBetween('created_at', [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ]),
            'custom' => $query
                ->when(filled($from), fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
                ->when(filled($to), fn (Builder $q) => $q->whereDate('created_at', '<=', $to)),
            default => $query,
        };
    }
}
