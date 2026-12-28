<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WrappingType extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'additional_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }


    public function customBouquetDesigns()
{
    return $this->hasMany(
        CustomBouquetDesign::class,
        'wrapping_type_id'
    );
}
    public function colors(): BelongsToMany
    {
        return $this->belongsToMany(Color::class, 'wrapping_type_color');
    }
}
