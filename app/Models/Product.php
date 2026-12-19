<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'subcategory_id',
        'brand_id',
        'name',
        'slug',
        'description',
        'disclaimer',
        'thumbnail',
        'gallery',
        'is_deal',
        'is_new_arrival',
        'is_featured',
        'home_section',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'is_deal' => 'boolean',
            'is_new_arrival' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function getDefaultVariantAttribute(): ?ProductVariant
    {
        if ($this->relationLoaded('variants')) {
            return $this->variants->firstWhere('is_default', true) ?? $this->variants->first();
        }

        return $this->variants()->first();
    }

    public function getAllImagesAttribute(): array
    {
        $images = [];
        if ($this->thumbnail) {
            $images[] = $this->thumbnail;
        }
        if (is_array($this->gallery)) {
            foreach ($this->gallery as $img) {
                if ($img && ! in_array($img, $images, true)) {
                    $images[] = $img;
                }
            }
        }

        return $images ?: ['/images/store/product-placeholder.svg'];
    }

    public function getGalleryThumbnailsAttribute(): array
    {
        $images = $this->all_images;
        while (count($images) < 3) {
            $images[] = $images[0];
        }

        return $images;
    }
}
