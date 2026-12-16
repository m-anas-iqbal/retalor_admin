<?php

namespace App\Services;

use App\Models\Category;
use App\Models\GlobalCategory;
use App\Models\GlobalProduct;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogSyncService
{
    /**
     * @param  list<int>|null  $globalProductIds
     * @return array{categories_created: int, products_created: int, products_skipped: int}
     */
    public function importGlobalCatalogForShop(Shop $shop, ?int $shopTypeId = null, ?array $globalProductIds = null): array
    {
        $resolvedTypeId = $shopTypeId ?? $shop->shop_type_id;

        if ($resolvedTypeId === null) {
            return [
                'categories_created' => 0,
                'products_created' => 0,
                'products_skipped' => 0,
            ];
        }

        return DB::transaction(function () use ($shop, $resolvedTypeId, $globalProductIds): array {
            $categoriesCreated = 0;
            $productsCreated = 0;
            $productsSkipped = 0;

            $existingCategories = $shop->categories()->get();
            $categoryByGlobalId = $existingCategories
                ->filter(fn (Category $c) => $c->global_category_id !== null)
                ->keyBy('global_category_id');
            $categoryBySlug = $existingCategories->keyBy('slug');

            $globalCategories = GlobalCategory::query()
                ->where('shop_type_id', $resolvedTypeId)
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            foreach ($globalCategories as $globalCategory) {
                $existing = $categoryByGlobalId->get($globalCategory->id)
                    ?? $categoryBySlug->get($globalCategory->slug);

                if ($existing !== null) {
                    $categoryByGlobalId->put($globalCategory->id, $existing);

                    continue;
                }

                $slug = $this->uniqueCategorySlug($shop, $globalCategory->slug ?: $globalCategory->name);
                $created = $shop->categories()->create([
                    'global_category_id' => $globalCategory->id,
                    'name' => $globalCategory->name,
                    'slug' => $slug,
                    'status' => 'active',
                ]);

                $categoryByGlobalId->put($globalCategory->id, $created);
                $categoryBySlug->put($created->slug, $created);
                $categoriesCreated++;
            }

            $productQuery = GlobalProduct::query()
                ->where('shop_type_id', $resolvedTypeId)
                ->where('is_active', true)
                ->orderBy('id');

            if ($globalProductIds !== null && $globalProductIds !== []) {
                $productQuery->whereIn('id', $globalProductIds);
            }

            $globalProducts = $productQuery->get();

            $existingProducts = $shop->products()->get(['id', 'global_product_id', 'slug', 'sku']);
            $existingGlobalProductIds = $existingProducts
                ->pluck('global_product_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->flip();
            $existingSlugs = $existingProducts->pluck('slug')->flip();
            $existingSkus = $existingProducts->pluck('sku')->filter()->flip();

            foreach ($globalProducts as $globalProduct) {
                if (
                    $existingGlobalProductIds->has((int) $globalProduct->id)
                    || $existingSlugs->has($globalProduct->slug)
                ) {
                    $productsSkipped++;

                    continue;
                }

                $categoryId = $globalProduct->global_category_id
                    ? $categoryByGlobalId->get($globalProduct->global_category_id)?->id
                    : null;

                $sku = filled($globalProduct->sku) && ! $existingSkus->has($globalProduct->sku)
                    ? $globalProduct->sku
                    : null;

                $product = $shop->products()->create([
                    'category_id' => $categoryId,
                    'global_product_id' => $globalProduct->id,
                    'name' => $globalProduct->name,
                    'slug' => $globalProduct->slug,
                    'sku' => $sku,
                    'description' => $globalProduct->description,
                    'purchase_price' => $globalProduct->default_purchase_price,
                    'sale_price' => $globalProduct->default_sale_price,
                    'stock_quantity' => 0,
                    'status' => 'active',
                ]);

                $existingGlobalProductIds->put((int) $globalProduct->id, true);
                $existingSlugs->put($product->slug, true);
                if ($sku !== null) {
                    $existingSkus->put($sku, true);
                }

                $productsCreated++;
            }

            return [
                'categories_created' => $categoriesCreated,
                'products_created' => $productsCreated,
                'products_skipped' => $productsSkipped,
            ];
        });
    }

    /**
     * @return array{categories_created: int, products_created: int, products_skipped: int}
     */
    public function copyCatalogBetweenShops(Shop $sourceShop, Shop $targetShop, bool $includeStock = false): array
    {
        return DB::transaction(function () use ($sourceShop, $targetShop, $includeStock): array {
            $categoriesCreated = 0;
            $productsCreated = 0;
            $productsSkipped = 0;

            $targetCategoriesBySlug = $targetShop->categories()->get()->keyBy('slug');
            $sourceToTargetCategoryMap = [];

            foreach ($sourceShop->categories()->orderBy('id')->get() as $sourceCategory) {
                $existing = $targetCategoriesBySlug->get($sourceCategory->slug);

                if ($existing !== null) {
                    $sourceToTargetCategoryMap[$sourceCategory->id] = $existing->id;

                    continue;
                }

                $created = $targetShop->categories()->create([
                    'global_category_id' => $sourceCategory->global_category_id,
                    'name' => $sourceCategory->name,
                    'slug' => $this->uniqueCategorySlug($targetShop, $sourceCategory->slug ?: $sourceCategory->name),
                    'status' => $sourceCategory->status,
                ]);

                $targetCategoriesBySlug->put($created->slug, $created);
                $sourceToTargetCategoryMap[$sourceCategory->id] = $created->id;
                $categoriesCreated++;
            }

            $existingTargetProducts = $targetShop->products()->get(['id', 'source_product_id', 'slug', 'sku']);
            $existingSourceIds = $existingTargetProducts
                ->pluck('source_product_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->flip();
            $existingSlugs = $existingTargetProducts->pluck('slug')->flip();
            $existingSkus = $existingTargetProducts->pluck('sku')->filter()->flip();

            foreach ($sourceShop->products()->orderBy('id')->get() as $sourceProduct) {
                if (
                    $existingSourceIds->has((int) $sourceProduct->id)
                    || $existingSlugs->has($sourceProduct->slug)
                ) {
                    $productsSkipped++;

                    continue;
                }

                $targetCategoryId = $sourceProduct->category_id
                    ? ($sourceToTargetCategoryMap[$sourceProduct->category_id] ?? null)
                    : null;

                $sku = filled($sourceProduct->sku) && ! $existingSkus->has($sourceProduct->sku)
                    ? $sourceProduct->sku
                    : null;

                $createdProduct = $targetShop->products()->create([
                    'category_id' => $targetCategoryId,
                    'global_product_id' => $sourceProduct->global_product_id,
                    'source_product_id' => $sourceProduct->id,
                    'name' => $sourceProduct->name,
                    'slug' => $sourceProduct->slug,
                    'sku' => $sku,
                    'description' => $sourceProduct->description,
                    'purchase_price' => $sourceProduct->purchase_price,
                    'sale_price' => $sourceProduct->sale_price,
                    'stock_quantity' => $includeStock ? $sourceProduct->stock_quantity : 0,
                    'status' => $sourceProduct->status,
                ]);

                $existingSourceIds->put((int) $sourceProduct->id, true);
                $existingSlugs->put($createdProduct->slug, true);
                if ($sku !== null) {
                    $existingSkus->put($sku, true);
                }

                $productsCreated++;
            }

            return [
                'categories_created' => $categoriesCreated,
                'products_created' => $productsCreated,
                'products_skipped' => $productsSkipped,
            ];
        });
    }

    private function uniqueCategorySlug(Shop $shop, string $value): string
    {
        $base = Str::slug($value) ?: 'category';
        $slug = $base;
        $counter = 2;

        while ($shop->categories()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
