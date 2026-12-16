<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\Shop;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $search = trim((string) $request->query('search', ''));

        $customers = $shop->customers()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->latest('id')
            ->get();

        $totalReceivable = (float) $shop->customers()
            ->where('current_balance', '>', 0)
            ->sum('current_balance');

        return ApiResponse::success('Customers fetched.', [
            'summary' => [
                'total_customers' => $shop->customers()->count(),
                'total_receivable' => round($totalReceivable, 2),
            ],
            'customers' => $customers,
        ]);
    }

    public function store(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $opening = round((float) ($data['opening_balance'] ?? 0), 2);

        $customer = $shop->customers()->create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'opening_balance' => $opening,
            'current_balance' => $opening,
            'status' => $data['status'] ?? 'active',
        ]);

        return ApiResponse::success('Customer added.', [
            'customer' => $customer,
        ], 201);
    }

    public function update(Request $request, Shop $shop, Customer $customer): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($customer->shop_id !== $shop->id) {
            return ApiResponse::error('Customer does not belong to this shop.', 404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'required', Rule::in(['active', 'inactive'])],
        ]);

        $customer->update($data);

        return ApiResponse::success('Customer updated.', [
            'customer' => $customer->fresh(),
        ]);
    }

    public function destroy(Request $request, Shop $shop, Customer $customer): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($customer->shop_id !== $shop->id) {
            return ApiResponse::error('Customer does not belong to this shop.', 404);
        }

        $customer->delete();

        return ApiResponse::success('Customer deleted.');
    }

    public function transactions(Request $request, Shop $shop, Customer $customer): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($customer->shop_id !== $shop->id) {
            return ApiResponse::error('Customer does not belong to this shop.', 404);
        }

        $transactions = $customer->transactions()
            ->with('user:id,name,email')
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(30);

        return ApiResponse::success('Customer transactions fetched.', [
            'customer' => $customer,
            'transactions' => $transactions,
        ]);
    }

    public function storeTransaction(Request $request, Shop $shop, Customer $customer): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($customer->shop_id !== $shop->id) {
            return ApiResponse::error('Customer does not belong to this shop.', 404);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(['debit', 'credit'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'transaction_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        [$updatedCustomer, $transaction] = DB::transaction(function () use ($request, $shop, $customer, $data): array {
            /** @var Customer $locked */
            $locked = Customer::query()
                ->where('shop_id', $shop->id)
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = round((float) $data['amount'], 2);
            $delta = $data['type'] === 'debit' ? $amount : -$amount;
            $newBalance = round((float) $locked->current_balance + $delta, 2);

            $locked->update(['current_balance' => $newBalance]);

            $transaction = CustomerTransaction::create([
                'shop_id' => $shop->id,
                'customer_id' => $locked->id,
                'user_id' => $request->user()->id,
                'type' => $data['type'],
                'amount' => $amount,
                'balance_after' => $newBalance,
                'transaction_date' => $data['transaction_date'] ?? today()->toDateString(),
                'note' => $data['note'] ?? null,
            ]);

            return [$locked->fresh(), $transaction->load('user:id,name,email')];
        });

        return ApiResponse::success('Customer transaction recorded.', [
            'customer' => $updatedCustomer,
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
