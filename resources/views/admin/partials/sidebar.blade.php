@php
    $sidebarPendingPayments = $pendingPaymentsCount ?? \App\Models\SubscriptionPayment::where('status', 'pending')->count();
@endphp

<aside class="sidebar" data-sidebar>
    <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="{{ config('brand.name') }} dashboard">
        <img src="{{ asset(config('brand.logo_light')) }}" alt="{{ config('brand.name') }}">
    </a>

    <nav class="nav" aria-label="Admin navigation">
        <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif href="{{ route('admin.dashboard') }}">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                </svg>
                <span>Dashboard</span>
            </span>
        </a>

        <a class="{{ request()->routeIs('admin.api-users.*', 'admin.users.*') ? 'active' : '' }}" @if (request()->routeIs('admin.api-users.*', 'admin.users.*')) aria-current="page" @endif href="{{ route('admin.api-users.index') }}">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span>Shopkeepers</span>
            </span>
        </a>

        <a class="{{ request()->routeIs('admin.plans.*') ? 'active' : '' }}" @if (request()->routeIs('admin.plans.*')) aria-current="page" @endif href="{{ route('admin.plans.index') }}">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                    <polyline points="2 17 12 22 22 17"></polyline>
                    <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
                <span>Plans</span>
            </span>
        </a>

        <a class="{{ request()->routeIs('admin.shop-types.*') ? 'active' : '' }}" @if (request()->routeIs('admin.shop-types.*')) aria-current="page" @endif href="{{ route('admin.shop-types.index') }}">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                    <line x1="7" y1="7" x2="7.01" y2="7"></line>
                </svg>
                <span>Shop Types</span>
            </span>
        </a>

        <a class="{{ request()->routeIs('admin.global-catalog.*') ? 'active' : '' }}" @if (request()->routeIs('admin.global-catalog.*')) aria-current="page" @endif href="{{ route('admin.global-catalog.index') }}">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                </svg>
                <span>Global Catalog</span>
            </span>
        </a>

        <a class="{{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" @if (request()->routeIs('admin.subscriptions.*')) aria-current="page" @endif href="{{ route('admin.subscriptions.index') }}">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                    <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
                <span>Subscriptions</span>
            </span>
        </a>

        <a class="{{ request()->routeIs('admin.subscription-payments.*') ? 'active' : '' }}" @if (request()->routeIs('admin.subscription-payments.*')) aria-current="page" @endif href="{{ route('admin.subscription-payments.index') }}">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span>Payment Reviews</span>
            </span>
            @if ($sidebarPendingPayments > 0)
                <span class="nav-badge" aria-label="{{ $sidebarPendingPayments }} pending payment reviews">{{ $sidebarPendingPayments }}</span>
            @endif
        </a>

        <a class="{{ request()->routeIs('admin.admins.*') ? 'active' : '' }}" @if (request()->routeIs('admin.admins.*')) aria-current="page" @endif href="{{ route('admin.admins.index') }}">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <circle cx="12" cy="10" r="2.5"></circle>
                </svg>
                <span>Admin Users</span>
            </span>
        </a>

        <a href="{{ url('/api/documentation') }}" target="_blank" rel="noopener noreferrer">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
                <span>Swagger API Docs</span>
            </span>
        </a>

        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button class="logout" type="submit" data-loading-text="Logging out...">
                <span class="nav-label">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Logout</span>
                </span>
            </button>
        </form>
    </nav>
</aside>
