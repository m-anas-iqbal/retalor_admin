<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $shop = $request->route('shop');

        if (! $shop instanceof Shop) {
            return ApiResponse::error('Shop not found.', 404);
        }

        $subscription = $shop->subscriptions()->latest('id')->first();

        if (! $subscription) {
            return $next($request);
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
