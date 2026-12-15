@php
    $sidebarPendingPayments = $pendingPaymentsCount ?? \App\Models\SubscriptionPayment::where('status', 'pending')->count();
@endphp

<aside class="sidebar" data-sidebar>
    <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="{{ config('brand.name') }} dashboard">
        <img src="{{ asset(config('brand.logo_light')) }}" alt="{{ config('brand.name') }}">
    </a>

    <nav class="nav" aria-label="Admin navigation">
        <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif href="{{ route('admin.dashboard') }}">Dashboard</a>
        <a class="{{ request()->routeIs('admin.admins.*') ? 'active' : '' }}" @if (request()->routeIs('admin.admins.*')) aria-current="page" @endif href="{{ route('admin.admins.index') }}">Admin Users</a>
        <a class="{{ request()->routeIs('admin.api-users.*') ? 'active' : '' }}" @if (request()->routeIs('admin.api-users.*')) aria-current="page" @endif href="{{ route('admin.api-users.index') }}">Shopkeepers</a>
        <a class="{{ request()->routeIs('admin.plans.*') ? 'active' : '' }}" @if (request()->routeIs('admin.plans.*')) aria-current="page" @endif href="{{ route('admin.plans.index') }}">Plans</a>
        <a class="{{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" @if (request()->routeIs('admin.subscriptions.*')) aria-current="page" @endif href="{{ route('admin.subscriptions.index') }}">Subscriptions</a>
        <a class="{{ request()->routeIs('admin.subscription-payments.*') ? 'active' : '' }}" @if (request()->routeIs('admin.subscription-payments.*')) aria-current="page" @endif href="{{ route('admin.subscription-payments.index') }}">
            <span>Payment Reviews</span>
            @if ($sidebarPendingPayments > 0)
                <span class="nav-badge" aria-label="{{ $sidebarPendingPayments }} pending payment reviews">{{ $sidebarPendingPayments }}</span>
            @endif
        </a>
        <a href="{{ url('/api/documentation') }}" target="_blank" rel="noopener noreferrer">Swagger API Docs</a>
        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button class="logout" type="submit" data-loading-text="Logging out...">Logout</button>
        </form>
    </nav>
</aside>
