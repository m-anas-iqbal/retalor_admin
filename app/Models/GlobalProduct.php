<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GlobalProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_type_id',
        'global_category_id',
        'name',
        'slug',
        'sku',
        'description',
        'default_purchase_price',
        'default_sale_price',
        'unit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_purchase_price' => 'decimal:2',
            'default_sale_price' => 'decimal:2',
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
     * @return BelongsTo<GlobalCategory, $this>
     */
    public function globalCategory(): BelongsTo
    {
        return $this->belongsTo(GlobalCategory::class);
    }
}
