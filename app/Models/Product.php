<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'description',
        'brand',
        'image',
        'price',
        'discount_price',
        'stock',
        'unit',
        'weight_gram',
        'is_active',
        'is_featured',
        'sort_order',
        'total_sold',
    ];

    protected function casts(): array
    {
        return [
            'price'         => 'float',
            'discount_price'=> 'float',
            'weight_gram'   => 'float',
            'stock'         => 'integer',
            'total_sold'    => 'integer',
            'sort_order'    => 'integer',
            'is_active'     => 'boolean',
            'is_featured'   => 'boolean',
        ];
    }

    public function getFinalPriceAttribute(): float
    {
        return $this->discount_price ?? $this->price;
    }

    public function getHasDiscountAttribute(): bool
    {
        return ! is_null($this->discount_price) && $this->discount_price < $this->price;
    }

    public function getIsInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id');
    }

    public function primaryImage(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')->where('is_primary', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id');
    }
}
