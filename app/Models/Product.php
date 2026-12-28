<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function productColors(): HasMany
    {
        return $this->hasMany(ProductColor::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function variants(): HasManyThrough
    {
        return $this->hasManyThrough(
            ProductVariant::class,
            ProductColor::class,
            'product_id',
            'product_color_id',
            'id',
            'id'
        );
    }

    public function mainImage(): HasOneThrough
    {
        return $this->hasOneThrough(
            ProductImage::class,
            ProductColor::class,
            'product_id',
            'product_color_id',
            'id',
            'id'
        )->where('product_images.is_primary', true)
         ->orderBy('product_images.sort_order');
    }

    public function bouquetItems(): HasMany
    {
        return $this->hasMany(
            ReadyBouquetItem::class,
            'bouquet_product_id'
        );
    }
}
