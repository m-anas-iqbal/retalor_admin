<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GlobalCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_type_id',
        'name',
        'slug',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ShopType, $this>
     */
    public function shopType(): BelongsTo
    {
        return $this->belongsTo(ShopType::class);
    }

    /**
     * @return HasMany<GlobalProduct, $this>
     */
    public function globalProducts(): HasMany
    {
        return $this->hasMany(GlobalProduct::class);
    }
}
