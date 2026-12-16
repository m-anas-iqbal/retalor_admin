<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GlobalCategory;
use App\Models\GlobalProduct;
use App\Models\Shop;
use App\Models\ShopType;
use App\Services\CatalogSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GlobalCatalogController extends Controller
{
    public function __construct(private readonly CatalogSyncService $catalogSyncService) {}

    public function index(Request $request): View
    {
        $shopTypes = ShopType::query()->orderBy('name')->get();
        $selectedShopTypeId = $request->integer('shop_type_id') ?: null;

        $categories = GlobalCategory::query()
            ->with('shopType:id,name')
            ->when($selectedShopTypeId, fn ($q) => $q->where('shop_type_id', $selectedShopTypeId))
            ->orderBy('name')
            ->get();

        $products = GlobalProduct::query()
            ->with(['shopType:id,name', 'globalCategory:id,name'])
            ->when($selectedShopTypeId, fn ($q) => $q->where('shop_type_id', $selectedShopTypeId))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $shops = Shop::query()
            ->with('owner:id,name')
            ->orderBy('name')
            ->get();

        return view('admin.global-catalog.index', compact(
            'shopTypes',
            'selectedShopTypeId',
            'categories',
            'products',
            'shops',
        ));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_type_id' => ['required', 'integer', 'exists:shop_types,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $slug = $this->uniqueCategorySlug((int) $data['shop_type_id'], $data['name']);

        GlobalCategory::create([
            'shop_type_id' => (int) $data['shop_type_id'],
            'name' => $data['name'],
            'slug' => $slug,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.global-catalog.index', ['shop_type_id' => $data['shop_type_id']])
            ->with('status', 'Global category added.');
    }

    public function destroyCategory(GlobalCategory $globalCategory): RedirectResponse
    {
        $shopTypeId = $globalCategory->shop_type_id;
        $globalCategory->delete();

        return redirect()
            ->route('admin.global-catalog.index', ['shop_type_id' => $shopTypeId])
            ->with('status', 'Global category deleted.');
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_type_id' => ['required', 'integer', 'exists:shop_types,id'],
            'global_category_id' => ['nullable', 'integer', 'exists:global_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_purchase_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'default_sale_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        $slug = $this->uniqueProductSlug((int) $data['shop_type_id'], $data['name']);

        GlobalProduct::create([
            'shop_type_id' => (int) $data['shop_type_id'],
            'global_category_id' => $data['global_category_id'] ?? null,
            'name' => $data['name'],
            'slug' => $slug,
            'sku' => $data['sku'] ?? null,
            'unit' => $data['unit'] ?? null,
            'description' => $data['description'] ?? null,
            'default_purchase_price' => $data['default_purchase_price'],
            'default_sale_price' => $data['default_sale_price'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.global-catalog.index', ['shop_type_id' => $data['shop_type_id']])
            ->with('status', 'Global product added.');
    }

    public function destroyProduct(GlobalProduct $globalProduct): RedirectResponse
    {
        $shopTypeId = $globalProduct->shop_type_id;
        $globalProduct->delete();

        return redirect()
            ->route('admin.global-catalog.index', ['shop_type_id' => $shopTypeId])
            ->with('status', 'Global product deleted.');
    }

    public function pushToShop(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_id' => ['required', 'integer', 'exists:shops,id'],
            'shop_type_id' => ['required', 'integer', 'exists:shop_types,id'],
            'global_product_ids' => ['nullable', 'array'],
            'global_product_ids.*' => ['integer', 'exists:global_products,id'],
        ]);

        /** @var Shop $shop */
        $shop = Shop::findOrFail($data['shop_id']);
        $productIds = isset($data['global_product_ids'])
            ? array_map('intval', $data['global_product_ids'])
            : null;

        $summary = $this->catalogSyncService->importGlobalCatalogForShop(
            $shop,
            (int) $data['shop_type_id'],
            $productIds,
        );

        return redirect()
            ->route('admin.global-catalog.index', ['shop_type_id' => $data['shop_type_id']])
            ->with(
                'status',
                "Catalog pushed to {$shop->name}: {$summary['categories_created']} categories added, {$summary['products_created']} products added ({$summary['products_skipped']} skipped).",
            );
    }

    private function uniqueCategorySlug(int $shopTypeId, string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (GlobalCategory::where('shop_type_id', $shopTypeId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function uniqueProductSlug(int $shopTypeId, string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $counter = 2;

        while (GlobalProduct::where('shop_type_id', $shopTypeId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
