<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateShopRequest;
use App\Models\Shop;
use App\Services\CatalogSyncService;
use App\Services\PlanLimitService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function __construct(
        private readonly PlanLimitService $planLimitService,
        private readonly CatalogSyncService $catalogSyncService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $shops = $user->shops()
            ->where('shops.status', 'active')
            ->wherePivot('status', 'active')
            ->with('owner:id,name,email')
            ->latest('shops.id')
            ->get();

        return ApiResponse::success('Shops fetched.', [
            'shops' => $shops,
            'shop_quota' => $this->planLimitService->shopQuota($user),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', 'unique:shops,slug'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'shop_type_id' => ['nullable', 'integer', 'exists:shop_types,id'],
            'import_starter_catalog' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $quota = $this->planLimitService->shopQuota($user);

        if ($quota['max_shops'] !== null && $quota['used_shops'] >= $quota['max_shops']) {
            return ApiResponse::error(
                "Your plan allows up to {$quota['max_shops']} shop(s). Upgrade your plan to add more.",
                422,
                ['shop_quota' => $quota],
            );
        }

        $shop = DB::transaction(function () use ($user, $data): Shop {
            $shop = Shop::create([
                'owner_user_id' => $user->id,
                'shop_type_id' => isset($data['shop_type_id']) ? (int) $data['shop_type_id'] : null,
                'name' => $data['name'],
                'slug' => $data['slug'] ?? $this->uniqueSlug($data['name']),
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'status' => 'active',
            ]);

            $shop->users()->attach($user->id, [
                'role' => 'owner',
                'status' => 'active',
            ]);

            return $shop;
        });

        $catalogImport = null;
        if (isset($data['shop_type_id']) && (bool) ($data['import_starter_catalog'] ?? true)) {
            $catalogImport = $this->catalogSyncService->importGlobalCatalogForShop($shop, (int) $data['shop_type_id']);
        }

        $createdShop = $user->shops()
            ->with('owner:id,name,email')
            ->where('shops.id', $shop->id)
            ->first() ?? $shop->fresh(['owner:id,name,email']);

        return ApiResponse::success('Shop created successfully.', [
            'shop' => $createdShop,
            'shop_quota' => $this->planLimitService->shopQuota($user),
            'catalog_import' => $catalogImport,
        ], 201);
    }

    public function update(UpdateShopRequest $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if (! $this->canManageShop($request, $shop)) {
            return ApiResponse::error('Only the shop owner can edit shop details.', 403);
        }

        $shop->update($request->validated());

        $updatedShop = $request->user()
            ->shops()
            ->with('owner')
            ->where('shops.id', $shop->id)
            ->first() ?? $shop->fresh(['owner']);

        return ApiResponse::success('Shop updated successfully.', [
            'shop' => $updatedShop,
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'shop';
        $slug = $base;
        $counter = 2;

        while (Shop::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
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
