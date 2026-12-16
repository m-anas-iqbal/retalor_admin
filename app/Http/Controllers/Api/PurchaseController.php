<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseController extends Controller
{
    public function index(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'supplier_id' => ['nullable', 'integer'],
            'payment_status' => ['nullable', Rule::in(['cash', 'credit', 'partial'])],
        ]);

        $baseQuery = $shop->purchases();
        $filteredQuery = $this->applyFilters(clone $baseQuery, $data);

        $creditDue = (float) (clone $filteredQuery)
            ->selectRaw('COALESCE(SUM(CASE WHEN amount > paid_amount THEN amount - paid_amount ELSE 0 END), 0) as due')
            ->value('due');

        return ApiResponse::success('Purchases fetched.', [
            'filters' => [
                'date_from' => $data['date_from'] ?? null,
                'date_to' => $data['date_to'] ?? null,
                'supplier_id' => isset($data['supplier_id']) ? (int) $data['supplier_id'] : null,
                'payment_status' => $data['payment_status'] ?? null,
            ],
            'summary' => [
                'today_total' => (float) (clone $baseQuery)->whereDate('start_date', today())->sum('amount'),
                'month_total' => (float) (clone $baseQuery)
                    ->whereYear('start_date', today()->year)
                    ->whereMonth('start_date', today()->month)
                    ->sum('amount'),
                'filtered_total' => (float) (clone $filteredQuery)->sum('amount'),
                'credit_due' => round($creditDue, 2),
                'total_entries' => (clone $filteredQuery)->count(),
            ],
            'purchases' => $this->applyFilters(
                $shop->purchases()->with(['supplier:id,name,company,phone', 'user:id,name,email']),
                $data,
            )
                ->latest('start_date')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function store(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'payment_status' => ['nullable', Rule::in(['cash', 'credit', 'partial'])],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'description' => ['nullable', 'string', 'max:2000'],
            'slip_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if (! empty($data['supplier_id']) && ! $shop->suppliers()->whereKey($data['supplier_id'])->exists()) {
            return ApiResponse::error('Supplier does not belong to this shop.', 422);
        }

        $startDate = $data['start_date'] ?? today()->toDateString();
        $endDate = $data['end_date'] ?? $startDate;

        if ($endDate < $startDate) {
            return ApiResponse::error('Validation failed.', 422, [
                'end_date' => ['The end date field must be a date after or equal to start date.'],
            ]);
        }

        $startTime = $data['start_time'] ?? '09:00';
        $endTime = $data['end_time'] ?? '21:00';

        if ($startDate === $endDate && $endTime <= $startTime) {
            return ApiResponse::error('Validation failed.', 422, [
                'end_time' => ['The end time field must be a date after start time.'],
            ]);
        }

        $amount = round((float) $data['amount'], 2);
        $paymentStatus = $data['payment_status'] ?? 'cash';

        if ($paymentStatus === 'cash') {
            $paidAmount = $amount;
        } elseif ($paymentStatus === 'credit') {
            $paidAmount = 0.0;
        } else {
            $paidAmount = round(min(max((float) ($data['paid_amount'] ?? 0), 0), $amount), 2);
        }

        $slipPath = null;
        if ($request->hasFile('slip_image')) {
            $slipPath = $request->file('slip_image')->store('purchase-slips', 'local');
        }

        $purchase = DB::transaction(function () use (
            $request,
            $shop,
            $data,
            $startDate,
            $endDate,
            $startTime,
            $endTime,
            $amount,
            $paidAmount,
            $paymentStatus,
            $slipPath
        ): Purchase {
            $purchase = $shop->purchases()->create([
                'supplier_id' => $data['supplier_id'] ?? null,
                'user_id' => $request->user()->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'amount' => $amount,
                'paid_amount' => $paidAmount,
                'payment_status' => $paymentStatus,
                'description' => $data['description'] ?? null,
                'slip_path' => $slipPath,
            ]);

            $due = round($amount - $paidAmount, 2);

            if (! empty($data['supplier_id']) && $due > 0) {
                /** @var Supplier $supplier */
                $supplier = Supplier::query()
                    ->where('shop_id', $shop->id)
                    ->whereKey($data['supplier_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $newBalance = round((float) $supplier->current_balance + $due, 2);
                $supplier->update(['current_balance' => $newBalance]);

                SupplierTransaction::create([
                    'shop_id' => $shop->id,
                    'supplier_id' => $supplier->id,
                    'purchase_id' => $purchase->id,
                    'user_id' => $request->user()->id,
                    'type' => 'purchase',
                    'amount' => $due,
                    'balance_after' => $newBalance,
                    'transaction_date' => $startDate,
                    'note' => $data['description'] ?? 'Credit purchase #'.$purchase->id,
                ]);
            }

            return $purchase;
        });

        return ApiResponse::success('Purchase added.', [
            'purchase' => $purchase->load(['supplier:id,name,company,phone', 'user:id,name,email']),
        ], 201);
    }

    public function update(Request $request, Shop $shop, Purchase $purchase): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($purchase->shop_id !== $shop->id) {
            return ApiResponse::error('Purchase does not belong to this shop.', 404);
        }

        $data = $request->validate([
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'supplier_id' => ['sometimes', 'nullable', 'integer', 'exists:suppliers,id'],
            'payment_status' => ['sometimes', 'required', Rule::in(['cash', 'credit', 'partial'])],
            'paid_amount' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date'],
            'start_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'end_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'slip_image' => ['sometimes', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if (! empty($data['supplier_id']) && ! $shop->suppliers()->whereKey($data['supplier_id'])->exists()) {
            return ApiResponse::error('Supplier does not belong to this shop.', 422);
        }

        $startDate = $data['start_date'] ?? $purchase->start_date->toDateString();
        $endDate = $data['end_date'] ?? $purchase->end_date->toDateString();

        if ($endDate < $startDate) {
            return ApiResponse::error('Validation failed.', 422, [
                'end_date' => ['The end date field must be a date after or equal to start date.'],
            ]);
        }

        $startTime = $data['start_time'] ?? substr((string) $purchase->start_time, 0, 5);
        $endTime = $data['end_time'] ?? substr((string) $purchase->end_time, 0, 5);

        if ($startDate === $endDate && $endTime <= $startTime) {
            return ApiResponse::error('Validation failed.', 422, [
                'end_time' => ['The end time field must be a date after start time.'],
            ]);
        }

        $amount = isset($data['amount']) ? round((float) $data['amount'], 2) : (float) $purchase->amount;
        $paymentStatus = $data['payment_status'] ?? $purchase->payment_status;

        if ($paymentStatus === 'cash') {
            $paidAmount = $amount;
        } elseif ($paymentStatus === 'credit') {
            $paidAmount = 0.0;
        } else {
            $paidAmount = round(min(max((float) ($data['paid_amount'] ?? $purchase->paid_amount), 0), $amount), 2);
        }

        $slipPath = $purchase->slip_path;
        if ($request->hasFile('slip_image')) {
            if ($slipPath && Storage::disk('local')->exists($slipPath)) {
                Storage::disk('local')->delete($slipPath);
            }
            $slipPath = $request->file('slip_image')->store('purchase-slips', 'local');
        }

        $purchase->update([
            'supplier_id' => array_key_exists('supplier_id', $data) ? $data['supplier_id'] : $purchase->supplier_id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'amount' => $amount,
            'paid_amount' => $paidAmount,
            'payment_status' => $paymentStatus,
            'description' => array_key_exists('description', $data) ? $data['description'] : $purchase->description,
            'slip_path' => $slipPath,
        ]);

        return ApiResponse::success('Purchase updated.', [
            'purchase' => $purchase->fresh()->load(['supplier:id,name,company,phone', 'user:id,name,email']),
        ]);
    }

    public function destroy(Request $request, Shop $shop, Purchase $purchase): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($purchase->shop_id !== $shop->id) {
            return ApiResponse::error('Purchase does not belong to this shop.', 404);
        }

        if ($purchase->slip_path && Storage::disk('local')->exists($purchase->slip_path)) {
            Storage::disk('local')->delete($purchase->slip_path);
        }

        $purchase->delete();

        return ApiResponse::success('Purchase deleted.');
    }

    public function downloadSlip(Request $request, Shop $shop, Purchase $purchase): StreamedResponse|JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($purchase->shop_id !== $shop->id || ! $purchase->slip_path) {
            return ApiResponse::error('Purchase slip not found.', 404);
        }

        if (! Storage::disk('local')->exists($purchase->slip_path)) {
            return ApiResponse::error('Purchase slip not found.', 404);
        }

        return Storage::disk('local')->download($purchase->slip_path);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(mixed $query, array $filters): mixed
    {
        return $query
            ->when($filters['date_from'] ?? null, fn ($builder, $dateFrom) => $builder->whereDate('start_date', '>=', $dateFrom))
            ->when($filters['date_to'] ?? null, fn ($builder, $dateTo) => $builder->whereDate('start_date', '<=', $dateTo))
            ->when($filters['supplier_id'] ?? null, fn ($builder, $supplierId) => $builder->where('supplier_id', (int) $supplierId))
            ->when($filters['payment_status'] ?? null, fn ($builder, $status) => $builder->where('payment_status', $status));
    }

    private function canAccessShop(Request $request, Shop $shop): bool
    {
        return $shop->users()
            ->whereKey($request->user()->id)
            ->wherePivot('status', 'active')
            ->exists();
    }
}
