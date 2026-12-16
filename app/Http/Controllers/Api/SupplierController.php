<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $search = trim((string) $request->query('search', ''));

        $suppliers = $shop->suppliers()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('company', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->latest('id')
            ->get();

        $totalPayable = (float) $shop->suppliers()
            ->where('current_balance', '>', 0)
            ->sum('current_balance');

        return ApiResponse::success('Suppliers fetched.', [
            'summary' => [
                'total_suppliers' => $shop->suppliers()->count(),
                'total_payable' => round($totalPayable, 2),
            ],
            'suppliers' => $suppliers,
        ]);
    }

    public function store(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $opening = round((float) ($data['opening_balance'] ?? 0), 2);

        $supplier = $shop->suppliers()->create([
            'name' => $data['name'],
            'company' => $data['company'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'opening_balance' => $opening,
            'current_balance' => $opening,
            'status' => $data['status'] ?? 'active',
        ]);

        return ApiResponse::success('Supplier added.', [
            'supplier' => $supplier,
        ], 201);
    }

    public function update(Request $request, Shop $shop, Supplier $supplier): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($supplier->shop_id !== $shop->id) {
            return ApiResponse::error('Supplier does not belong to this shop.', 404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'company' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'required', Rule::in(['active', 'inactive'])],
        ]);

        $supplier->update($data);

        return ApiResponse::success('Supplier updated.', [
            'supplier' => $supplier->fresh(),
        ]);
    }

    public function destroy(Request $request, Shop $shop, Supplier $supplier): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($supplier->shop_id !== $shop->id) {
            return ApiResponse::error('Supplier does not belong to this shop.', 404);
        }

        $supplier->delete();

        return ApiResponse::success('Supplier deleted.');
    }

    public function transactions(Request $request, Shop $shop, Supplier $supplier): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($supplier->shop_id !== $shop->id) {
            return ApiResponse::error('Supplier does not belong to this shop.', 404);
        }

        $transactions = $supplier->transactions()
            ->with('user:id,name,email')
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(30);

        return ApiResponse::success('Supplier transactions fetched.', [
            'supplier' => $supplier,
            'transactions' => $transactions,
        ]);
    }

    public function storeTransaction(Request $request, Shop $shop, Supplier $supplier): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($supplier->shop_id !== $shop->id) {
            return ApiResponse::error('Supplier does not belong to this shop.', 404);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(['purchase', 'payment'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'transaction_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        [$updatedSupplier, $transaction] = DB::transaction(function () use ($request, $shop, $supplier, $data): array {
            /** @var Supplier $locked */
            $locked = Supplier::query()
                ->where('shop_id', $shop->id)
                ->whereKey($supplier->id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = round((float) $data['amount'], 2);
            $delta = $data['type'] === 'purchase' ? $amount : -$amount;
            $newBalance = round((float) $locked->current_balance + $delta, 2);

            $locked->update(['current_balance' => $newBalance]);

            $transaction = SupplierTransaction::create([
                'shop_id' => $shop->id,
                'supplier_id' => $locked->id,
                'user_id' => $request->user()->id,
                'type' => $data['type'],
                'amount' => $amount,
                'balance_after' => $newBalance,
                'transaction_date' => $data['transaction_date'] ?? today()->toDateString(),
                'note' => $data['note'] ?? null,
            ]);

            return [$locked->fresh(), $transaction->load('user:id,name,email')];
        });

        return ApiResponse::success('Supplier transaction recorded.', [
            'supplier' => $updatedSupplier,
            'transaction' => $transaction,
        ], 201);
    }

    private function canAccessShop(Request $request, Shop $shop): bool
    {
        return $shop->users()
            ->whereKey($request->user()->id)
            ->wherePivot('status', 'active')
            ->exists();
    }
}
