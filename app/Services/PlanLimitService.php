<?php

namespace App\Services;

use App\Models\Shop;
use App\Models\Subscription;
use App\Models\User;

class PlanLimitService
{
    public function activeSubscriptionForOwner(User $owner): ?Subscription
    {
        return Subscription::query()
            ->with('plan')
            ->whereHas('shop', fn ($query) => $query->where('owner_user_id', $owner->id))
            ->whereIn('status', ['active', 'trial'])
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->latest('id')
            ->first();
    }

    public function activeSubscriptionForShop(Shop $shop): ?Subscription
    {
        $ownActive = $shop->subscriptions()
            ->with('plan')
            ->whereIn('status', ['active', 'trial'])
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->latest('id')
            ->first();

        if ($ownActive !== null) {
            return $ownActive;
        }

        $owner = $shop->owner;

        return $owner !== null ? $this->activeSubscriptionForOwner($owner) : null;
    }

    /**
     * @return array{max_shops: ?int, used_shops: int, remaining_shops: ?int}
     */
    public function shopQuota(User $owner): array
    {
        $usedShops = Shop::query()
            ->where('owner_user_id', $owner->id)
            ->count();

        $subscription = $this->activeSubscriptionForOwner($owner)
            ?? Subscription::query()
                ->with('plan')
                ->whereHas('shop', fn ($query) => $query->where('owner_user_id', $owner->id))
                ->latest('id')
                ->first();

        $maxShops = $subscription?->plan?->max_shops;

        return [
            'max_shops' => $maxShops,
            'used_shops' => $usedShops,
            'remaining_shops' => $maxShops === null ? null : max($maxShops - $usedShops, 0),
        ];
    }

    /**
     * @return array{max_users: ?int, used_users: int, remaining_users: ?int}
     */
    public function userQuota(Shop $shop): array
    {
        $usedUsers = $shop->users()->count();
        $subscription = $this->resolvePlanSubscriptionForShop($shop);
        $maxUsers = $subscription?->plan?->max_users;

        return [
            'max_users' => $maxUsers,
            'used_users' => $usedUsers,
            'remaining_users' => $maxUsers === null ? null : max($maxUsers - $usedUsers, 0),
        ];
    }

    /**
     * @return array{max_investors: ?int, used_investors: int, remaining_investors: ?int, allow_investor_view: bool}
     */
    public function investorQuota(Shop $shop): array
    {
        $usedInvestors = $shop->investors()->count();
        $subscription = $this->resolvePlanSubscriptionForShop($shop);
        $plan = $subscription?->plan;
        $maxInvestors = $plan?->max_investors;

        return [
            'max_investors' => $maxInvestors,
            'used_investors' => $usedInvestors,
            'remaining_investors' => $maxInvestors === null ? null : max($maxInvestors - $usedInvestors, 0),
            'allow_investor_view' => $plan !== null ? (bool) $plan->allow_investor_view : true,
        ];
    }

    private function resolvePlanSubscriptionForShop(Shop $shop): ?Subscription
    {
        $active = $this->activeSubscriptionForShop($shop);

        if ($active !== null) {
            return $active;
        }

        $ownLatest = $shop->subscriptions()->with('plan')->latest('id')->first();

        if ($ownLatest !== null) {
            return $ownLatest;
        }

        $owner = $shop->owner;

        if ($owner === null) {
            return null;
        }

        return Subscription::query()
            ->with('plan')
            ->whereHas('shop', fn ($query) => $query->where('owner_user_id', $owner->id))
            ->latest('id')
            ->first();
    }
}
