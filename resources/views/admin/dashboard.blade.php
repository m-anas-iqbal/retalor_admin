@extends('admin.layouts.app')

@section('title', config('brand.name').' Dashboard')

@section('content')
    <section class="dashboard-hero">
        <div>
            <p class="eyebrow">SaaS Operations</p>
            <h1 class="dashboard-title">Welcome back, {{ auth('admin')->user()?->name }}</h1>
            <p class="dashboard-copy">Monitor shops, active subscriptions, pending IBFT payment reviews, and shopkeeper accounts.</p>
        </div>
        <div class="hero-actions">
            <a class="button primary" href="{{ route('admin.subscription-payments.index') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                <span>Review Payments</span>
            </a>
            <a class="button" href="{{ route('admin.api-users.create') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Add Shopkeeper</span>
            </a>
            <a class="button" href="{{ route('admin.subscriptions.create') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Add Subscription</span>
            </a>
        </div>
    </section>

    <section class="stats-grid" aria-label="Dashboard stats">
        <article class="stat-card accent-green">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
            </div>
            <div>
                <span>Total Shops</span>
                <strong>{{ number_format($shopsCount ?? 0) }}</strong>
                <p>Registered retail shops</p>
            </div>
        </article>

        <article class="stat-card accent-green">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <div>
                <span>Active Subscriptions</span>
                <strong>{{ number_format($activeSubscriptionsCount ?? 0) }}</strong>
                <p>Currently active plans</p>
            </div>
        </article>

        <article class="stat-card accent-amber">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
            </div>
            <div>
                <span>Pending Payments</span>
                <strong>{{ number_format($pendingPaymentsCount ?? 0) }}</strong>
                <p>Awaiting IBFT review</p>
            </div>
        </article>

        <article class="stat-card accent-red">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <div>
                <span>Expiring Soon</span>
                <strong>{{ number_format($expiringSoonCount ?? 0) }}</strong>
                <p>Ending within 7 days</p>
            </div>
        </article>

        <article class="stat-card accent-blue">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
            </div>
            <div>
                <span>Monthly Revenue</span>
                <strong>PKR {{ number_format((float) ($monthlyApprovedRevenue ?? 0), 0) }}</strong>
                <p>Approved payments this month</p>
            </div>
        </article>

        <article class="stat-card accent-slate">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
            <div>
                <span>Shopkeepers</span>
                <strong>{{ number_format($usersCount ?? 0) }}</strong>
                <p>{{ number_format($tokensCount ?? 0) }} active sessions · {{ number_format($adminsCount ?? 0) }} admins</p>
            </div>
        </article>
    </section>

    <section class="dashboard-grid">
        <div class="panel table-panel">
            <div class="panel-header">
                <div>
                    <p class="eyebrow">Recent Activity</p>
                    <h2 class="title title-sm">Recent Shopkeepers</h2>
                </div>
                <a class="button" href="{{ route('admin.api-users.index') }}">View All</a>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentUsers as $user)
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    <strong>{{ $user->name }}</strong>
                                </div>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td><span class="badge badge-success">Shopkeeper</span></td>
                            <td>{{ $user->created_at?->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <strong>No shopkeepers yet</strong>
                                    <span>Create your first shopkeeper account to get started.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <aside class="quick-panel">
            <div class="panel-header compact">
                <div>
                    <p class="eyebrow">Shortcuts</p>
                    <h2 class="title title-sm">Quick Actions</h2>
                </div>
            </div>

            <a class="quick-link" href="{{ route('admin.subscription-payments.index') }}">
                <span>Review IBFT payments</span>
                <small>Approve or reject pending proofs</small>
            </a>
            <a class="quick-link" href="{{ route('admin.api-users.create') }}">
                <span>Add shopkeeper</span>
                <small>Create a new shop app account</small>
            </a>
            <a class="quick-link" href="{{ route('admin.plans.index') }}">
                <span>Manage plans</span>
                <small>Pricing, duration, and shop limits</small>
            </a>
            <a class="quick-link" href="{{ route('admin.admins.index') }}">
                <span>Manage admins</span>
                <small>Control dashboard access</small>
            </a>
            <a class="quick-link" href="{{ url('/api/documentation') }}" target="_blank" rel="noopener noreferrer">
                <span>Open API docs</span>
                <small>Swagger documentation</small>
            </a>
        </aside>
    </section>
@endsection
