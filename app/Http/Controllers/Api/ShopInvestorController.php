<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreShopInvestorRequest;
use App\Http\Requests\Api\UpdateShopInvestorRequest;
use App\Models\Shop;
use App\Models\ShopInvestor;
use App\Models\User;
use App\Services\PlanLimitService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopInvestorController extends Controller
{
    public function __construct(private readonly PlanLimitService $planLimitService) {}

    public function index(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $investors = $shop->investors()->with('user:id,name,email')->latest('id')->get();
        $quota = $this->planLimitService->investorQuota($shop);

        return ApiResponse::success('Investors fetched.', [
            'investors' => $investors,
            'summary' => [
                'total_investors' => $quota['used_investors'],
                'investor_limit' => $quota['max_investors'],
                'investors_remaining' => $quota['remaining_investors'],
                'allow_investor_view' => $quota['allow_investor_view'],
            ],
        ]);
    }

    public function store(StoreShopInvestorRequest $request, Shop $shop): JsonResponse
    {
        if (! $this->canManageShop($request, $shop)) {
            return ApiResponse::error('Only the shop owner can manage investors.', 403);
        }

        $quota = $this->planLimitService->investorQuota($shop);

        if ($quota['max_investors'] === 0) {
            return ApiResponse::error('Investors are not enabled on your current plan. Upgrade to add investors.', 422);
        }

        if ($quota['max_investors'] !== null && $quota['used_investors'] >= $quota['max_investors']) {
            return ApiResponse::error("Your plan investor limit ({$quota['max_investors']}) has been reached.", 422);
        }

        $data = $request->validated();

        $investor = DB::transaction(function () use ($shop, $data): ShopInvestor {
            $password = $data['password'] ?? null;
            unset($data['password']);

            if (empty($data['user_id']) && ! empty($data['email']) && ! empty($password)) {
                $linkedUser = User::where('email', $data['email'])->first();

                if ($linkedUser === null) {
                    $linkedUser = User::create([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'password' => $password,
                    ]);
                }

                $data['user_id'] = $linkedUser->id;
            }

            return $shop->investors()->create($data);
        });

        return ApiResponse::success('Investor added.', [
            'investor' => $investor->load('user:id,name,email'),
        ], 201);
    }

    public function update(UpdateShopInvestorRequest $request, Shop $shop, ShopInvestor $investor): JsonResponse
    {
        if ($investor->shop_id !== $shop->id) {
            return ApiResponse::error('Investor does not belong to this shop.', 404);
        }

        if (! $this->canManageShop($request, $shop)) {
            return ApiResponse::error('Only the shop owner can manage investors.', 403);
        }

        $investor->update($request->validated());

        return ApiResponse::success('Investor updated.', [
            'investor' => $investor->fresh()->load('user:id,name,email'),
        ]);
    }

    public function destroy(Request $request, Shop $shop, ShopInvestor $investor): JsonResponse
    {
        if ($investor->shop_id !== $shop->id) {
            return ApiResponse::error('Investor does not belong to this shop.', 404);
        }

        if (! $this->canManageShop($request, $shop)) {
            return ApiResponse::error('Only the shop owner can manage investors.', 403);
        }

        $investor->delete();

        return ApiResponse::success('Investor removed.');
    }

    private function canAccessShop(Request $request, Shop $shop): bool
    {
        return $shop->users()
            ->whereKey($request->user()->id)
            ->wherePivot('status', 'active')
            ->exists();
    }

    private function canManageShop(Request $request, Shop $shop): bool
    {
        return (int) $request->user()->id === (int) $shop->owner_user_id;
    }
}
