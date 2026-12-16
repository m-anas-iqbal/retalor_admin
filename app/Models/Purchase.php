<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'supplier_id',
        'user_id',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'amount',
        'paid_amount',
        'payment_status',
        'description',
        'slip_path',
    ];

    protected $appends = [
        'slip_url',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function slipUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->slip_path) {
                return null;
            }

            return route('api.shops.purchases.slip', [
                'shop' => $this->shop_id,
                'purchase' => $this->id,
            ]);
        });
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
