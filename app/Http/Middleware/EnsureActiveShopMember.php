<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveShopMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $shop = $request->route('shop');
        $user = $request->user();

        if (! $shop instanceof Shop || ! $user) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($shop->status !== 'active') {
            return ApiResponse::error('This shop is currently inactive.', 403);
        }

        $isActiveMember = $shop->users()
            ->whereKey($user->id)
            ->wherePivot('status', 'active')
            ->exists();

        if (! $isActiveMember) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        return $next($request);
    }
}
