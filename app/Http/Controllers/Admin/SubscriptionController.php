<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubscriptionRequest;
use App\Http\Requests\Admin\UpdateSubscriptionRequest;
use App\Models\Plan;
use App\Models\Shop;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = in_array($request->integer('per_page', 25), [10, 25, 50, 100], true)
            ? $request->integer('per_page', 25)
            : 25;

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => trim((string) $request->query('status', '')),
            'plan_id' => $request->integer('plan_id') ?: null,
            'per_page' => $perPage,
        ];

        $subscriptions = Subscription::with(['shop.owner:id,name,email', 'plan'])
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->whereHas('shop', function ($shopQuery) use ($term): void {
                    $shopQuery->where('name', 'like', $term)
                        ->orWhereHas('owner', function ($ownerQuery) use ($term): void {
                            $ownerQuery->where('name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })
            ->when(
                in_array($filters['status'], array_keys($this->statuses()), true),
                fn ($q) => $q->where('status', $filters['status']),
            )
            ->when($filters['plan_id'], fn ($q, $planId) => $q->where('plan_id', $planId))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'plans' => Plan::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => $this->statuses(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.subscriptions.create', [
            'plans' => Plan::query()->where('is_active', true)->orderBy('name')->get(),
            'shops' => Shop::query()->orderBy('name')->get(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(StoreSubscriptionRequest $request): RedirectResponse
    {
        $data = $this->normalize($request->validated());

        Subscription::create($data);

        return redirect()->route('admin.subscriptions.index')->with('status', 'Subscription created.');
    }

    public function edit(Subscription $subscription): View
    {
        return view('admin.subscriptions.edit', [
            'subscription' => $subscription,
            'plans' => Plan::query()->orderBy('name')->get(),
            'shops' => Shop::query()->orderBy('name')->get(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(UpdateSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $subscription->update($this->normalize($request->validated()));

        return redirect()->route('admin.subscriptions.index')->with('status', 'Subscription updated.');
    }

    public function destroy(Subscription $subscription): RedirectResponse
    {
        $subscription->delete();

        return redirect()->route('admin.subscriptions.index')->with('status', 'Subscription deleted.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $plan = Plan::findOrFail($data['plan_id']);

        $startsAt = ! empty($data['starts_at'])
            ? Carbon::parse($data['starts_at'])
            : now();

        $endsAt = ! empty($data['ends_at'])
            ? Carbon::parse($data['ends_at'])
            : $startsAt->copy()->addDays($plan->duration_days);

        $data['price'] = $data['price'] ?? $plan->price;
        $data['starts_at'] = $startsAt->toDateString();
        $data['ends_at'] = $endsAt->toDateString();
        $data['subscribed_at'] = $data['subscribed_at'] ?? now();

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function statuses(): array
    {
        return [
            'pending' => 'Pending',
            'trial' => 'Trial',
            'active' => 'Active',
            'expired' => 'Expired',
            'cancelled' => 'Cancelled',
        ];
    }
}
