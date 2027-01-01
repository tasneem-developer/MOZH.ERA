<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;


class Color extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function productVariants(): HasManyThrough
    {
        return $this->hasManyThrough(
            ProductVariant::class,
            ProductColor::class,
            'color_id',
            'product_color_id',
            'id',
            'id'
        );
    }

    public function wrappingTypes(): BelongsToMany
    {
        return $this->belongsToMany(WrappingType::class, 'wrapping_type_color');
    }
}
