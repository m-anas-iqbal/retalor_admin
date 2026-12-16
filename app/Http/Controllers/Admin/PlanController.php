<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlanRequest;
use App\Http\Requests\Admin\UpdatePlanRequest;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = in_array($request->integer('per_page', 25), [10, 25, 50, 100], true)
            ? $request->integer('per_page', 25)
            : 25;

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => trim((string) $request->query('status', '')),
            'type' => trim((string) $request->query('type', '')),
            'per_page' => $perPage,
        ];

        $plans = Plan::withCount('subscriptions')
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('duration_label', 'like', $term);
                });
            })
            ->when($filters['status'] === 'active', fn ($q) => $q->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($filters['type'] === 'trial', fn ($q) => $q->where('is_trial', true))
            ->when($filters['type'] === 'paid', fn ($q) => $q->where('is_trial', false)->where('price', '>', 0))
            ->when($filters['type'] === 'one_time', fn ($q) => $q->where('is_one_time', true))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.plans.index', [
            'plans' => $plans,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.plans.create');
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['name']);
        $data['duration_label'] = filled($data['duration_label'] ?? null) ? trim((string) $data['duration_label']) : null;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['is_trial'] = (bool) ($data['is_trial'] ?? false);
        $data['is_one_time'] = (bool) ($data['is_one_time'] ?? false);
        $data['allow_investor_view'] = (bool) ($data['allow_investor_view'] ?? false);

        Plan::create($data);

        return redirect()->route('admin.plans.index')->with('status', 'Plan created.');
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.edit', compact('plan'));
    }

    public function update(UpdatePlanRequest $request, Plan $plan): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['name'], $plan);
        $data['duration_label'] = filled($data['duration_label'] ?? null) ? trim((string) $data['duration_label']) : null;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['is_trial'] = (bool) ($data['is_trial'] ?? false);
        $data['is_one_time'] = (bool) ($data['is_one_time'] ?? false);
        $data['allow_investor_view'] = (bool) ($data['allow_investor_view'] ?? false);

        $plan->update($data);

        return redirect()->route('admin.plans.index')->with('status', 'Plan updated.');
    }

    public function destroy(Request $request, Plan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            return back()->withErrors(['plan' => 'This plan has subscriptions and cannot be deleted.']);
        }

        $plan->delete();

        return redirect()->route('admin.plans.index')->with('status', 'Plan deleted.');
    }

    private function uniqueSlug(string $name, ?Plan $plan = null): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $counter = 2;

        $query = Plan::query();

        if ($plan) {
            $query->whereKeyNot($plan->id);
        }

        while ((clone $query)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
