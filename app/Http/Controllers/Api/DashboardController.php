<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function show(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $today = today();

        $todaySales = (float) $shop->sales()
            ->whereDate('sale_date', $today)
            ->sum('sales');

        $todayExpenses = (float) $shop->expenses()
            ->whereDate('expense_date', $today)
            ->sum('amount');

        $monthSales = (float) $shop->sales()
            ->whereYear('sale_date', $today->year)
            ->whereMonth('sale_date', $today->month)
            ->sum('sales');

        $monthExpenses = (float) $shop->expenses()
            ->whereYear('expense_date', $today->year)
            ->whereMonth('expense_date', $today->month)
            ->sum('amount');

        $productStats = $shop->products()
            ->selectRaw('COUNT(*) as total_products, COALESCE(SUM(CASE WHEN stock_quantity <= 5 THEN 1 ELSE 0 END), 0) as low_stock_count')
            ->first();

        $subscription = $shop->subscriptions()
            ->with('plan')
            ->latest('id')
            ->first();

        $subscriptionData = null;

        if ($subscription !== null) {
            $daysRemaining = $subscription->ends_at !== null
                ? (int) max($today->diffInDays($subscription->ends_at, false), 0)
                : null;

            $subscriptionData = [
                'status' => $subscription->status,
                'plan_name' => $subscription->plan?->name,
                'ends_at' => $subscription->ends_at?->toDateString(),
                'days_remaining' => $daysRemaining,
            ];
        }

        return ApiResponse::success('Dashboard summary loaded.', [
            'today_sales' => round($todaySales, 2),
            'today_expenses' => round($todayExpenses, 2),
            'today_net' => round($todaySales - $todayExpenses, 2),
            'month_sales' => round($monthSales, 2),
            'month_expenses' => round($monthExpenses, 2),
            'low_stock_count' => (int) ($productStats->low_stock_count ?? 0),
            'total_products' => (int) ($productStats->total_products ?? 0),
            'subscription' => $subscriptionData,
        ]);
    }

    private function canAccessShop(Request $request, Shop $shop): bool
    {
        return $shop->users()
            ->whereKey($request->user()->id)
            ->wherePivot('status', 'active')
            ->exists();
    }
}
