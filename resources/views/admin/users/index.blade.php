@extends('admin.layouts.app')

@section('title', 'Shopkeepers — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Shopkeepers</h1>
        <a class="button primary" href="{{ route('admin.api-users.create') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>Add Shopkeeper</span>
        </a>
    </div>

    <section class="panel">
        <form class="filter-bar" method="get" action="{{ route('admin.api-users.index') }}">
            <label class="field">
                <span>Search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or email...">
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

            @if (request()->filled('search'))
                <a class="button" href="{{ route('admin.api-users.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-panel">
            <table class="data-table" data-datatable="true" data-server-paged="true">
                <thead>
                    <tr>
                        <th>Shopkeeper</th>
                        <th>Email</th>
                        <th>Shops &amp; Active Plan</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $ownedShops = $user->ownedShops ?? collect();
                        @endphp
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    <strong>{{ $user->name }}</strong>
                                </div>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if ($ownedShops->isEmpty())
                                    <span class="badge badge-muted">No Shop / No Plan</span>
                                @else
                                    @foreach ($ownedShops as $shop)
                                        @php
                                            $latestSub = $shop->subscriptions->sortByDesc('id')->first();
                                            $subBadge = match ($latestSub?->status) {
                                                'active' => 'badge-success',
                                                'trial', 'pending' => 'badge-warning',
                                                'expired', 'cancelled' => 'badge-danger',
                                                default => 'badge-muted',
                                            };
                                        @endphp
                                        <div class="shop-plan-item">
                                            <strong>{{ $shop->name }}</strong>
                                            @if ($latestSub)
                                                <span class="badge {{ $subBadge }}">
                                                    {{ $latestSub->plan?->name ?? 'Plan' }} · {{ ucfirst($latestSub->status) }}
                                                </span>
                                                @if ($latestSub->ends_at)
                                                    <span class="muted">until {{ $latestSub->ends_at->format('M d, Y') }}</span>
                                                @endif
                                            @else
                                                <span class="badge badge-muted">No Plan</span>
                                            @endif
                                        </div>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button soft" href="{{ route('admin.users.assign-plan', $user) }}">
                                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                                        <span>Assign Plan</span>
                                    </a>
                                    <a class="button" href="{{ route('admin.api-users.edit', $user) }}">
                                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        <span>Edit</span>
                                    </a>
                                    <form method="post" action="{{ route('admin.api-users.destroy', $user) }}">
                                        @csrf
                                        @method('delete')
                                        <button class="button danger" type="submit" data-loading-text="Deleting..." data-confirm="Delete this shopkeeper?" data-confirm-title="Delete Shopkeeper" data-confirm-btn="Yes, Delete" data-confirm-danger="true">
                                            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">No shopkeepers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $users->links() }}</div>
    </section>
@endsection
