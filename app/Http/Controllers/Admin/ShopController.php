<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerTransaction;
use App\Models\Plan;
use App\Models\ProductStockLog;
use App\Models\Purchase;
use App\Models\Shop;
use App\Models\ShopInvestorDailyEarning;
use App\Models\ShopType;
use App\Models\SubscriptionPayment;
use App\Models\SupplierTransaction;
use App\Services\PlanLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShopController extends Controller
{
    /**
     * @var list<string>
     */
    private const VALID_TABS = [
        'overview',
        'catalog',
        'finance',
        'khata',
        'team',
        'audits',
        'billing',
    ];

    public function __construct(private readonly PlanLimitService $planLimitService) {}

    public function index(Request $request): View
    {
        $perPage = in_array($request->integer('per_page', 25), [10, 25, 50, 100], true)
            ? $request->integer('per_page', 25)
            : 25;

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'shop_type_id' => $request->integer('shop_type_id') ?: null,
            'plan_id' => $request->integer('plan_id') ?: null,
            'status' => trim((string) $request->query('status', '')),
            'per_page' => $perPage,
        ];

        $shops = Shop::query()
            ->with([
                'owner:id,name,email',
                'shopType:id,name',
                'subscriptions' => fn ($q) => $q->latest('id')->with('plan:id,name'),
            ])
            ->withCount(['products', 'users', 'customers', 'suppliers', 'sales'])
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('city', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhereHas('owner', function ($ownerQuery) use ($term): void {
                            $ownerQuery->where('name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })
            ->when($filters['shop_type_id'], fn ($q, $typeId) => $q->where('shop_type_id', $typeId))
            ->when($filters['plan_id'], function ($query, $planId): void {
                $query->whereHas('subscriptions', fn ($sq) => $sq->where('plan_id', $planId));
            })
            ->when(
                in_array($filters['status'], ['active', 'inactive', 'suspended'], true),
                fn ($q) => $q->where('status', $filters['status']),
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $shopTypes = ShopType::query()->orderBy('name')->get(['id', 'name']);
        $plans = Plan::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.shops.index', compact('shops', 'shopTypes', 'plans', 'filters'));
    }

    public function show(Request $request, Shop $shop): View
    {
        $tab = (string) $request->query('tab', 'overview');
        if (! in_array($tab, self::VALID_TABS, true)) {
            $tab = 'overview';
        }

        $shop->load(['owner:id,name,email', 'shopType:id,name']);

        $activeSubscription = $this->planLimitService->activeSubscriptionForShop($shop);
        $shopQuota = $shop->owner !== null
            ? $this->planLimitService->shopQuota($shop->owner)
            : ['max_shops' => null, 'used_shops' => 0, 'remaining_shops' => null];
        $userQuota = $this->planLimitService->userQuota($shop);
        $investorQuota = $this->planLimitService->investorQuota($shop);

        $viewData = [
            'shop' => $shop,
            'tab' => $tab,
            'activeSubscription' => $activeSubscription,
            'shopQuota' => $shopQuota,
            'userQuota' => $userQuota,
            'investorQuota' => $investorQuota,
        ];

        if ($tab === 'overview') {
            $today = today();

            $totalSales = (float) $shop->sales()->sum('sales');
            $todaySales = (float) $shop->sales()->whereDate('sale_date', $today)->sum('sales');
            $monthSales = (float) $shop->sales()
                ->whereYear('sale_date', $today->year)
                ->whereMonth('sale_date', $today->month)
                ->sum('sales');
            $totalPurchases = (float) $shop->purchases()->sum('amount');
            $totalExpenses = (float) $shop->expenses()->sum('amount');

            $stockStats = $shop->products()
                ->selectRaw('COUNT(*) as total_products, COALESCE(SUM(CASE WHEN stock_quantity <= 5 THEN 1 ELSE 0 END), 0) as low_stock_count, COALESCE(SUM(stock_quantity * purchase_price), 0) as purchase_val, COALESCE(SUM(stock_quantity * sale_price), 0) as sale_val')
                ->first();

            $viewData['kpis'] = [
                'total_sales' => round($totalSales, 2),
                'today_sales' => round($todaySales, 2),
                'month_sales' => round($monthSales, 2),
                'total_purchases' => round($totalPurchases, 2),
                'total_expenses' => round($totalExpenses, 2),
                'net_cash' => round($totalSales - $totalPurchases - $totalExpenses, 2),
                'stock_purchase_value' => round((float) ($stockStats->purchase_val ?? 0), 2),
                'stock_sale_value' => round((float) ($stockStats->sale_val ?? 0), 2),
                'low_stock_count' => (int) ($stockStats->low_stock_count ?? 0),
                'total_products' => (int) ($stockStats->total_products ?? 0),
                'customer_receivable' => round((float) $shop->customers()->where('current_balance', '>', 0)->sum('current_balance'), 2),
                'supplier_payable' => round((float) $shop->suppliers()->where('current_balance', '>', 0)->sum('current_balance'), 2),
                'employees_count' => $shop->users()->count(),
                'investors_count' => $shop->investors()->count(),
                'audits_count' => $shop->stockAudits()->count(),
            ];
        } elseif ($tab === 'catalog') {
            $viewData['categories'] = $shop->categories()
                ->withCount('products')
                ->orderBy('name')
                ->get();

            $viewData['products'] = $shop->products()
                ->with('category:id,name')
                ->latest('id')
                ->paginate(20)
                ->withQueryString();

            $viewData['stockLogs'] = ProductStockLog::query()
                ->where('shop_id', $shop->id)
                ->with(['product:id,name,sku', 'user:id,name'])
                ->latest('id')
                ->limit(20)
                ->get();
        } elseif ($tab === 'finance') {
            $subTab = (string) $request->query('sub', 'sales');
            if (! in_array($subTab, ['sales', 'purchases', 'expenses'], true)) {
                $subTab = 'sales';
            }

            $dateFrom = $request->query('date_from') ?: null;
            $dateTo = $request->query('date_to') ?: null;

            $salesQuery = $shop->sales()
                ->when($dateFrom, fn ($q, $d) => $q->whereDate('sale_date', '>=', $d))
                ->when($dateTo, fn ($q, $d) => $q->whereDate('sale_date', '<=', $d));

            $purchasesQuery = $shop->purchases()
                ->when($dateFrom, fn ($q, $d) => $q->whereDate('start_date', '>=', $d))
                ->when($dateTo, fn ($q, $d) => $q->whereDate('start_date', '<=', $d));

            $expensesQuery = $shop->expenses()
                ->when($dateFrom, fn ($q, $d) => $q->whereDate('expense_date', '>=', $d))
                ->when($dateTo, fn ($q, $d) => $q->whereDate('expense_date', '<=', $d));

            $viewData['subTab'] = $subTab;
            $viewData['dateFrom'] = $dateFrom;
            $viewData['dateTo'] = $dateTo;
            $viewData['financeTotals'] = [
                'sales' => round((float) (clone $salesQuery)->sum('sales'), 2),
                'purchases' => round((float) (clone $purchasesQuery)->sum('amount'), 2),
                'expenses' => round((float) (clone $expensesQuery)->sum('amount'), 2),
            ];

            $viewData['sales'] = $subTab === 'sales'
                ? $salesQuery->with('user:id,name')->latest('sale_date')->latest('id')->paginate(20)->withQueryString()
                : null;
            $viewData['purchases'] = $subTab === 'purchases'
                ? $purchasesQuery->with(['supplier:id,name', 'user:id,name'])->latest('start_date')->latest('id')->paginate(20)->withQueryString()
                : null;
            $viewData['expenses'] = $subTab === 'expenses'
                ? $expensesQuery->with(['type:id,name', 'user:id,name'])->latest('expense_date')->latest('id')->paginate(20)->withQueryString()
                : null;
        } elseif ($tab === 'khata') {
            $viewData['customers'] = $shop->customers()
                ->latest('id')
                ->paginate(20, ['*'], 'customers_page')
                ->withQueryString();
            $viewData['customerReceivable'] = round((float) $shop->customers()->where('current_balance', '>', 0)->sum('current_balance'), 2);

            $viewData['suppliers'] = $shop->suppliers()
                ->latest('id')
                ->paginate(20, ['*'], 'suppliers_page')
                ->withQueryString();
            $viewData['supplierPayable'] = round((float) $shop->suppliers()->where('current_balance', '>', 0)->sum('current_balance'), 2);

            $viewData['recentCustomerTx'] = CustomerTransaction::query()
                ->where('shop_id', $shop->id)
                ->with(['customer:id,name', 'user:id,name'])
                ->latest('transaction_date')
                ->latest('id')
                ->limit(15)
                ->get();

            $viewData['recentSupplierTx'] = SupplierTransaction::query()
                ->where('shop_id', $shop->id)
                ->with(['supplier:id,name', 'user:id,name'])
                ->latest('transaction_date')
                ->latest('id')
                ->limit(15)
                ->get();
        } elseif ($tab === 'team') {
            $viewData['employees'] = $shop->users()->latest('shop_user.id')->get();
            $viewData['investors'] = $shop->investors()->with('user:id,name,email')->latest('id')->get();
            $viewData['investorReports'] = ShopInvestorDailyEarning::query()
                ->where('shop_id', $shop->id)
                ->with('investor:id,name,payout_type,payout_value')
                ->latest('report_date')
                ->latest('id')
                ->limit(20)
                ->get();
        } elseif ($tab === 'audits') {
            $viewData['audits'] = $shop->stockAudits()
                ->with(['createdBy:id,name', 'finalizedBy:id,name', 'category:id,name'])
                ->latest('audit_date')
                ->latest('id')
                ->paginate(20)
                ->withQueryString();
        } elseif ($tab === 'billing') {
            $viewData['subscriptions'] = $shop->subscriptions()
                ->with('plan')
                ->latest('id')
                ->get();

            $viewData['payments'] = SubscriptionPayment::query()
                ->where('shop_id', $shop->id)
                ->with(['subscription.plan', 'reviewer:id,name'])
                ->latest('id')
                ->get();
        }

        return view('admin.shops.show', $viewData);
    }

    public function toggleStatus(Shop $shop): RedirectResponse
    {
        $newStatus = $shop->status === 'active' ? 'suspended' : 'active';
        $shop->update(['status' => $newStatus]);

        return back()->with('status', "Shop '{$shop->name}' is now {$newStatus}.");
    }

    public function downloadPurchaseSlip(Shop $shop, Purchase $purchase): StreamedResponse
    {
        abort_if((int) $purchase->shop_id !== (int) $shop->id || ! $purchase->slip_path, 404);
        abort_if(! Storage::disk('local')->exists($purchase->slip_path), 404);

        return Storage::disk('local')->response($purchase->slip_path);
    }
}
