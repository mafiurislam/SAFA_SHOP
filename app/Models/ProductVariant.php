<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'label',
        'sku',
        'mrp',
        'selling_price',
        'stock',
        'is_default',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'mrp' => 'float',
            'selling_price' => 'float',
            'stock' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getDiscountPercentAttribute(): int
    {
        if ($this->mrp <= 0 || $this->selling_price >= $this->mrp) {
            return 0;
        }

        return (int) round((($this->mrp - $this->selling_price) / $this->mrp) * 100);
    }

    public function getSavingsAmountAttribute(): float
    {
        return max(0, round($this->mrp - $this->selling_price, 2));
    }
}
