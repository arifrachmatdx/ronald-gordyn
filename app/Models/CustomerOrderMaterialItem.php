<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerOrderMaterialItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_order_id',
        'window_index',
        'material_stock_id',
        'quantity_per_unit',
        'quantity_total',
        'unit_selling_price',
    ];

    protected function casts(): array
    {
        return [
            'window_index' => 'integer',
            'quantity_per_unit' => 'decimal:2',
            'quantity_total' => 'decimal:2',
            'unit_selling_price' => 'decimal:2',
        ];
    }

    public function customerOrder(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class);
    }

    public function materialStock(): BelongsTo
    {
        return $this->belongsTo(MaterialStock::class);
    }
}
