<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'user_id',
        'sale_date',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'sales',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'sales' => 'decimal:2',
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
