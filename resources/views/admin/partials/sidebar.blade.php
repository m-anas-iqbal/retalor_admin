@php
    $sidebarPendingPayments = $pendingPaymentsCount ?? \App\Models\SubscriptionPayment::where('status', 'pending')->count();
    $isCatalogSection = request()->routeIs('admin.shop-types.*', 'admin.global-catalog.*');
    $isBillingSection = request()->routeIs('admin.plans.*', 'admin.subscriptions.*', 'admin.subscription-payments.*');
    $isUsersSection = request()->routeIs('admin.shops.*', 'admin.api-users.*', 'admin.users.*', 'admin.admins.*');
@endphp

<aside class="sidebar" data-sidebar>
    <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="{{ config('brand.name') }} dashboard">
        <img src="{{ asset(config('brand.logo_light')) }}" alt="{{ config('brand.name') }}">
    </a>

    <nav class="nav" aria-label="Admin navigation">
        {{-- Dashboard --}}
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

        {{-- Dropdown 1: Catalog --}}
        <details class="nav-group" @if ($isCatalogSection) open @endif>
            <summary class="nav-group-toggle">
                <span class="nav-label">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                    <span>Catalog</span>
                </span>
                <span class="nav-group-meta">
                    <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </span>
            </summary>
            <div class="nav-sublist">
                <a class="{{ request()->routeIs('admin.shop-types.*') ? 'active' : '' }}" @if (request()->routeIs('admin.shop-types.*')) aria-current="page" @endif href="{{ route('admin.shop-types.index') }}">
                    <span>Shop Types</span>
                </a>
                <a class="{{ request()->routeIs('admin.global-catalog.categories.*') ? 'active' : '' }}" @if (request()->routeIs('admin.global-catalog.categories.*')) aria-current="page" @endif href="{{ route('admin.global-catalog.categories.index') }}">
                    <span>Global Categories</span>
                </a>
                <a class="{{ request()->routeIs('admin.global-catalog.products.*') ? 'active' : '' }}" @if (request()->routeIs('admin.global-catalog.products.*')) aria-current="page" @endif href="{{ route('admin.global-catalog.products.index') }}">
                    <span>Global Products</span>
                </a>
                <a class="{{ request()->routeIs('admin.global-catalog.push') ? 'active' : '' }}" @if (request()->routeIs('admin.global-catalog.push')) aria-current="page" @endif href="{{ route('admin.global-catalog.push') }}">
                    <span>Push to Shop</span>
                </a>
            </div>
        </details>

        {{-- Dropdown 2: Billing & Plans --}}
        <details class="nav-group" @if ($isBillingSection) open @endif>
            <summary class="nav-group-toggle">
                <span class="nav-label">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                    <span>Billing &amp; Plans</span>
                </span>
                <span class="nav-group-meta">
                    @if ($sidebarPendingPayments > 0)
                        <span class="nav-badge" aria-label="{{ $sidebarPendingPayments }} pending payment reviews">{{ $sidebarPendingPayments }}</span>
                    @endif
                    <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </span>
            </summary>
            <div class="nav-sublist">
                <a class="{{ request()->routeIs('admin.plans.*') ? 'active' : '' }}" @if (request()->routeIs('admin.plans.*')) aria-current="page" @endif href="{{ route('admin.plans.index') }}">
                    <span>Plans</span>
                </a>
                <a class="{{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" @if (request()->routeIs('admin.subscriptions.*')) aria-current="page" @endif href="{{ route('admin.subscriptions.index') }}">
                    <span>Subscriptions</span>
                </a>
                <a class="{{ request()->routeIs('admin.subscription-payments.*') ? 'active' : '' }}" @if (request()->routeIs('admin.subscription-payments.*')) aria-current="page" @endif href="{{ route('admin.subscription-payments.index') }}">
                    <span>Payment Reviews</span>
                    @if ($sidebarPendingPayments > 0)
                        <span class="nav-badge" aria-label="{{ $sidebarPendingPayments }} pending payment reviews">{{ $sidebarPendingPayments }}</span>
                    @endif
                </a>
            </div>
        </details>

        {{-- Dropdown 3: Users & Access --}}
        <details class="nav-group" @if ($isUsersSection) open @endif>
            <summary class="nav-group-toggle">
                <span class="nav-label">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <span>Users &amp; Access</span>
                </span>
                <span class="nav-group-meta">
                    <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </span>
            </summary>
            <div class="nav-sublist">
                <a class="{{ request()->routeIs('admin.shops.*') ? 'active' : '' }}" @if (request()->routeIs('admin.shops.*')) aria-current="page" @endif href="{{ route('admin.shops.index') }}">
                    <span>Shops (A–Z)</span>
                </a>
                <a class="{{ request()->routeIs('admin.api-users.*', 'admin.users.*') ? 'active' : '' }}" @if (request()->routeIs('admin.api-users.*', 'admin.users.*')) aria-current="page" @endif href="{{ route('admin.api-users.index') }}">
                    <span>Shopkeepers</span>
                </a>
                <a class="{{ request()->routeIs('admin.admins.*') ? 'active' : '' }}" @if (request()->routeIs('admin.admins.*')) aria-current="page" @endif href="{{ route('admin.admins.index') }}">
                    <span>Admin Users</span>
                </a>
            </div>
        </details>

        <div class="nav-divider" aria-hidden="true"></div>

        {{-- Bottom Links --}}
        <a href="{{ url('/api/documentation') }}" target="_blank" rel="noopener noreferrer">
            <span class="nav-label">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
                <span>API Docs</span>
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
