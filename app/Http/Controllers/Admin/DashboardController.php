<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ApiToken;
use App\Models\Expense;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Shop;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();
        $date30d = $today->copy()->subDays(29)->toDateString();
        $date90d = $today->copy()->subDays(89)->toDateString();

        $usersCount = User::count();
        $adminsCount = Admin::count();
        $tokensCount = ApiToken::count();
        $shopsCount = Shop::count();
        $activeShopsCount = Shop::where('status', 'active')->count();
        $activeSubscriptionsCount = Subscription::where('status', 'active')->count();
        $trialSubscriptionsCount = Subscription::where('status', 'trial')->count();
        $pendingPaymentsCount = SubscriptionPayment::where('status', 'pending')->count();
        $expiringSoonCount = Subscription::whereIn('status', ['active', 'trial'])
            ->whereNotNull('ends_at')
            ->whereDate('ends_at', '>=', $today)
            ->whereDate('ends_at', '<=', $today->copy()->addDays(7))
            ->count();

        $monthlyApprovedRevenue = (float) SubscriptionPayment::where('status', 'approved')
            ->whereYear('reviewed_at', $today->year)
            ->whereMonth('reviewed_at', $today->month)
            ->sum('amount');

        $platformSales30d = (float) Sale::whereDate('sale_date', '>=', $date30d)->sum('sales');
        $platformSales90d = (float) Sale::whereDate('sale_date', '>=', $date90d)->sum('sales');
        $platformPurchases30d = (float) Purchase::whereDate('start_date', '>=', $date30d)->sum('amount');
        $platformExpenses30d = (float) Expense::whereDate('expense_date', '>=', $date30d)->sum('amount');

        // Top 8 performing shops by 90-day sales (zero N+1 via grouped SQL aggregates)
        $sales90ByShop = Sale::query()
            ->whereDate('sale_date', '>=', $date90d)
            ->selectRaw('shop_id, COALESCE(SUM(sales), 0) as sales_90d')
            ->groupBy('shop_id')
            ->orderByDesc('sales_90d')
            ->limit(8)
            ->pluck('sales_90d', 'shop_id');

        $topShopIds = $sales90ByShop->keys()->map(fn ($id) => (int) $id)->all();

        $sales30ByShop = $topShopIds !== []
            ? Sale::query()
                ->whereIn('shop_id', $topShopIds)
                ->whereDate('sale_date', '>=', $date30d)
                ->selectRaw('shop_id, COALESCE(SUM(sales), 0) as total')
                ->groupBy('shop_id')
                ->pluck('total', 'shop_id')
            : collect();

        $purchases90ByShop = $topShopIds !== []
            ? Purchase::query()
                ->whereIn('shop_id', $topShopIds)
                ->whereDate('start_date', '>=', $date90d)
                ->selectRaw('shop_id, COALESCE(SUM(amount), 0) as total')
                ->groupBy('shop_id')
                ->pluck('total', 'shop_id')
            : collect();

        $expenses90ByShop = $topShopIds !== []
            ? Expense::query()
                ->whereIn('shop_id', $topShopIds)
                ->whereDate('expense_date', '>=', $date90d)
                ->selectRaw('shop_id, COALESCE(SUM(amount), 0) as total')
                ->groupBy('shop_id')
                ->pluck('total', 'shop_id')
            : collect();

        $shopsMap = $topShopIds !== []
            ? Shop::query()
                ->whereIn('id', $topShopIds)
                ->with([
                    'owner:id,name',
                    'shopType:id,name',
                    'subscriptions' => fn ($q) => $q->latest('id')->with('plan:id,name'),
                ])
                ->withCount('products')
                ->get()
                ->keyBy('id')
            : collect();

        $topPerformingShops = collect($topShopIds)->map(function (int $shopId) use (
            $shopsMap,
            $sales30ByShop,
            $sales90ByShop,
            $purchases90ByShop,
            $expenses90ByShop
        ): ?array {
            /** @var Shop|null $shop */
            $shop = $shopsMap->get($shopId);
            if ($shop === null) {
                return null;
            }

            $sales30 = round((float) ($sales30ByShop->get($shopId) ?? 0), 2);
            $sales90 = round((float) ($sales90ByShop->get($shopId) ?? 0), 2);
            $purchases90 = round((float) ($purchases90ByShop->get($shopId) ?? 0), 2);
            $expenses90 = round((float) ($expenses90ByShop->get($shopId) ?? 0), 2);
            $latestSub = $shop->subscriptions->first();

            return [
                'id' => $shop->id,
                'name' => $shop->name,
                'owner_name' => $shop->owner?->name ?? '—',
                'shop_type_name' => $shop->shopType?->name ?? 'General',
                'plan_name' => $latestSub?->plan?->name ?? 'Shared / None',
                'status' => $shop->status,
                'sales_30d' => $sales30,
                'sales_90d' => $sales90,
                'purchases_90d' => $purchases90,
                'expenses_90d' => $expenses90,
                'net_90d' => round($sales90 - $purchases90 - $expenses90, 2),
                'products_count' => (int) $shop->products_count,
            ];
        })->filter()->values();

        // Subscription breakdown by status
        $rawBreakdown = Subscription::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $subscriptionBreakdown = [
            'active' => (int) ($rawBreakdown->get('active') ?? 0),
            'trial' => (int) ($rawBreakdown->get('trial') ?? 0),
            'pending' => (int) ($rawBreakdown->get('pending') ?? 0),
            'expired' => (int) ($rawBreakdown->get('expired') ?? 0),
            'cancelled' => (int) ($rawBreakdown->get('cancelled') ?? 0),
        ];

        // Plan distribution with approved revenue
        $revenueByPlan = SubscriptionPayment::query()
            ->where('status', 'approved')
            ->selectRaw('plan_id, COALESCE(SUM(amount), 0) as total_revenue')
            ->groupBy('plan_id')
            ->pluck('total_revenue', 'plan_id');

        $planDistribution = Plan::query()
            ->withCount('subscriptions')
            ->orderByDesc('subscriptions_count')
            ->get()
            ->map(function (Plan $plan) use ($revenueByPlan): array {
                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'price' => (float) $plan->price,
                    'duration' => $plan->formattedDuration(),
                    'is_trial' => (bool) $plan->is_trial,
                    'subscriptions_count' => (int) $plan->subscriptions_count,
                    'total_revenue' => round((float) ($revenueByPlan->get($plan->id) ?? 0), 2),
                ];
            });

        $expiringSoonSubscriptions = Subscription::query()
            ->with(['shop.owner:id,name,email', 'plan:id,name'])
            ->whereIn('status', ['active', 'trial'])
            ->whereNotNull('ends_at')
            ->whereDate('ends_at', '>=', $today)
            ->whereDate('ends_at', '<=', $today->copy()->addDays(14))
            ->orderBy('ends_at')
            ->limit(10)
            ->get();

        $pendingPayments = SubscriptionPayment::query()
            ->with(['shop:id,name', 'subscription.plan:id,name', 'plan:id,name'])
            ->where('status', 'pending')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'usersCount' => $usersCount,
            'adminsCount' => $adminsCount,
            'tokensCount' => $tokensCount,
            'shopsCount' => $shopsCount,
            'activeShopsCount' => $activeShopsCount,
            'activeSubscriptionsCount' => $activeSubscriptionsCount,
            'trialSubscriptionsCount' => $trialSubscriptionsCount,
            'pendingPaymentsCount' => $pendingPaymentsCount,
            'expiringSoonCount' => $expiringSoonCount,
            'monthlyApprovedRevenue' => round($monthlyApprovedRevenue, 2),
            'platformSales30d' => round($platformSales30d, 2),
            'platformSales90d' => round($platformSales90d, 2),
            'platformPurchases30d' => round($platformPurchases30d, 2),
            'platformExpenses30d' => round($platformExpenses30d, 2),
            'topPerformingShops' => $topPerformingShops,
            'subscriptionBreakdown' => $subscriptionBreakdown,
            'planDistribution' => $planDistribution,
            'expiringSoonSubscriptions' => $expiringSoonSubscriptions,
            'pendingPayments' => $pendingPayments,
            'recentUsers' => User::latest()->take(5)->get(),
        ]);
    }
}
