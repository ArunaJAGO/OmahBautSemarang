<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObProduct extends Model
{
    public const STOCK_READY = 'ready';
    public const STOCK_MENIPIS = 'menipis';
    public const STOCK_HABIS = 'habis';

    public const STOCK_LABELS = [
        self::STOCK_READY => 'Ready Stok',
        self::STOCK_MENIPIS => 'Stok Menipis',
        self::STOCK_HABIS => 'SOLD OUT',
    ];

    protected $table = 'ob_products';

    protected $fillable = [
        'name',
        'category',
        'brand',
        'brand_tag',
        'head_style',
        'description',
        'specifications',
        'stock_status',
        'avg_cost_price',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'specifications' => 'array',
            'avg_cost_price' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function getSizesAttribute(): string
    {
        return (string) ($this->specifications['sizes'] ?? '-');
    }

    public function getPackingAttribute(): string
    {
        return (string) ($this->specifications['packing'] ?? '-');
    }

    /**
     * @return array<int, string>
     */
    public function getHighlightsAttribute(): array
    {
        $highlights = $this->specifications['highlights'] ?? [];

        return is_array($highlights) ? $highlights : [];
    }

    public function getBadgeColorAttribute(): string
    {
        return (string) ($this->specifications['badge_color'] ?? 'bg-stone-700 text-white');
    }

    public function getWaTextAttribute(): string
    {
        if ($this->stock_status === self::STOCK_HABIS) {
            return "Halo Admin Omah Baut Semarang, saya lihat produk {$this->name} ({$this->brand}) sedang SOLD OUT. Kapan restock tersedia ya?";
        }

        return (string) ($this->specifications['wa_text'] ?? "Halo Admin Omah Baut Semarang, saya mau tanya stok dan harga untuk {$this->name}.");
    }

    public function stockIns(): HasMany
    {
        return $this->hasMany(ObStockIn::class, 'product_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(ObSaleItem::class, 'product_id');
    }

    public function scopeWithCalculatedStock(Builder $query): Builder
    {
        return $query
            ->withSum('stockIns as stock_in_total', 'quantity')
            ->withSum('saleItems as sold_total', 'quantity');
    }

    /**
     * Rebuild the moving-average cost by replaying stock-ins and sales in date order.
     * Used after a stock-in is edited or deleted so the average never drifts.
     */
    public function recalculateAvgCost(): void
    {
        $events = [];

        foreach ($this->stockIns()->get() as $in) {
            $events[] = [
                'date' => $in->stocked_at->toDateString(),
                'order' => 0,
                'id' => $in->id,
                'type' => 'in',
                'qty' => (float) $in->quantity,
                'cost' => (float) $in->unit_cost,
            ];
        }

        foreach ($this->saleItems()->with('sale')->get() as $item) {
            if (! $item->sale) {
                continue;
            }
            $events[] = [
                'date' => $item->sale->sale_date->toDateString(),
                'order' => 1,
                'id' => $item->id,
                'type' => 'out',
                'qty' => (float) $item->quantity,
                'cost' => 0.0,
            ];
        }

        usort($events, fn (array $a, array $b) => [$a['date'], $a['order'], $a['id']] <=> [$b['date'], $b['order'], $b['id']]);

        $stock = 0.0;
        $avg = 0.0;

        foreach ($events as $e) {
            if ($e['type'] === 'in') {
                $newQty = $stock + $e['qty'];
                $avg = $newQty > 0 ? (($stock * $avg) + ($e['qty'] * $e['cost'])) / $newQty : $e['cost'];
                $stock = $newQty;
            } else {
                $stock = max(0.0, $stock - $e['qty']);
            }
        }

        $this->update(['avg_cost_price' => round($avg, 2)]);
    }

    public function getCurrentStockAttribute(): float
    {
        $in = array_key_exists('stock_in_total', $this->attributes)
            ? (float) ($this->attributes['stock_in_total'] ?? 0)
            : (float) $this->stockIns()->sum('quantity');

        $out = array_key_exists('sold_total', $this->attributes)
            ? (float) ($this->attributes['sold_total'] ?? 0)
            : (float) $this->saleItems()->sum('quantity');

        return max(0.0, $in - $out);
    }

    public function getStockLabelAttribute(): string
    {
        return self::STOCK_LABELS[$this->stock_status] ?? 'Ready Stok';
    }
}
