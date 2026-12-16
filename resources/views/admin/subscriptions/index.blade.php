@extends('admin.layouts.app')

@section('title', 'Subscriptions — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Subscriptions</h1>
        <a class="button primary" href="{{ route('admin.subscriptions.create') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>Add Subscription</span>
        </a>
    </div>

    <section class="panel">
        <form class="filter-bar" method="get" action="{{ route('admin.subscriptions.index') }}">
            <label class="field">
                <span>Search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Shop or owner name...">
            </label>

            <label class="field">
                <span>Status</span>
                <select name="status">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="trial" @selected(request('status') === 'trial')>Trial</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    <option value="expired" @selected(request('status') === 'expired')>Expired</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                </select>
            </label>

            <label class="field">
                <span>Plan</span>
                <select name="plan_id">
                    <option value="">All Plans</option>
                    @foreach (($plans ?? collect()) as $planOption)
                        <option value="{{ $planOption->id }}" @selected((string) request('plan_id') === (string) $planOption->id)>
                            {{ $planOption->name }}
                        </option>
                    @endforeach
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

            @if (request()->filled('search') || request()->filled('status') || request()->filled('plan_id'))
                <a class="button" href="{{ route('admin.subscriptions.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-panel">
            <table class="data-table" data-datatable="true" data-server-paged="true">
                <thead>
                    <tr>
                        <th>Shop</th>
                        <th>Plan</th>
                        <th>Status</th>
                        <th>Price</th>
                        <th>Period</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subscriptions as $subscription)
                        @php
                            $statusClass = match ($subscription->status) {
                                'active' => 'badge-success',
                                'pending', 'trial' => 'badge-warning',
                                'expired', 'cancelled' => 'badge-danger',
                                default => 'badge-muted',
                            };
                        @endphp
                        <tr>
                            <td>{{ $subscription->shop->name }}</td>
                            <td>{{ $subscription->plan->name }}</td>
                            <td><span class="badge {{ $statusClass }}">{{ ucfirst($subscription->status) }}</span></td>
                            <td>PKR {{ number_format((float) $subscription->price, 2) }}</td>
                            <td>
                                {{ $subscription->starts_at?->format('Y-m-d') ?? '-' }}
                                to
                                {{ $subscription->ends_at?->format('Y-m-d') ?? '-' }}
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.subscriptions.edit', $subscription) }}">
                                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        <span>Edit</span>
                                    </a>
                                    <form method="post" action="{{ route('admin.subscriptions.destroy', $subscription) }}">
                                        @csrf
                                        @method('delete')
                                        <button class="button danger" type="submit" data-loading-text="Deleting..." data-confirm="Delete this subscription?" data-confirm-title="Delete Subscription" data-confirm-btn="Yes, Delete" data-confirm-danger="true">
                                            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No subscriptions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $subscriptions->links() }}</div>
    </section>
@endsection
