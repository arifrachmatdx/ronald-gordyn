<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinishedGoodRestockStockReduction extends Model
{
    use HasFactory;

    protected $fillable = [
        'finished_good_restock_id',
        'material_stock_id',
        'quantity_per_unit',
        'quantity_reduced',
        'stock_before',
        'stock_after',
        'reduced_by',
        'reduced_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_per_unit' => 'decimal:2',
            'quantity_reduced' => 'decimal:2',
            'stock_before' => 'decimal:2',
            'stock_after' => 'decimal:2',
            'reduced_at' => 'datetime',
        ];
    }

    public function finishedGoodRestock(): BelongsTo
    {
        return $this->belongsTo(FinishedGoodRestock::class);
    }

    public function materialStock(): BelongsTo
    {
        return $this->belongsTo(MaterialStock::class);
    }

    public function reducedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reduced_by');
    }
}
