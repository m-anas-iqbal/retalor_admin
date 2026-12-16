<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('brand.name').' Admin')</title>
    <link rel="icon" href="{{ asset(config('brand.favicon')) }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/admin/vendor/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/vendor/dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/app.css') }}">
    <script src="{{ asset('assets/admin/vendor/jquery.min.js') }}" defer></script>
    <script src="{{ asset('assets/admin/vendor/select2.min.js') }}" defer></script>
    <script src="{{ asset('assets/admin/vendor/dataTables.min.js') }}" defer></script>
    <script src="{{ asset('assets/admin/vendor/sweetalert2.all.min.js') }}" defer></script>
    <script src="{{ asset('assets/admin/app.js') }}" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="mobile-topbar">
    <a href="{{ route('admin.dashboard') }}" aria-label="{{ config('brand.name') }} dashboard">
        <img src="{{ asset(config('brand.logo_light')) }}" alt="{{ config('brand.name') }}">
    </a>
    <button type="button" class="menu-toggle" data-sidebar-toggle aria-label="Toggle navigation menu" aria-expanded="false">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
    </button>
</header>

<div class="sidebar-overlay" data-sidebar-overlay></div>

<div class="shell">
    @include('admin.partials.sidebar')

    <main id="main-content" class="main">
        @include('admin.partials.alerts')
        @yield('content')
    </main>
</div>
</body>
</html>
