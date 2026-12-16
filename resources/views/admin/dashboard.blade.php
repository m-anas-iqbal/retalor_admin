@extends('admin.layouts.app')

@section('title', config('brand.name').' Executive Dashboard')

@section('content')
    @php
        $topShops = $topPerformingShops ?? collect();
        $breakdown = $subscriptionBreakdown ?? [];
        $plansDist = $planDistribution ?? collect();
        $expiringSubs = $expiringSoonSubscriptions ?? collect();
        $pendingQueue = $pendingPayments ?? collect();

        $breakdownTotal = max(1, (int) array_sum([
            (int) ($breakdown['active'] ?? 0),
            (int) ($breakdown['trial'] ?? 0),
            (int) ($breakdown['pending'] ?? 0),
            (int) ($breakdown['expired'] ?? 0),
            (int) ($breakdown['cancelled'] ?? 0),
        ]));

        $breakdownRows = [
            ['label' => 'Active', 'count' => (int) ($breakdown['active'] ?? 0), 'color' => '#047857'],
            ['label' => 'Trial', 'count' => (int) ($breakdown['trial'] ?? 0), 'color' => '#d97706'],
            ['label' => 'Pending', 'count' => (int) ($breakdown['pending'] ?? 0), 'color' => '#2563eb'],
            ['label' => 'Expired', 'count' => (int) ($breakdown['expired'] ?? 0), 'color' => '#dc2626'],
            ['label' => 'Cancelled', 'count' => (int) ($breakdown['cancelled'] ?? 0), 'color' => '#64748b'],
        ];
    @endphp

    <section class="dashboard-hero">
        <div>
            <p class="eyebrow">Executive SaaS Overview</p>
            <h1 class="dashboard-title">Welcome back, {{ auth('admin')->user()?->name }}</h1>
            <p class="dashboard-copy">Live platform performance across all shops, subscriptions, sales volume, and pending payment reviews.</p>
        </div>
        <div class="hero-actions">
            <a class="button primary" href="{{ route('admin.shops.index') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                <span>Shops (A–Z)</span>
            </a>
            <a class="button" href="{{ route('admin.subscription-payments.index') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                <span>Review Payments</span>
            </a>
            <a class="button" href="{{ route('admin.api-users.create') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Add Shopkeeper</span>
            </a>
        </div>
    </section>

    {{-- Section 1: Top Executive KPI Grid --}}
    <section class="stats-grid" aria-label="Executive KPIs">
        <article class="stat-card accent-green">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
            </div>
            <div>
                <span>Total Shops</span>
                <strong>{{ number_format((int) ($shopsCount ?? 0)) }}</strong>
                <p>{{ number_format((int) ($activeShopsCount ?? $shopsCount ?? 0)) }} active · {{ number_format((int) ($usersCount ?? 0)) }} shopkeepers</p>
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
                <span>Active &amp; Trial Plans</span>
                <strong>{{ number_format((int) ($activeSubscriptionsCount ?? 0) + (int) ($trialSubscriptionsCount ?? 0)) }}</strong>
                <p>{{ number_format((int) ($activeSubscriptionsCount ?? 0)) }} active · {{ number_format((int) ($trialSubscriptionsCount ?? 0)) }} trial</p>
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
                <span>Pending Payment Reviews</span>
                <strong>{{ number_format((int) ($pendingPaymentsCount ?? 0)) }}</strong>
                <p><a href="{{ route('admin.subscription-payments.index', ['status' => 'pending']) }}">Open review queue &rarr;</a></p>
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
                <span>Monthly Approved Revenue</span>
                <strong>PKR {{ number_format((float) ($monthlyApprovedRevenue ?? 0), 0) }}</strong>
                <p>Approved subscription payments</p>
            </div>
        </article>

        <article class="stat-card accent-slate">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                    <polyline points="17 6 23 6 23 12"></polyline>
                </svg>
            </div>
            <div>
                <span>30-Day Platform Sales</span>
                <strong>PKR {{ number_format((float) ($platformSales30d ?? 0), 0) }}</strong>
                <p>90-Day Sales: PKR {{ number_format((float) ($platformSales90d ?? 0), 0) }}</p>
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
                <span>Expiring Soon (14d)</span>
                <strong>{{ number_format((int) ($expiringSoonCount ?? 0)) }}</strong>
                <p>Subscriptions needing renewal</p>
            </div>
        </article>
    </section>

    {{-- Section 2: Top Performing Shops Leaderboard --}}
    <section class="panel" style="margin-bottom: 20px;">
        <div class="panel-header compact">
            <div>
                <p class="eyebrow">Performance Leaderboard</p>
                <h2 class="title title-sm">Top Performing Shops (90-Day Volume)</h2>
            </div>
            <a class="button" href="{{ route('admin.shops.index') }}">View All Shops</a>
        </div>

        <div class="table-panel">
            <table class="data-table" data-datatable="true">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Shop &amp; Type</th>
                        <th>Owner</th>
                        <th>Active Plan</th>
                        <th>30d Sales</th>
                        <th>90d Sales</th>
                        <th>90d Net Cash</th>
                        <th>Products</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($topShops as $shopRow)
                        @php
                            $rank = $loop->iteration;
                            $rankClass = $rank <= 3 ? 'rank-'.$rank : '';
                            $shopId = data_get($shopRow, 'id');
                            $net90 = (float) data_get($shopRow, 'net_90d', 0);
                        @endphp
                        <tr>
                            <td><span class="rank-badge {{ $rankClass }}">#{{ $rank }}</span></td>
                            <td>
                                <strong>{{ data_get($shopRow, 'name', '-') }}</strong>
                                @if (data_get($shopRow, 'shop_type_name'))
                                    <div class="muted">{{ data_get($shopRow, 'shop_type_name') }}</div>
                                @endif
                            </td>
                            <td>{{ data_get($shopRow, 'owner_name', '-') }}</td>
                            <td>
                                <span class="badge badge-muted">{{ data_get($shopRow, 'plan_name') ?: 'No Plan' }}</span>
                            </td>
                            <td>PKR {{ number_format((float) data_get($shopRow, 'sales_30d', 0), 0) }}</td>
                            <td><strong>PKR {{ number_format((float) data_get($shopRow, 'sales_90d', 0), 0) }}</strong></td>
                            <td>
                                <span class="badge {{ $net90 >= 0 ? 'badge-success' : 'badge-danger' }}">
                                    PKR {{ number_format($net90, 0) }}
                                </span>
                            </td>
                            <td>{{ number_format((int) data_get($shopRow, 'products_count', 0)) }}</td>
                            <td>
                                <div class="actions">
                                    @if ($shopId)
                                        <a class="button soft" href="{{ route('admin.shops.show', $shopId) }}">View A–Z</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="muted">No shop sales performance data recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Section 3: 2-Column SaaS Health Grid --}}
    <div class="grid two" style="align-items: start;">
        {{-- Left Column: Subscriptions Breakdown + Plan Distribution --}}
        <div class="grid" style="gap: 20px;">
            <section class="panel">
                <div class="panel-header compact">
                    <div>
                        <p class="eyebrow">SaaS Health</p>
                        <h2 class="title title-sm">Subscriptions Breakdown</h2>
                    </div>
                    <a class="button" href="{{ route('admin.subscriptions.index') }}">All Subscriptions</a>
                </div>

                <div class="breakdown-list">
                    @foreach ($breakdownRows as $item)
                        @php
                            $pct = (int) round(($item['count'] / $breakdownTotal) * 100);
                        @endphp
                        <div class="breakdown-row">
                            <div class="breakdown-head">
                                <span>{{ $item['label'] }}</span>
                                <span>{{ $item['count'] }} ({{ $pct }}%)</span>
                            </div>
                            <div class="quota-track">
                                <div class="quota-fill" style="width: {{ $pct }}%; background: {{ $item['color'] }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <h3 class="title title-sm" style="margin: 18px 0 10px; font-size: 16px;">Plan Distribution</h3>
                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Plan</th>
                                <th>Subscriptions</th>
                                <th class="text-right">Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($plansDist as $planItem)
                                @php
                                    $planPrice = (float) data_get($planItem, 'price', 0);
                                @endphp
                                <tr>
                                    <td><strong>{{ data_get($planItem, 'name', '-') }}</strong></td>
                                    <td>{{ (int) data_get($planItem, 'subscriptions_count', 0) }}</td>
                                    <td class="text-right">
                                        @if ($planPrice <= 0)
                                            <span class="badge badge-success">Free</span>
                                        @else
                                            PKR {{ number_format($planPrice, 0) }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="muted">No plans configured yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Right Column: Expiring Soon + Pending Payment Reviews --}}
        <div class="grid" style="gap: 20px;">
            <section class="panel">
                <div class="panel-header compact">
                    <div>
                        <p class="eyebrow">Action Required</p>
                        <h2 class="title title-sm">Expiring Soon (Next 14 Days)</h2>
                    </div>
                    <a class="button" href="{{ route('admin.subscriptions.index') }}">Manage</a>
                </div>

                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Shop &amp; Plan</th>
                                <th>Ends</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($expiringSubs as $sub)
                                <tr>
                                    <td>
                                        <strong>{{ $sub->shop?->name ?? '-' }}</strong>
                                        <div class="muted">{{ $sub->plan?->name ?? 'Plan' }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-warning">{{ $sub->ends_at?->format('M d, Y') ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            @if ($sub->shop?->owner)
                                                <a class="button soft" href="{{ route('admin.users.assign-plan', $sub->shop->owner) }}">Assign / Renew</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="muted">No subscriptions expiring in the next 14 days.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel">
                <div class="panel-header compact">
                    <div>
                        <p class="eyebrow">Review Queue</p>
                        <h2 class="title title-sm">Pending Payment Reviews</h2>
                    </div>
                    <a class="button" href="{{ route('admin.subscription-payments.index', ['status' => 'pending']) }}">View Queue</a>
                </div>

                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Shop &amp; Plan</th>
                                <th>Amount</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendingQueue as $payment)
                                <tr>
                                    <td>
                                        <strong>{{ $payment->shop?->name ?? '-' }}</strong>
                                        <div class="muted">{{ $payment->subscription?->plan?->name ?? $payment->plan?->name ?? 'Plan' }} · {{ strtoupper($payment->payment_method) }}</div>
                                    </td>
                                    <td><strong>PKR {{ number_format((float) $payment->amount, 0) }}</strong></td>
                                    <td>
                                        <div class="actions">
                                            <a class="button primary" href="{{ route('admin.subscription-payments.edit', $payment) }}">Review</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="muted">All payment reviews are up to date!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
