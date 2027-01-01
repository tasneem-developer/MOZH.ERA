<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class ProductVariant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function productColor(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class);
    }

    public function product(): HasOneThrough
    {
        return $this->hasOneThrough(
            Product::class,
            ProductColor::class,
            'id',
            'id',
            'product_color_id',
            'product_id'
        );
    }

    public function color(): HasOneThrough
    {
        return $this->hasOneThrough(
            Color::class,
            ProductColor::class,
            'id',
            'id',
            'product_color_id',
            'color_id'
        );
    }

    public function readyBouquetItems(): HasMany
    {
        return $this->hasMany(
            ReadyBouquetItem::class,
            'flower_variant_id'
        );
    }

    public function customBouquetFlowers(): HasMany
    {
        return $this->hasMany(
            CustomBouquetFlower::class,
            'flower_variant_id'
        );
    }
}
