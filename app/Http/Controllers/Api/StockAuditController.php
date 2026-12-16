<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductStockLog;
use App\Models\Shop;
use App\Models\StockAudit;
use App\Models\StockAuditItem;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockAuditController extends Controller
{
    public function index(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validate([
            'frequency' => ['nullable', Rule::in(['daily', 'weekly', 'monthly'])],
            'status' => ['nullable', Rule::in(['draft', 'completed'])],
        ]);

        $baseQuery = $shop->stockAudits();

        $audits = $shop->stockAudits()
            ->with(['createdBy:id,name,email', 'finalizedBy:id,name,email', 'category:id,name'])
            ->when($data['frequency'] ?? null, fn ($q, $freq) => $q->where('frequency', $freq))
            ->when($data['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('audit_date')
            ->latest('id')
            ->paginate(20);

        $lastCompleted = fn (string $frequency): ?string => (clone $baseQuery)
            ->where('frequency', $frequency)
            ->where('status', 'completed')
            ->latest('completed_at')
            ->value('completed_at')?->toISOString();

        return ApiResponse::success('Stock audits fetched.', [
            'summary' => [
                'total_audits' => (clone $baseQuery)->count(),
                'draft_count' => (clone $baseQuery)->where('status', 'draft')->count(),
                'completed_count' => (clone $baseQuery)->where('status', 'completed')->count(),
                'last_daily_at' => $lastCompleted('daily'),
                'last_weekly_at' => $lastCompleted('weekly'),
                'last_monthly_at' => $lastCompleted('monthly'),
            ],
            'audits' => $audits,
        ]);
    }

    public function show(Request $request, Shop $shop, StockAudit $stockAudit): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($stockAudit->shop_id !== $shop->id) {
            return ApiResponse::error('Stock audit does not belong to this shop.', 404);
        }

        return ApiResponse::success('Stock audit fetched.', [
            'audit' => $stockAudit->load([
                'createdBy:id,name,email',
                'finalizedBy:id,name,email',
                'category:id,name',
                'items.product:id,name,sku,stock_quantity,purchase_price',
            ]),
        ]);
    }

    public function store(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validate([
            'frequency' => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'audit_date' => ['nullable', 'date'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.counted_quantity' => ['required', 'integer', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($data['category_id']) && ! $shop->categories()->whereKey($data['category_id'])->exists()) {
            return ApiResponse::error('Category does not belong to this shop.', 422);
        }

        $productIds = array_map(fn (array $item) => (int) $item['product_id'], $data['items']);
        $products = $shop->products()->whereIn('id', $productIds)->get()->keyBy('id');

        if ($products->count() !== count($productIds)) {
            return ApiResponse::error('One or more products do not belong to this shop.', 422);
        }

        $audit = DB::transaction(function () use ($request, $shop, $data, $products): StockAudit {
            $audit = $shop->stockAudits()->create([
                'created_by_user_id' => $request->user()->id,
                'frequency' => $data['frequency'],
                'audit_date' => $data['audit_date'] ?? today()->toDateString(),
                'category_id' => $data['category_id'] ?? null,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncDraftItems($audit, $data['items'], $products);

            return $audit;
        });

        return ApiResponse::success('Stock audit draft saved.', [
            'audit' => $audit->fresh()->load([
                'createdBy:id,name,email',
                'category:id,name',
                'items.product:id,name,sku,stock_quantity,purchase_price',
            ]),
        ], 201);
    }

    public function update(Request $request, Shop $shop, StockAudit $stockAudit): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($stockAudit->shop_id !== $shop->id) {
            return ApiResponse::error('Stock audit does not belong to this shop.', 404);
        }

        if ($stockAudit->status === 'completed') {
            return ApiResponse::error('Completed stock audits cannot be edited.', 422);
        }

        $data = $request->validate([
            'frequency' => ['sometimes', 'required', Rule::in(['daily', 'weekly', 'monthly'])],
            'audit_date' => ['sometimes', 'required', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'items' => ['sometimes', 'required', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'distinct', 'exists:products,id'],
            'items.*.counted_quantity' => ['required_with:items', 'integer', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $products = null;
        if (isset($data['items'])) {
            $productIds = array_map(fn (array $item) => (int) $item['product_id'], $data['items']);
            $products = $shop->products()->whereIn('id', $productIds)->get()->keyBy('id');

            if ($products->count() !== count($productIds)) {
                return ApiResponse::error('One or more products do not belong to this shop.', 422);
            }
        }

        DB::transaction(function () use ($stockAudit, $data, $products): void {
            $stockAudit->update([
                'frequency' => $data['frequency'] ?? $stockAudit->frequency,
                'audit_date' => $data['audit_date'] ?? $stockAudit->audit_date,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $stockAudit->notes,
            ]);

            if (isset($data['items']) && $products !== null) {
                $stockAudit->items()->delete();
                $this->syncDraftItems($stockAudit, $data['items'], $products);
            }
        });

        return ApiResponse::success('Stock audit updated.', [
            'audit' => $stockAudit->fresh()->load([
                'createdBy:id,name,email',
                'category:id,name',
                'items.product:id,name,sku,stock_quantity,purchase_price',
            ]),
        ]);
    }

    public function finalize(Request $request, Shop $shop, StockAudit $stockAudit): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($stockAudit->shop_id !== $shop->id) {
            return ApiResponse::error('Stock audit does not belong to this shop.', 404);
        }

        if (! $this->isShopOwner($request, $shop)) {
            return ApiResponse::error('Only the shop owner can finalize a stock audit.', 403);
        }

        if ($stockAudit->status === 'completed') {
            return ApiResponse::error('This stock audit has already been finalized.', 422);
        }

        DB::transaction(function () use ($request, $shop, $stockAudit): void {
            $items = $stockAudit->items()->orderBy('id')->get();
            $totalItems = $items->count();
            $matchedItems = 0;
            $varianceItems = 0;
            $totalVarianceValue = 0.0;

            foreach ($items as $item) {
                /** @var Product $product */
                $product = Product::query()
                    ->where('shop_id', $shop->id)
                    ->whereKey($item->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $systemQty = (int) $product->stock_quantity;
                $countedQty = (int) $item->counted_quantity;
                $varianceQty = $countedQty - $systemQty;
                $unitCost = (float) $product->purchase_price;
                $varianceValue = round($varianceQty * $unitCost, 2);

                $item->update([
                    'system_quantity' => $systemQty,
                    'variance_quantity' => $varianceQty,
                    'unit_cost' => $unitCost,
                    'variance_value' => $varianceValue,
                ]);

                if ($varianceQty === 0) {
                    $matchedItems++;
                } else {
                    $varianceItems++;
                    $totalVarianceValue += $varianceValue;

                    $product->update([
                        'last_stock_quantity' => $systemQty,
                        'stock_quantity' => $countedQty,
                    ]);

                    ProductStockLog::create([
                        'shop_id' => $shop->id,
                        'product_id' => $product->id,
                        'user_id' => $request->user()->id,
                        'type' => 'audit',
                        'previous_stock_quantity' => $systemQty,
                        'new_stock_quantity' => $countedQty,
                        'quantity_delta' => $varianceQty,
                        'previous_purchase_price' => $product->purchase_price,
                        'new_purchase_price' => $product->purchase_price,
                        'previous_sale_price' => $product->sale_price,
                        'new_sale_price' => $product->sale_price,
                        'note' => "Stock audit ({$stockAudit->frequency}) #{$stockAudit->id}",
                    ]);
                }
            }

            $stockAudit->update([
                'status' => 'completed',
                'finalized_by_user_id' => $request->user()->id,
                'completed_at' => now(),
                'total_items' => $totalItems,
                'matched_items' => $matchedItems,
                'variance_items' => $varianceItems,
                'variance_value' => round($totalVarianceValue, 2),
            ]);
        });

        return ApiResponse::success('Stock audit finalized and inventory updated.', [
            'audit' => $stockAudit->fresh()->load([
                'createdBy:id,name,email',
                'finalizedBy:id,name,email',
                'category:id,name',
                'items.product:id,name,sku,stock_quantity,purchase_price',
            ]),
        ]);
    }

    public function destroy(Request $request, Shop $shop, StockAudit $stockAudit): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($stockAudit->shop_id !== $shop->id) {
            return ApiResponse::error('Stock audit does not belong to this shop.', 404);
        }

        if (! $this->isShopOwner($request, $shop)) {
            return ApiResponse::error('Only the shop owner can delete a stock audit.', 403);
        }

        if ($stockAudit->status === 'completed') {
            return ApiResponse::error('Completed stock audits cannot be deleted.', 422);
        }

        $stockAudit->delete();

        return ApiResponse::success('Stock audit draft deleted.');
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     */
    private function syncDraftItems(StockAudit $audit, array $items, \Illuminate\Support\Collection $products): void
    {
        $totalItems = 0;
        $matchedItems = 0;
        $varianceItems = 0;
        $totalVarianceValue = 0.0;

        foreach ($items as $row) {
            /** @var Product $product */
            $product = $products->get((int) $row['product_id']);
            $systemQty = (int) $product->stock_quantity;
            $countedQty = (int) $row['counted_quantity'];
            $varianceQty = $countedQty - $systemQty;
            $unitCost = (float) $product->purchase_price;
            $varianceValue = round($varianceQty * $unitCost, 2);

            StockAuditItem::create([
                'stock_audit_id' => $audit->id,
                'product_id' => $product->id,
                'system_quantity' => $systemQty,
                'counted_quantity' => $countedQty,
                'variance_quantity' => $varianceQty,
                'unit_cost' => $unitCost,
                'variance_value' => $varianceValue,
                'note' => $row['note'] ?? null,
            ]);

            $totalItems++;
            if ($varianceQty === 0) {
                $matchedItems++;
            } else {
                $varianceItems++;
                $totalVarianceValue += $varianceValue;
            }
        }

        $audit->update([
            'total_items' => $totalItems,
            'matched_items' => $matchedItems,
            'variance_items' => $varianceItems,
            'variance_value' => round($totalVarianceValue, 2),
        ]);
    }

    private function canAccessShop(Request $request, Shop $shop): bool
    {
        return $shop->users()
            ->whereKey($request->user()->id)
            ->wherePivot('status', 'active')
            ->exists();
    }

    private function isShopOwner(Request $request, Shop $shop): bool
    {
        return (int) $request->user()->id === (int) $shop->owner_user_id;
    }
}
