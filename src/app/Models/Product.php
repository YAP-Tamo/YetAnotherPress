<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'type',
        'price_jpy',
        'stock',
        'description_md',
        'description_html',
        'image_url',
        'download_id',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function download()
    {
        return $this->belongsTo(Download::class);
    }

    public function isInStock(int $qty = 1): bool
    {
        if ($this->stock === null) {
            return true;
        }
        return $this->stock >= $qty;
    }
}
