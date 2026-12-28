<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class CustomBouquetFlower extends Model
{
   protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

   public function design(): BelongsTo
{
    return $this->belongsTo(CustomBouquetDesign::class, 'design_id');
}

    public function flowerVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'flower_variant_id');
    }
}
