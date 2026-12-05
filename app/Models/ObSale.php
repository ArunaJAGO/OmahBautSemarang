<?php

namespace App\Models;

use App\Support\Terbilang;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObSale extends Model
{
    protected $table = 'ob_sales';

    protected $fillable = [
        'receipt_number',
        'customer_name',
        'sale_date',
        'payment_method',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ObSaleItem::class, 'sale_id');
    }

    public static function generateReceiptNumber(CarbonInterface $date): string
    {
        $prefix = 'KW-'.$date->format('Ymd').'-';

        $latest = static::where('receipt_number', 'like', $prefix.'%')
            ->orderByDesc('receipt_number')
            ->value('receipt_number');

        $nextSeq = 1;
        if ($latest) {
            $suffix = substr($latest, strlen($prefix));
            if (is_numeric($suffix)) {
                $nextSeq = ((int) $suffix) + 1;
            }
        }

        return $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) $this->items->sum(fn (ObSaleItem $item) => $item->subtotal);
    }

    public function getTotalCostAttribute(): float
    {
        return (float) $this->items->sum(fn (ObSaleItem $item) => $item->cost_total);
    }

    public function getTotalProfitAttribute(): float
    {
        return (float) $this->items->sum(fn (ObSaleItem $item) => $item->profit);
    }

    public function getTerbilangAttribute(): string
    {
        return Terbilang::rupiah($this->total_amount);
    }
}
