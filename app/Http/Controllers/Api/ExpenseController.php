<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreExpenseRequest;
use App\Http\Requests\Api\StoreExpenseTypeRequest;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\Shop;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExpenseController extends Controller
{
    public function types(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        return ApiResponse::success('Expense types fetched.', [
            'expense_types' => $shop->expenseTypes()->latest()->paginate(20),
        ]);
    }

    public function storeType(StoreExpenseTypeRequest $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validated();
        $slug = $this->uniqueTypeSlug($shop, $data['name']);

        $type = $shop->expenseTypes()->create([
            'name' => $data['name'],
            'slug' => $slug,
            'status' => $data['status'] ?? 'active',
        ]);

        return ApiResponse::success('Expense type created.', [
            'expense_type' => $type,
        ], 201);
    }

    public function index(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'expense_type_id' => ['nullable', 'integer'],
        ]);

        $expenses = $shop->expenses();
        $filteredExpenses = $this->applyFilters(clone $expenses, $data);

        return ApiResponse::success('Expenses fetched.', [
            'filters' => [
                'date_from' => $data['date_from'] ?? null,
                'date_to' => $data['date_to'] ?? null,
                'expense_type_id' => isset($data['expense_type_id']) ? (int) $data['expense_type_id'] : null,
            ],
            'summary' => [
                'today_total' => (float) (clone $expenses)->whereDate('expense_date', today())->sum('amount'),
                'month_total' => (float) (clone $expenses)->whereYear('expense_date', today()->year)->whereMonth('expense_date', today()->month)->sum('amount'),
                'overall_total' => (float) (clone $expenses)->sum('amount'),
                'filtered_total' => (float) (clone $filteredExpenses)->sum('amount'),
                'total_entries' => (clone $filteredExpenses)->count(),
            ],
            'expenses' => $this->applyFilters($shop->expenses()->with(['type', 'user:id,name,email']), $data)
                ->latest('expense_date')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function store(StoreExpenseRequest $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $data = $request->validated();

        if (! empty($data['expense_type_id']) && ! $shop->expenseTypes()->whereKey($data['expense_type_id'])->exists()) {
            return ApiResponse::error('Expense type does not belong to this shop.', 422);
        }

        $expense = $shop->expenses()->create([
            'expense_type_id' => $data['expense_type_id'] ?? null,
            'user_id' => $request->user()->id,
            'amount' => $data['amount'],
            'expense_date' => $data['expense_date'],
            'description' => $data['description'] ?? null,
        ]);

        return ApiResponse::success('Expense added.', [
            'expense' => $expense->load(['type', 'user:id,name,email']),
        ], 201);
    }

    public function update(Request $request, Shop $shop, Expense $expense): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($expense->shop_id !== $shop->id) {
            return ApiResponse::error('Expense does not belong to this shop.', 404);
        }

        $data = $request->validate([
            'expense_type_id' => ['sometimes', 'nullable', 'integer', 'exists:expense_types,id'],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'expense_date' => ['sometimes', 'required', 'date'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if (! empty($data['expense_type_id']) && ! $shop->expenseTypes()->whereKey($data['expense_type_id'])->exists()) {
            return ApiResponse::error('Expense type does not belong to this shop.', 422);
        }

        $expense->update($data);

        return ApiResponse::success('Expense updated.', [
            'expense' => $expense->fresh()->load(['type', 'user:id,name,email']),
        ]);
    }

    public function destroy(Request $request, Shop $shop, Expense $expense): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ($expense->shop_id !== $shop->id) {
            return ApiResponse::error('Expense does not belong to this shop.', 404);
        }

        $expense->delete();

        return ApiResponse::success('Expense deleted.');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(mixed $query, array $filters): mixed
    {
        return $query
            ->when($filters['date_from'] ?? null, fn ($builder, $dateFrom) => $builder->whereDate('expense_date', '>=', $dateFrom))
            ->when($filters['date_to'] ?? null, fn ($builder, $dateTo) => $builder->whereDate('expense_date', '<=', $dateTo))
            ->when($filters['expense_type_id'] ?? null, fn ($builder, $typeId) => $builder->where('expense_type_id', (int) $typeId));
    }

    private function canAccessShop(Request $request, Shop $shop): bool
    {
        return $shop->users()
            ->whereKey($request->user()->id)
            ->wherePivot('status', 'active')
            ->exists();
    }

    private function uniqueTypeSlug(Shop $shop, string $name): string
    {
        $base = Str::slug($name) ?: 'expense-type';
        $slug = $base;
        $counter = 2;

        while ($shop->expenseTypes()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
