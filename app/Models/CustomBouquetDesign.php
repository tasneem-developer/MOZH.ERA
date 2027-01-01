<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class CustomBouquetDesign extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'wrapping_price' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wrappingType(): BelongsTo
    {
        return $this->belongsTo(WrappingType::class);
    }

    public function flowers(): HasMany
    {
        return $this->hasMany(CustomBouquetFlower::class, 'design_id');
    }

    public function wrappingColor()
{
    return $this->belongsTo(Color::class, 'wrapping_color_id');
}
}
