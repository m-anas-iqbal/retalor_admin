<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreApiUserRequest;
use App\Http\Requests\Admin\UpdateApiUserRequest;
use App\Models\Plan;
use App\Models\Shop;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApiUserController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = $this->resolvePerPage($request);
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'per_page' => $perPage,
        ];

        $users = User::with([
            'shops',
            'ownedShops.subscriptions' => fn ($query) => $query->latest('id')->with('plan'),
        ])
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
        ]);
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = $request->integer('per_page', 25);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25;
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(StoreApiUserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()->route('admin.api-users.index')->with('status', 'API user created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateApiUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (! $data['password']) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.api-users.index')->with('status', 'API user updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return redirect()->route('admin.api-users.index')->with('status', 'API user deleted.');
    }

    public function assignPlanForm(User $user): View
    {
        $user->load([
            'ownedShops.subscriptions' => fn ($query) => $query->latest('id')->with('plan'),
        ]);

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        return view('admin.users.assign-plan', compact('user', 'plans'));
    }

    public function assignPlan(Request $request, User $user): RedirectResponse
    {
        $endsAtRules = ['nullable', 'date'];
        if ($request->filled('starts_at')) {
            $endsAtRules[] = 'after_or_equal:starts_at';
        }

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
            'new_shop_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'trial'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => $endsAtRules,
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var Plan $plan */
        $plan = Plan::findOrFail($validated['plan_id']);

        $startsAt = ! empty($validated['starts_at'])
            ? Carbon::parse($validated['starts_at'])
            : now();

        $endsAt = ! empty($validated['ends_at'])
            ? Carbon::parse($validated['ends_at'])
            : $startsAt->copy()->addDays($plan->duration_days);

        $shop = DB::transaction(function () use ($user, $plan, $validated, $startsAt, $endsAt): Shop {
            $targetShop = null;

            if (! empty($validated['shop_id'])) {
                $targetShop = Shop::findOrFail($validated['shop_id']);

                if ((int) $targetShop->owner_user_id !== (int) $user->id) {
                    $targetShop->update(['owner_user_id' => $user->id]);
                }

                if (! $targetShop->users()->whereKey($user->id)->exists()) {
                    $targetShop->users()->attach($user->id, [
                        'role' => 'owner',
                        'status' => 'active',
                    ]);
                }
            } else {
                $targetShop = $user->ownedShops()->oldest('id')->first();

                if ($targetShop === null) {
                    $shopName = filled($validated['new_shop_name'] ?? null)
                        ? trim((string) $validated['new_shop_name'])
                        : "{$user->name}'s Shop";

                    $targetShop = Shop::create([
                        'owner_user_id' => $user->id,
                        'name' => $shopName,
                        'slug' => $this->uniqueShopSlug($shopName),
                        'email' => $user->email,
                        'status' => 'active',
                    ]);

                    $targetShop->users()->attach($user->id, [
                        'role' => 'owner',
                        'status' => 'active',
                    ]);
                }
            }

            Subscription::create([
                'shop_id' => $targetShop->id,
                'plan_id' => $plan->id,
                'status' => $validated['status'],
                'price' => $plan->price,
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $endsAt->toDateString(),
                'trial_ends_at' => $validated['status'] === 'trial' ? $endsAt->toDateString() : null,
                'subscribed_at' => now(),
                'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : 'Manually assigned by admin.',
            ]);

            return $targetShop;
        });

        return redirect()
            ->route('admin.api-users.index')
            ->with('status', "Plan '{$plan->name}' assigned to {$user->name} ({$shop->name}) until {$endsAt->toDateString()}.");
    }

    private function uniqueShopSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'shop';
        $slug = $base;
        $counter = 2;

        while (Shop::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
