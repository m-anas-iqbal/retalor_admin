<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'duration_days',
        'duration_label',
        'max_shops',
        'max_users',
        'max_investors',
        'allow_investor_view',
        'is_active',
        'is_trial',
        'is_one_time',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_days' => 'integer',
            'max_shops' => 'integer',
            'max_users' => 'integer',
            'max_investors' => 'integer',
            'allow_investor_view' => 'boolean',
            'is_active' => 'boolean',
            'is_trial' => 'boolean',
            'is_one_time' => 'boolean',
        ];
    }

    public function formattedDuration(): string
    {
        if (filled($this->duration_label)) {
            return (string) $this->duration_label;
        }

        return match ((int) $this->duration_days) {
            7 => '7 Days',
            30 => '1 Month',
            60 => '2 Months',
            90 => '3 Months',
            365 => '1 Year',
            default => $this->duration_days.' Days',
        };
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }
}
