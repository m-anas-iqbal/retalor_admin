@extends('admin.layouts.app')

@section('title', 'Shops Directory (A–Z) — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <div>
            <h1 class="title">Shops Directory (A–Z)</h1>
            <p class="muted" style="margin: 4px 0 0;">Inspect any registered shop's catalog, finance, khata, team, audits, and billing in one place.</p>
        </div>
        <a class="button primary" href="{{ route('admin.api-users.create') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>Add Shopkeeper</span>
        </a>
    </div>

    <section class="panel">
        <form class="filter-bar" method="get" action="{{ route('admin.shops.index') }}">
            <label class="field">
                <span>Search</span>
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? request('search') }}"
                    placeholder="Shop name, city, phone, owner..."
                >
            </label>

            <label class="field">
                <span>Shop Type</span>
                <select name="shop_type_id">
                    <option value="">All Shop Types</option>
                    @foreach ($shopTypes as $shopType)
                        <option value="{{ $shopType->id }}" @selected((string) ($filters['shop_type_id'] ?? request('shop_type_id')) === (string) $shopType->id)>
                            {{ $shopType->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="field">
                <span>Plan</span>
                <select name="plan_id">
                    <option value="">All Plans</option>
                    @foreach (($plans ?? collect()) as $planOption)
                        <option value="{{ $planOption->id }}" @selected((string) ($filters['plan_id'] ?? request('plan_id')) === (string) $planOption->id)>
                            {{ $planOption->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="field">
                <span>Status</span>
                <select name="status">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(($filters['status'] ?? request('status')) === 'active')>Active</option>
                    <option value="suspended" @selected(($filters['status'] ?? request('status')) === 'suspended')>Suspended</option>
                    <option value="inactive" @selected(($filters['status'] ?? request('status')) === 'inactive')>Inactive</option>
                </select>
            </label>

            <label class="field field-sm">
                <span>Per Page</span>
                <select name="per_page" data-no-select2>
                    @foreach ([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? request('per_page', 25)) === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>

            <button class="button primary" type="submit">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <span>Filter</span>
            </button>

            @if (! empty($filters['search'] ?? request('search')) || ! empty($filters['shop_type_id'] ?? request('shop_type_id')) || ! empty($filters['plan_id'] ?? request('plan_id')) || ! empty($filters['status'] ?? request('status')))
                <a class="button" href="{{ route('admin.shops.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-panel">
            <table class="data-table" data-datatable="true" data-server-paged="true">
                <thead>
                    <tr>
                        <th>Shop &amp; Type</th>
                        <th>Owner</th>
                        <th>Active Plan &amp; Expiry</th>
                        <th>Quick Stats</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shops as $shop)
                        @php
                            $latestSub = $shop->subscriptions?->sortByDesc('id')->first();
                            $subBadge = match ($latestSub?->status) {
                                'active' => 'badge-success',
                                'trial', 'pending' => 'badge-warning',
                                'expired', 'cancelled' => 'badge-danger',
                                default => 'badge-muted',
                            };
                            $shopStatusBadge = match ($shop->status) {
                                'active' => 'badge-success',
                                'suspended' => 'badge-danger',
                                default => 'badge-muted',
                            };
                            $isSuspended = $shop->status === 'suspended';
                        @endphp
                        <tr>
                            <td>
                                <strong>
                                    <a href="{{ route('admin.shops.show', $shop) }}">{{ $shop->name }}</a>
                                </strong>
                                <div class="badge-row">
                                    @if ($shop->shopType)
                                        <span class="badge badge-muted">{{ $shop->shopType->name }}</span>
                                    @endif
                                    @if ($shop->city)
                                        <span class="muted">{{ $shop->city }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($shop->owner)
                                    <strong>{{ $shop->owner->name }}</strong>
                                    <div class="muted">{{ $shop->owner->email }}</div>
                                @else
                                    <span class="muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($latestSub)
                                    <span class="badge {{ $subBadge }}">
                                        {{ $latestSub->plan?->name ?? 'Plan' }} · {{ ucfirst($latestSub->status) }}
                                    </span>
                                    @if ($latestSub->ends_at)
                                        <div class="muted">Ends {{ $latestSub->ends_at->format('M d, Y') }}</div>
                                    @endif
                                @else
                                    <span class="badge badge-muted">No Plan</span>
                                @endif
                            </td>
                            <td>
                                <div>{{ (int) ($shop->products_count ?? 0) }} Products · {{ (int) ($shop->users_count ?? 0) }} Staff</div>
                                <div class="muted">{{ (int) ($shop->customers_count ?? 0) }} Customers · {{ (int) ($shop->suppliers_count ?? 0) }} Suppliers</div>
                            </td>
                            <td>
                                <span class="badge {{ $shopStatusBadge }}">{{ ucfirst($shop->status ?? 'active') }}</span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button primary" href="{{ route('admin.shops.show', $shop) }}">
                                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <span>View A–Z</span>
                                    </a>

                                    @if ($shop->owner)
                                        <a class="button soft" href="{{ route('admin.users.assign-plan', $shop->owner) }}">
                                            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                                            <span>Assign Plan</span>
                                        </a>
                                    @endif

                                    <form method="post" action="{{ route('admin.shops.toggle-status', $shop) }}">
                                        @csrf
                                        @method('patch')
                                        <button
                                            class="button {{ $isSuspended ? 'soft' : 'danger' }}"
                                            type="submit"
                                            data-loading-text="Updating..."
                                            data-confirm="{{ $isSuspended ? 'Reactivate '.$shop->name.'?' : 'Suspend '.$shop->name.'? Staff will lose access until reactivated.' }}"
                                            data-confirm-title="{{ $isSuspended ? 'Activate Shop' : 'Suspend Shop' }}"
                                            data-confirm-btn="{{ $isSuspended ? 'Yes, Activate' : 'Yes, Suspend' }}"
                                            data-confirm-danger="{{ $isSuspended ? 'false' : 'true' }}"
                                        >
                                            <span>{{ $isSuspended ? 'Activate' : 'Suspend' }}</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No shops found matching your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($shops, 'links'))
            <div class="pagination-wrap">{{ $shops->links() }}</div>
        @endif
    </section>
@endsection
