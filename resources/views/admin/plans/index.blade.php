@extends('admin.layouts.app')

@section('title', 'Plans — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Plans</h1>
        <a class="button primary" href="{{ route('admin.plans.create') }}">Add Plan</a>
    </div>

    <section class="panel">
        <div class="table-panel">
            <table class="data-table">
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
                        @php($usageCount = (int) ($plan->subscriptions_count ?? 0))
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
                            <td>{{ $plan->max_shops }} shops / {{ $plan->max_users }} users</td>
                            <td>{{ $usageCount }} {{ $usageCount === 1 ? 'shop' : 'shops' }}</td>
                            <td>
                                <span class="badge {{ $plan->is_active ? 'badge-success' : 'badge-muted' }}">
                                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.plans.edit', $plan) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.plans.destroy', $plan) }}">
                                        @csrf
                                        @method('delete')
                                        <button class="button danger" type="submit" data-loading-text="Deleting..." onclick="return confirm('Delete this plan?')">Delete</button>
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
