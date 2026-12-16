<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreSaleRequest;
use App\Models\Sale;
use App\Models\Shop;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $sales = $shop->sales();
        $filteredSales = $this->applyDateFilters(clone $sales, $data);

        return ApiResponse::success('Sales fetched.', [
            'filters' => [
                'date_from' => $data['date_from'] ?? null,
                'date_to' => $data['date_to'] ?? null,
            ],
            'summary' => [
                'today_total' => (float) (clone $sales)->whereDate('sale_date', today())->sum('sales'),
                'month_total' => (float) (clone $sales)->whereYear('sale_date', today()->year)->whereMonth('sale_date', today()->month)->sum('sales'),
                'overall_total' => (float) (clone $sales)->sum('sales'),
                'filtered_total' => (float) (clone $filteredSales)->sum('sales'),
                'total_entries' => (clone $filteredSales)->count(),
            ],
            'sales' => $this->applyDateFilters($shop->sales()->with('user:id,name,email'), $data)
                ->latest('sale_date')
                ->latest('start_time')
                ->paginate(20),
        ]);
    }

    public function store(StoreSaleRequest $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validated();

        $sale = $shop->sales()->create([
            'user_id' => $request->user()->id,
            'sale_date' => $data['sale_date'],
            'start_date' => $data['start_date'] ?? $data['sale_date'],
            'end_date' => $data['end_date'] ?? ($data['start_date'] ?? $data['sale_date']),
            'start_time' => $data['start_time'] ?? '09:00',
            'end_time' => $data['end_time'] ?? '21:00',
            'sales' => $data['sales'],
        ]);

        return ApiResponse::success('Sale added.', [
            'sale' => $sale->load('user:id,name,email'),
        ], 201);
    }

    public function update(Request $request, Shop $shop, Sale $sale): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($sale->shop_id !== $shop->id) {
            return ApiResponse::error('Sale does not belong to this shop.', 404);
        }

        $data = $request->validate([
            'sale_date' => ['sometimes', 'required', 'date'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],
            'start_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'end_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'sales' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:9999999999.99'],
        ]);

        $startDate = $data['start_date']
            ?? $data['sale_date']
            ?? $sale->start_date?->toDateString()
            ?? $sale->sale_date?->toDateString();
        $endDate = $data['end_date']
            ?? $sale->end_date?->toDateString()
            ?? $startDate;

        if ($endDate < $startDate) {
            return ApiResponse::error('Validation failed.', 422, [
                'end_date' => ['The end date field must be a date after or equal to start date.'],
            ]);
        }

        $startTime = $data['start_time'] ?? substr((string) $sale->start_time, 0, 5);
        $endTime = $data['end_time'] ?? substr((string) $sale->end_time, 0, 5);

        if ($startDate === $endDate && $endTime <= $startTime) {
            return ApiResponse::error('Validation failed.', 422, [
                'end_time' => ['The end time field must be a date after start time.'],
            ]);
        }

        $sale->update([
            'sale_date' => $data['sale_date'] ?? $startDate,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'sales' => $data['sales'] ?? $sale->sales,
        ]);

        return ApiResponse::success('Sale updated.', [
            'sale' => $sale->fresh()->load('user:id,name,email'),
        ]);
    }

    public function destroy(Request $request, Shop $shop, Sale $sale): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($sale->shop_id !== $shop->id) {
            return ApiResponse::error('Sale does not belong to this shop.', 404);
        }

        $sale->delete();

        return ApiResponse::success('Sale deleted.');
    }

    private function canAccessShop(Request $request, Shop $shop): bool
    {
        return $shop->users()
            ->whereKey($request->user()->id)
            ->wherePivot('status', 'active')
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyDateFilters(mixed $query, array $filters): mixed
    {
        return $query
            ->when($filters['date_from'] ?? null, fn ($builder, $dateFrom) => $builder->whereDate('sale_date', '>=', $dateFrom))
            ->when($filters['date_to'] ?? null, fn ($builder, $dateTo) => $builder->whereDate('sale_date', '<=', $dateTo));
    }
}
