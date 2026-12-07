<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    protected $hidden = [
        'avg_cost_price',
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

    public function getStockLabelAttribute(): string
    {
        return self::STOCK_LABELS[$this->stock_status] ?? 'Ready Stok';
    }
}
