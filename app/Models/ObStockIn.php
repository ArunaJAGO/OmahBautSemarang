<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObStockIn extends Model
{
    protected $table = 'ob_stock_ins';

    protected $fillable = [
        'product_id',
        'quantity',
        'unit',
        'unit_cost',
        'stocked_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'unit_cost' => 'float',
            'stocked_at' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(ObProduct::class, 'product_id');
    }

    public function getTotalCostAttribute(): float
    {
        return (float) $this->quantity * (float) $this->unit_cost;
    }
}
