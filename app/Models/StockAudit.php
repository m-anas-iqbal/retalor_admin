<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAudit extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'created_by_user_id',
        'finalized_by_user_id',
        'frequency',
        'audit_date',
        'category_id',
        'status',
        'total_items',
        'matched_items',
        'variance_items',
        'variance_value',
        'notes',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'audit_date' => 'date',
            'total_items' => 'integer',
            'matched_items' => 'integer',
            'variance_items' => 'integer',
            'variance_value' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by_user_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<StockAuditItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(StockAuditItem::class);
    }
}
