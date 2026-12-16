<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\ShopType;
use App\Services\CatalogSyncService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogSyncController extends Controller
{
    public function __construct(private readonly CatalogSyncService $catalogSyncService) {}

    public function shopTypes(): JsonResponse
    {
        $shopTypes = ShopType::query()
            ->where('is_active', true)
            ->withCount([
                'globalCategories' => fn ($q) => $q->where('is_active', true),
                'globalProducts' => fn ($q) => $q->where('is_active', true),
            ])
            ->orderBy('name')
            ->get();

        return ApiResponse::success('Shop types fetched.', [
            'shop_types' => $shopTypes,
        ]);
    }

    public function importGlobal(Request $request, Shop $shop): JsonResponse
    {
        if ((int) $request->user()->id !== (int) $shop->owner_user_id) {
            return ApiResponse::error('Only the shop owner can import starter catalog.', 403);
        }

        $data = $request->validate([
            'shop_type_id' => ['nullable', 'integer', 'exists:shop_types,id'],
        ]);

        $shopTypeId = isset($data['shop_type_id']) ? (int) $data['shop_type_id'] : $shop->shop_type_id;

        if ($shopTypeId === null) {
            return ApiResponse::error('Please select a shop type to import starter catalog.', 422);
        }

        if ($shop->shop_type_id === null) {
            $shop->update(['shop_type_id' => $shopTypeId]);
        }

        $summary = $this->catalogSyncService->importGlobalCatalogForShop($shop, $shopTypeId);

        return ApiResponse::success('Starter catalog imported.', [
            'summary' => $summary,
        ]);
    }

    public function copyFromShop(Request $request, Shop $shop, Shop $sourceShop): JsonResponse
    {
        $userId = (int) $request->user()->id;

        if ($userId !== (int) $shop->owner_user_id || $userId !== (int) $sourceShop->owner_user_id) {
            return ApiResponse::error('You must own both shops to copy catalog between them.', 403);
        }

        if ((int) $shop->id === (int) $sourceShop->id) {
            return ApiResponse::error('Source and target shops must be different.', 422);
        }

        $data = $request->validate([
            'include_stock' => ['nullable', 'boolean'],
        ]);

        $includeStock = (bool) ($data['include_stock'] ?? false);
        $summary = $this->catalogSyncService->copyCatalogBetweenShops($sourceShop, $shop, $includeStock);

        return ApiResponse::success('Catalog copied from source shop.', [
            'summary' => $summary,
        ]);
    }
}
