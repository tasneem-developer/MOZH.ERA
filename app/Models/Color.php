<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Color extends Model
{
 protected $guarded = ['id'];

    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

     public function wrappingTypes(): BelongsToMany
    {
        return $this->belongsToMany(WrappingType::class, 'wrapping_type_color');
    }
}
