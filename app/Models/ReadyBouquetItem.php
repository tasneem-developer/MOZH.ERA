<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadyBouquetItem extends Model
{
     protected $guarded = ['id'];

    public function bouquet(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'bouquet_product_id');
    }

    public function flowerVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'flower_variant_id');
    }
}
