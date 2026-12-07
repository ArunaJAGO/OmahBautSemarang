<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ObGalleryItem extends Model
{
    protected $table = 'ob_gallery_items';

    protected $fillable = [
        'title',
        'caption',
        'image_path',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public static function cloudDisk(): string
    {
        return (string) config('filesystems.cloud', 's3');
    }

    public function getImageUrlAttribute(): string
    {
        $path = (string) $this->image_path;

        if (
            $path === ''
            || str_starts_with($path, 'https://')
            || str_starts_with($path, 'http://')
            || (str_starts_with($path, '/') && ! str_starts_with($path, '//'))
        ) {
            return $path;
        }

        return Storage::disk(self::cloudDisk())->url($path);
    }

    public function getAltTextAttribute(): string
    {
        return $this->caption
            ? "{$this->title} - {$this->caption}"
            : "{$this->title} - Galeri Omah Baut Semarang";
    }
}
