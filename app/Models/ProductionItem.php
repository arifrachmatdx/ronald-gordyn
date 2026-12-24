<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'production_id',
        'material_stock_id',
        'quantity_per_unit',
        'quantity_used',
    ];

    protected function casts(): array
    {
        return [
            'quantity_per_unit' => 'decimal:2',
            'quantity_used' => 'decimal:2',
        ];
    }

    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    public function materialStock(): BelongsTo
    {
        return $this->belongsTo(MaterialStock::class);
    }
}
