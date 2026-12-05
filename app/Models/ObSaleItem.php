<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObSaleItem extends Model
{
    protected $table = 'ob_sale_items';

    protected $fillable = [
        'sale_id',
        'product_id',
        'quantity',
        'selling_price',
        'cost_price_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'selling_price' => 'float',
            'cost_price_snapshot' => 'float',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(ObSale::class, 'sale_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(ObProduct::class, 'product_id');
    }

    public function getSubtotalAttribute(): float
    {
        return (float) $this->selling_price * (float) $this->quantity;
    }

    public function getCostTotalAttribute(): float
    {
        return (float) $this->cost_price_snapshot * (float) $this->quantity;
    }

    public function getProfitAttribute(): float
    {
        return ((float) $this->selling_price - (float) $this->cost_price_snapshot) * (float) $this->quantity;
    }
}
