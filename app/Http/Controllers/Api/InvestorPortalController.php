<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopInvestor;
use App\Models\ShopInvestorDailyEarning;
use App\Services\PlanLimitService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvestorPortalController extends Controller
{
    public function __construct(private readonly PlanLimitService $planLimitService) {}

    public function dashboard(Request $request): JsonResponse
    {
        $investorRecords = ShopInvestor::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->with('shop:id,owner_user_id,name,slug,status')
            ->latest('id')
            ->get();

        if ($investorRecords->isEmpty()) {
            return ApiResponse::success('Investor dashboard loaded.', [
                'investments' => [],
                'recent_reports' => [],
            ]);
        }

        $allowedInvestors = $investorRecords->filter(function (ShopInvestor $investor): bool {
            if ($investor->shop === null || $investor->shop->status !== 'active') {
                return false;
            }

            $quota = $this->planLimitService->investorQuota($investor->shop);

            return $quota['allow_investor_view'] === true;
        })->values();

        if ($allowedInvestors->isEmpty()) {
            return ApiResponse::error("Investor view is not enabled on this shop's plan.", 403);
        }

        $allowedIds = $allowedInvestors->pluck('id')->all();

        $earningStats = ShopInvestorDailyEarning::query()
            ->whereIn('shop_investor_id', $allowedIds)
            ->selectRaw('shop_investor_id, COALESCE(SUM(payout_amount), 0) as total_payout, COUNT(*) as reports_count')
            ->groupBy('shop_investor_id')
            ->get()
            ->keyBy('shop_investor_id');

        $investments = $allowedInvestors->map(function (ShopInvestor $investor) use ($earningStats): array {
            $stat = $earningStats->get($investor->id);

            return [
                'id' => $investor->id,
                'shop_id' => $investor->shop_id,
                'shop_name' => $investor->shop?->name,
                'payout_type' => $investor->payout_type,
                'payout_value' => (string) $investor->payout_value,
                'total_payout' => round((float) ($stat->total_payout ?? 0), 2),
                'reports_count' => (int) ($stat->reports_count ?? 0),
            ];
        })->values()->all();

        $recentReports = ShopInvestorDailyEarning::query()
            ->whereIn('shop_investor_id', $allowedIds)
            ->with([
                'investor:id,shop_id,name,payout_type,payout_value,status',
                'shop:id,name,slug',
            ])
            ->latest('report_date')
            ->latest('id')
            ->take(30)
            ->get();

        return ApiResponse::success('Investor dashboard loaded.', [
            'investments' => $investments,
            'recent_reports' => $recentReports,
        ]);
    }
}
