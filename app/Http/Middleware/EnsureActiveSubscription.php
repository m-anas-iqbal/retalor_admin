<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Services\PlanLimitService;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function __construct(private readonly PlanLimitService $planLimitService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $shop = $request->route('shop');

        if (! $shop instanceof Shop) {
            return ApiResponse::error('Shop not found.', 404);
        }

        if ($this->planLimitService->activeSubscriptionForShop($shop) !== null) {
            return $next($request);
        }

        $subscription = $shop->subscriptions()->latest('id')->first();

        if (! $subscription) {
            $ownerHasAnySubscription = $shop->owner_user_id !== null
                && \App\Models\Subscription::query()
                    ->whereHas('shop', fn ($query) => $query->where('owner_user_id', $shop->owner_user_id))
                    ->exists();

            if (! $ownerHasAnySubscription) {
                return $next($request);
            }

            return ApiResponse::error('Your shop subscription is inactive or expired. Please renew to continue.', 403);
        }

        $isExpiredByStatus = in_array($subscription->status, ['expired', 'cancelled'], true);
        $isExpiredByDate = $subscription->ends_at !== null
            && $subscription->ends_at->isBefore(today())
            && $subscription->status !== 'pending';

        if ($isExpiredByStatus || $isExpiredByDate) {
            return ApiResponse::error('Your shop subscription is inactive or expired. Please renew to continue.', 403);
        }

        return $next($request);
    }
}
