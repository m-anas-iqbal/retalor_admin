@extends('admin.layouts.app')

@section('title', 'Plans — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Plans</h1>
        <a class="button primary" href="{{ route('admin.plans.create') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>Add Plan</span>
        </a>
    </div>

    <section class="panel">
        <form class="filter-bar" method="get" action="{{ route('admin.plans.index') }}">
            <label class="field">
                <span>Search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Plan name or slug...">
            </label>

            <label class="field">
                <span>Status</span>
                <select name="status">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </label>

            <label class="field">
                <span>Type</span>
                <select name="type">
                    <option value="">All Types</option>
                    <option value="trial" @selected(request('type') === 'trial')>Free Trial</option>
                    <option value="paid" @selected(request('type') === 'paid')>Paid</option>
                    <option value="one_time" @selected(request('type') === 'one_time')>One-Time</option>
                </select>
            </label>

            <label class="field field-sm">
                <span>Per Page</span>
                <select name="per_page" data-no-select2>
                    @foreach ([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) request('per_page', 25) === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>

            <button class="button primary" type="submit">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <span>Filter</span>
            </button>

            @if (request()->filled('search') || request()->filled('status') || request()->filled('type'))
                <a class="button" href="{{ route('admin.plans.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-panel">
            <table class="data-table" data-datatable="true" data-server-paged="true">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th>Limits</th>
                        <th>Usage</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plans as $plan)
                        @php
                            $usageCount = (int) ($plan->subscriptions_count ?? 0);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $plan->name }}</strong>
                                <div class="muted">{{ $plan->slug }}</div>
                                @if ($plan->is_trial || $plan->is_one_time)
                                    <div class="badge-row">
                                        @if ($plan->is_trial)
                                            <span class="badge badge-warning">Trial</span>
                                        @endif
                                        @if ($plan->is_one_time)
                                            <span class="badge badge-muted">One-Time</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ((float) $plan->price <= 0)
                                    <span class="badge badge-success">Free</span>
                                @else
                                    PKR {{ number_format((float) $plan->price, 2) }}
                                @endif
                            </td>
                            <td>
                                <strong>{{ $plan->duration_label ?: $plan->duration_days.' Days' }}</strong>
                                @if ($plan->duration_label)
                                    <div class="muted">{{ $plan->duration_days }} days</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $plan->max_shops }} Shops · {{ $plan->max_users }} Users · {{ $plan->max_investors ?? 0 }} Investors</div>
                                <div class="badge-row">
                                    @if ($plan->allow_investor_view)
                                        <span class="badge badge-success">Investor View</span>
                                    @else
                                        <span class="badge badge-muted">No Investor View</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $usageCount }} {{ $usageCount === 1 ? 'shop' : 'shops' }}</td>
                            <td>
                                <span class="badge {{ $plan->is_active ? 'badge-success' : 'badge-muted' }}">
                                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.plans.edit', $plan) }}">
                                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        <span>Edit</span>
                                    </a>
                                    <form method="post" action="{{ route('admin.plans.destroy', $plan) }}">
                                        @csrf
                                        @method('delete')
                                        <button class="button danger" type="submit" data-loading-text="Deleting..." data-confirm="Delete this plan?" data-confirm-title="Delete Plan" data-confirm-btn="Yes, Delete" data-confirm-danger="true">
                                            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">No plans found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $plans->links() }}</div>
    </section>
@endsection
