@extends('admin.layouts.app')

@section('title', $shop->name.' (Shop A–Z) — '.config('brand.name'))

@section('content')
    @php
        $isSuspended = $shop->status === 'suspended';
        $shopStatusBadge = match ($shop->status) {
            'active' => 'badge-success',
            'suspended' => 'badge-danger',
            default => 'badge-muted',
        };
        $subBadge = match ($activeSubscription?->status) {
            'active' => 'badge-success',
            'trial', 'pending' => 'badge-warning',
            'expired', 'cancelled' => 'badge-danger',
            default => 'badge-muted',
        };
        $tabs = [
            'overview' => 'Overview',
            'catalog' => 'Catalog & Stock',
            'finance' => 'Finance',
            'khata' => 'Khata',
            'team' => 'Team & Investors',
            'audits' => 'Stock Audits',
            'billing' => 'Billing & Plans',
        ];
    @endphp

    <div class="topbar">
        <div>
            <p class="eyebrow">Shop A–Z Inspector</p>
            <h1 class="title">{{ $shop->name }}</h1>
        </div>
        <a class="button" href="{{ route('admin.shops.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Back to Shops</span>
        </a>
    </div>

    {{-- Compact Header Card --}}
    <section class="shop-header-card">
        <div>
            <div class="badge-row" style="margin-top: 0;">
                <span class="badge {{ $shopStatusBadge }}">{{ ucfirst($shop->status ?? 'active') }}</span>
                @if ($shop->shopType)
                    <span class="badge badge-muted">{{ $shop->shopType->name }}</span>
                @endif
                @if ($activeSubscription)
                    <span class="badge {{ $subBadge }}">
                        {{ $activeSubscription->plan?->name ?? 'Plan' }} · {{ ucfirst($activeSubscription->status) }}
                        @if ($activeSubscription->ends_at)
                            (until {{ $activeSubscription->ends_at->format('M d, Y') }})
                        @endif
                    </span>
                @else
                    <span class="badge badge-muted">No Active Plan</span>
                @endif
            </div>

            <div class="shop-meta-row">
                @if ($shop->owner)
                    <span><strong>Owner:</strong> {{ $shop->owner->name }} ({{ $shop->owner->email }})</span>
                @endif
                @if ($shop->phone)
                    <span><strong>Phone:</strong> {{ $shop->phone }}</span>
                @endif
                @if ($shop->city)
                    <span><strong>City:</strong> {{ $shop->city }}</span>
                @endif
                @if ($shop->address)
                    <span><strong>Address:</strong> {{ $shop->address }}</span>
                @endif
            </div>
        </div>

        <div class="actions">
            @if ($shop->owner)
                <a class="button soft" href="{{ route('admin.users.assign-plan', $shop->owner) }}">
                    <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                    <span>Assign Plan</span>
                </a>
            @endif

            <a class="button" href="{{ route('admin.global-catalog.push') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                <span>Push Catalog</span>
            </a>

            <form method="post" action="{{ route('admin.shops.toggle-status', $shop) }}">
                @csrf
                @method('patch')
                <button
                    class="button {{ $isSuspended ? 'primary' : 'danger' }}"
                    type="submit"
                    data-loading-text="Updating..."
                    data-confirm="{{ $isSuspended ? 'Reactivate '.$shop->name.'?' : 'Suspend '.$shop->name.'? Staff will lose access until reactivated.' }}"
                    data-confirm-title="{{ $isSuspended ? 'Activate Shop' : 'Suspend Shop' }}"
                    data-confirm-btn="{{ $isSuspended ? 'Yes, Activate' : 'Yes, Suspend' }}"
                    data-confirm-danger="{{ $isSuspended ? 'false' : 'true' }}"
                >
                    <span>{{ $isSuspended ? 'Activate Shop' : 'Suspend Shop' }}</span>
                </button>
            </form>
        </div>
    </section>

    {{-- 7-Tab Bar --}}
    <nav class="tab-bar" aria-label="Shop detail tabs">
        @foreach ($tabs as $key => $label)
            <a
                class="tab-link {{ $tab === $key ? 'active' : '' }}"
                @if ($tab === $key) aria-current="page" @endif
                href="{{ route('admin.shops.show', ['shop' => $shop, 'tab' => $key]) }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </nav>

    {{-- TAB 1: OVERVIEW --}}
    @if ($tab === 'overview')
        @php
            $shopsMax = $shopQuota['max_shops'] ?? null;
            $shopsUsed = (int) ($shopQuota['used_shops'] ?? 0);
            $shopsPct = $shopsMax ? min(100, (int) round(($shopsUsed / max(1, $shopsMax)) * 100)) : 0;

            $usersMax = $userQuota['max_users'] ?? null;
            $usersUsed = (int) ($userQuota['used_users'] ?? 0);
            $usersPct = $usersMax ? min(100, (int) round(($usersUsed / max(1, $usersMax)) * 100)) : 0;

            $invMax = $investorQuota['max_investors'] ?? null;
            $invUsed = (int) ($investorQuota['used_investors'] ?? 0);
            $invPct = $invMax ? min(100, (int) round(($invUsed / max(1, $invMax)) * 100)) : 0;
            $allowInvestorView = (bool) ($investorQuota['allow_investor_view'] ?? false);
        @endphp

        <section class="kpi-grid-compact">
            <div class="kpi-card">
                <span>Total Sales</span>
                <strong>PKR {{ number_format((float) ($kpis['total_sales'] ?? 0), 0) }}</strong>
                <small>Today: PKR {{ number_format((float) ($kpis['today_sales'] ?? 0), 0) }} · Month: PKR {{ number_format((float) ($kpis['month_sales'] ?? 0), 0) }}</small>
            </div>
            <div class="kpi-card">
                <span>Total Purchases</span>
                <strong>PKR {{ number_format((float) ($kpis['total_purchases'] ?? 0), 0) }}</strong>
                <small>Recorded inventory purchases</small>
            </div>
            <div class="kpi-card">
                <span>Total Expenses</span>
                <strong>PKR {{ number_format((float) ($kpis['total_expenses'] ?? 0), 0) }}</strong>
                <small>Operating &amp; payout expenses</small>
            </div>
            <div class="kpi-card">
                <span>Net Cash Flow</span>
                <strong>PKR {{ number_format((float) ($kpis['net_cash'] ?? 0), 0) }}</strong>
                <small>Sales minus purchases &amp; expenses</small>
            </div>
            <div class="kpi-card">
                <span>Stock Value (Purchase / Sale)</span>
                <strong>PKR {{ number_format((float) ($kpis['stock_purchase_value'] ?? 0), 0) }}</strong>
                <small>Sale Value: PKR {{ number_format((float) ($kpis['stock_sale_value'] ?? 0), 0) }} · {{ (int) ($kpis['total_products'] ?? 0) }} products ({{ (int) ($kpis['low_stock_count'] ?? 0) }} low)</small>
            </div>
            <div class="kpi-card">
                <span>Khata (Udhaar / Baqaya)</span>
                <strong>PKR {{ number_format((float) ($kpis['customer_receivable'] ?? 0), 0) }}</strong>
                <small>Receivable · Supplier Payable: PKR {{ number_format((float) ($kpis['supplier_payable'] ?? 0), 0) }}</small>
            </div>
        </section>

        <section class="panel">
            <div class="panel-header compact">
                <div>
                    <p class="eyebrow">Package Limits</p>
                    <h2 class="title title-sm">Plan Quota Usage</h2>
                </div>
                <span class="muted">
                    {{ (int) ($kpis['employees_count'] ?? 0) }} Staff · {{ (int) ($kpis['investors_count'] ?? 0) }} Investors · {{ (int) ($kpis['audits_count'] ?? 0) }} Stock Audits
                </span>
            </div>

            <div class="quota-grid">
                <div class="quota-bar">
                    <div class="quota-head">
                        <span>Owner Shops</span>
                        <span>{{ $shopsUsed }} / {{ $shopsMax ?? '∞' }}</span>
                    </div>
                    <div class="quota-track">
                        <div class="quota-fill {{ $shopsMax && $shopsUsed >= $shopsMax ? 'is-full' : '' }}" style="width: {{ $shopsMax ? $shopsPct : 25 }}%;"></div>
                    </div>
                </div>

                <div class="quota-bar">
                    <div class="quota-head">
                        <span>Shop Users / Staff</span>
                        <span>{{ $usersUsed }} / {{ $usersMax ?? '∞' }}</span>
                    </div>
                    <div class="quota-track">
                        <div class="quota-fill {{ $usersMax && $usersUsed >= $usersMax ? 'is-full' : '' }}" style="width: {{ $usersMax ? $usersPct : 25 }}%;"></div>
                    </div>
                </div>

                <div class="quota-bar">
                    <div class="quota-head">
                        <span>Shop Investors</span>
                        <span>{{ $invUsed }} / {{ $invMax !== null ? $invMax : '∞' }}</span>
                    </div>
                    <div class="quota-track">
                        <div class="quota-fill {{ $invMax !== null && $invUsed >= $invMax ? 'is-full' : '' }}" style="width: {{ $invMax ? $invPct : ($invMax === 0 ? 100 : 25) }}%;"></div>
                    </div>
                </div>

                <div class="quota-bar">
                    <div class="quota-head">
                        <span>Investor Portal Access</span>
                        <span class="badge {{ $allowInvestorView ? 'badge-success' : 'badge-muted' }}">
                            {{ $allowInvestorView ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>
                    <div class="muted">Read-only earnings &amp; reports portal for linked investors.</div>
                </div>
            </div>
        </section>

    {{-- TAB 2: CATALOG & STOCK --}}
    @elseif ($tab === 'catalog')
        <section class="panel" style="margin-bottom: 18px;">
            <div class="panel-header compact">
                <h2 class="title title-sm">Categories ({{ $categories->count() }})</h2>
            </div>
            @if ($categories->isEmpty())
                <p class="muted">No categories created in this shop yet.</p>
            @else
                <div class="pill-list">
                    @foreach ($categories as $category)
                        <span class="badge badge-muted">{{ $category->name }} ({{ (int) ($category->products_count ?? 0) }})</span>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="panel" style="margin-bottom: 18px;">
            <div class="panel-header compact">
                <h2 class="title title-sm">Products</h2>
            </div>
            <div class="table-panel">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Purchase</th>
                            <th>Sale</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr>
                                <td>
                                    <strong>{{ $product->name }}</strong>
                                    @if ($product->sku)
                                        <div class="muted">{{ $product->sku }}</div>
                                    @endif
                                </td>
                                <td>{{ $product->category?->name ?? '-' }}</td>
                                <td>PKR {{ number_format((float) $product->purchase_price, 2) }}</td>
                                <td>PKR {{ number_format((float) $product->sale_price, 2) }}</td>
                                <td>
                                    @if ((int) $product->stock_quantity <= 5)
                                        <span class="badge badge-danger">{{ $product->stock_quantity }} (Low)</span>
                                    @else
                                        <span class="badge badge-success">{{ $product->stock_quantity }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">No products found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($products, 'links'))
                <div class="pagination-wrap">{{ $products->links() }}</div>
            @endif
        </section>

        <section class="panel">
            <div class="panel-header compact">
                <h2 class="title title-sm">Recent Stock Logs (Latest 20)</h2>
            </div>
            <div class="table-panel">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Action</th>
                            <th>Change</th>
                            <th>By</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($stockLogs as $log)
                            <tr>
                                <td>{{ $log->created_at?->format('M d, Y H:i') ?? '-' }}</td>
                                <td>{{ $log->product?->name ?? '-' }}</td>
                                <td><span class="badge badge-muted">{{ ucfirst($log->action ?? $log->type ?? 'update') }}</span></td>
                                <td>{{ $log->quantity_change ?? $log->quantity ?? 0 }}</td>
                                <td>{{ $log->user?->name ?? '-' }}</td>
                                <td class="muted">{{ $log->notes ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">No stock movement logs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    {{-- TAB 3: FINANCE --}}
    @elseif ($tab === 'finance')
        <section class="kpi-grid-compact">
            <div class="kpi-card">
                <span>Filtered Sales</span>
                <strong>PKR {{ number_format((float) ($financeTotals['sales'] ?? 0), 2) }}</strong>
            </div>
            <div class="kpi-card">
                <span>Filtered Purchases</span>
                <strong>PKR {{ number_format((float) ($financeTotals['purchases'] ?? 0), 2) }}</strong>
            </div>
            <div class="kpi-card">
                <span>Filtered Expenses</span>
                <strong>PKR {{ number_format((float) ($financeTotals['expenses'] ?? 0), 2) }}</strong>
            </div>
        </section>

        <section class="panel">
            <div class="subtab-bar">
                <a class="button {{ $subTab === 'sales' ? 'primary' : '' }}" href="{{ route('admin.shops.show', ['shop' => $shop, 'tab' => 'finance', 'sub' => 'sales', 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}">Sales</a>
                <a class="button {{ $subTab === 'purchases' ? 'primary' : '' }}" href="{{ route('admin.shops.show', ['shop' => $shop, 'tab' => 'finance', 'sub' => 'purchases', 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}">Purchases</a>
                <a class="button {{ $subTab === 'expenses' ? 'primary' : '' }}" href="{{ route('admin.shops.show', ['shop' => $shop, 'tab' => 'finance', 'sub' => 'expenses', 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}">Expenses</a>
            </div>

            <form class="filter-bar" method="get" action="{{ route('admin.shops.show', $shop) }}">
                <input type="hidden" name="tab" value="finance">
                <input type="hidden" name="sub" value="{{ $subTab }}">
                <label class="field">
                    <span>From Date</span>
                    <input type="date" name="date_from" value="{{ $dateFrom }}">
                </label>
                <label class="field">
                    <span>To Date</span>
                    <input type="date" name="date_to" value="{{ $dateTo }}">
                </label>
                <button class="button primary" type="submit">Apply Dates</button>
                @if ($dateFrom || $dateTo)
                    <a class="button" href="{{ route('admin.shops.show', ['shop' => $shop, 'tab' => 'finance', 'sub' => $subTab]) }}">Clear</a>
                @endif
            </form>

            @if ($subTab === 'sales')
                <div class="table-panel">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Shift</th>
                                <th>Amount</th>
                                <th>Recorded By</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sales as $sale)
                                <tr>
                                    <td>{{ $sale->sale_date?->format('M d, Y') ?? $sale->sale_date }}</td>
                                    <td>{{ $sale->start_time ?? '-' }} – {{ $sale->end_time ?? '-' }}</td>
                                    <td><strong>PKR {{ number_format((float) $sale->sales, 2) }}</strong></td>
                                    <td>{{ $sale->user?->name ?? '-' }}</td>
                                    <td class="muted">{{ $sale->notes ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="muted">No sales found for this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($sales && method_exists($sales, 'links'))
                    <div class="pagination-wrap">{{ $sales->links() }}</div>
                @endif

            @elseif ($subTab === 'purchases')
                <div class="table-panel">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Supplier</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Slip</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($purchases as $purchase)
                                <tr>
                                    <td>{{ $purchase->start_date?->format('M d, Y') ?? $purchase->start_date }}</td>
                                    <td>{{ $purchase->supplier?->name ?? $purchase->supplier_name ?? '-' }}</td>
                                    <td><strong>PKR {{ number_format((float) $purchase->amount, 2) }}</strong></td>
                                    <td><span class="badge badge-muted">{{ ucfirst($purchase->payment_status ?? $purchase->payment_method ?? 'paid') }}</span></td>
                                    <td>
                                        @if ($purchase->slip_path)
                                            @php
                                                $slipUrl = route('admin.shops.purchases.slip', [$shop, $purchase]);
                                            @endphp
                                            <button type="button" class="button soft" data-lightbox-src="{{ $slipUrl }}">Preview Slip</button>
                                        @else
                                            <span class="muted">No slip</span>
                                        @endif
                                    </td>
                                    <td class="muted">{{ $purchase->notes ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="muted">No purchases found for this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($purchases && method_exists($purchases, 'links'))
                    <div class="pagination-wrap">{{ $purchases->links() }}</div>
                @endif

            @elseif ($subTab === 'expenses')
                <div class="table-panel">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Expense Type</th>
                                <th>Amount</th>
                                <th>Recorded By</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($expenses as $expense)
                                <tr>
                                    <td>{{ $expense->expense_date?->format('M d, Y') ?? $expense->expense_date }}</td>
                                    <td><span class="badge badge-muted">{{ $expense->type?->name ?? 'General' }}</span></td>
                                    <td><strong>PKR {{ number_format((float) $expense->amount, 2) }}</strong></td>
                                    <td>{{ $expense->user?->name ?? '-' }}</td>
                                    <td class="muted">{{ $expense->notes ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="muted">No expenses found for this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($expenses && method_exists($expenses, 'links'))
                    <div class="pagination-wrap">{{ $expenses->links() }}</div>
                @endif
            @endif
        </section>

    {{-- TAB 4: KHATA --}}
    @elseif ($tab === 'khata')
        <section class="kpi-grid-compact">
            <div class="kpi-card">
                <span>Total Customer Receivable (Udhaar)</span>
                <strong>PKR {{ number_format((float) ($customerReceivable ?? 0), 2) }}</strong>
            </div>
            <div class="kpi-card">
                <span>Total Supplier Payable (Baqaya)</span>
                <strong>PKR {{ number_format((float) ($supplierPayable ?? 0), 2) }}</strong>
            </div>
        </section>

        <div class="grid two" style="align-items: start; margin-bottom: 18px;">
            <section class="panel">
                <div class="panel-header compact">
                    <h2 class="title title-sm">Customers</h2>
                </div>
                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Phone</th>
                                <th class="text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($customers as $customer)
                                <tr>
                                    <td><strong>{{ $customer->name }}</strong></td>
                                    <td class="muted">{{ $customer->phone ?: '-' }}</td>
                                    <td class="text-right">
                                        <span class="badge {{ (float) $customer->current_balance > 0 ? 'badge-warning' : 'badge-success' }}">
                                            PKR {{ number_format((float) $customer->current_balance, 2) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="muted">No customers yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (method_exists($customers, 'links'))
                    <div class="pagination-wrap">{{ $customers->links() }}</div>
                @endif
            </section>

            <section class="panel">
                <div class="panel-header compact">
                    <h2 class="title title-sm">Suppliers</h2>
                </div>
                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Supplier</th>
                                <th>Phone</th>
                                <th class="text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($suppliers as $supplier)
                                <tr>
                                    <td><strong>{{ $supplier->name }}</strong></td>
                                    <td class="muted">{{ $supplier->phone ?: '-' }}</td>
                                    <td class="text-right">
                                        <span class="badge {{ (float) $supplier->current_balance > 0 ? 'badge-danger' : 'badge-success' }}">
                                            PKR {{ number_format((float) $supplier->current_balance, 2) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="muted">No suppliers yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (method_exists($suppliers, 'links'))
                    <div class="pagination-wrap">{{ $suppliers->links() }}</div>
                @endif
            </section>
        </div>

        <div class="grid two" style="align-items: start;">
            <section class="panel">
                <div class="panel-header compact">
                    <h2 class="title title-sm">Recent Customer Transactions</h2>
                </div>
                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentCustomerTx as $tx)
                                <tr>
                                    <td>{{ $tx->transaction_date?->format('M d, Y') ?? $tx->transaction_date }}</td>
                                    <td>{{ $tx->customer?->name ?? '-' }}</td>
                                    <td><span class="badge {{ $tx->type === 'payment' ? 'badge-success' : 'badge-warning' }}">{{ ucfirst($tx->type) }}</span></td>
                                    <td class="text-right">PKR {{ number_format((float) $tx->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="muted">No customer transactions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel">
                <div class="panel-header compact">
                    <h2 class="title title-sm">Recent Supplier Transactions</h2>
                </div>
                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Supplier</th>
                                <th>Type</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSupplierTx as $tx)
                                <tr>
                                    <td>{{ $tx->transaction_date?->format('M d, Y') ?? $tx->transaction_date }}</td>
                                    <td>{{ $tx->supplier?->name ?? '-' }}</td>
                                    <td><span class="badge {{ $tx->type === 'payment' ? 'badge-success' : 'badge-danger' }}">{{ ucfirst($tx->type) }}</span></td>
                                    <td class="text-right">PKR {{ number_format((float) $tx->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="muted">No supplier transactions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

    {{-- TAB 5: TEAM & INVESTORS --}}
    @elseif ($tab === 'team')
        <div class="grid two" style="align-items: start; margin-bottom: 18px;">
            <section class="panel">
                <div class="panel-header compact">
                    <h2 class="title title-sm">Employees &amp; Members ({{ $employees->count() }})</h2>
                </div>
                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Role</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($employees as $member)
                                <tr>
                                    <td>
                                        <strong>{{ $member->name }}</strong>
                                        <div class="muted">{{ $member->email }}</div>
                                    </td>
                                    <td><span class="badge badge-muted">{{ ucfirst($member->pivot?->role ?? 'staff') }}</span></td>
                                    <td><span class="badge {{ ($member->pivot?->status ?? 'active') === 'active' ? 'badge-success' : 'badge-danger' }}">{{ ucfirst($member->pivot?->status ?? 'active') }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="muted">No members found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel">
                <div class="panel-header compact">
                    <h2 class="title title-sm">Investors ({{ $investors->count() }})</h2>
                </div>
                <div class="table-panel">
                    <table class="data-table" style="min-width: 0;">
                        <thead>
                            <tr>
                                <th>Investor</th>
                                <th>Payout</th>
                                <th>Portal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($investors as $investor)
                                <tr>
                                    <td>
                                        <strong>{{ $investor->name }}</strong>
                                        <div class="muted">{{ $investor->user?->email ?? $investor->email ?? '-' }}</div>
                                    </td>
                                    <td>
                                        @if ($investor->payout_type === 'percentage')
                                            {{ rtrim(rtrim(number_format((float) $investor->payout_value, 2), '0'), '.') }}%
                                        @else
                                            PKR {{ number_format((float) $investor->payout_value, 2) }}
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $investor->user_id ? 'badge-success' : 'badge-muted' }}">
                                            {{ $investor->user_id ? 'Linked' : 'No Login' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge {{ ($investor->status ?? 'active') === 'active' ? 'badge-success' : 'badge-muted' }}">
                                            {{ ucfirst($investor->status ?? 'active') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="muted">No investors added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="panel">
            <div class="panel-header compact">
                <h2 class="title title-sm">Recent Investor Daily Earnings (Latest 20)</h2>
            </div>
            <div class="table-panel">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Investor</th>
                            <th>Net Profit</th>
                            <th>Payout</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($investorReports as $report)
                            <tr>
                                <td>{{ $report->report_date?->format('M d, Y') ?? $report->report_date }}</td>
                                <td><strong>{{ $report->investor?->name ?? '-' }}</strong></td>
                                <td>PKR {{ number_format((float) ($report->net_profit ?? 0), 2) }}</td>
                                <td><strong>PKR {{ number_format((float) ($report->payout_amount ?? 0), 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted">No investor earning reports generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    {{-- TAB 6: STOCK AUDITS --}}
    @elseif ($tab === 'audits')
        <section class="panel">
            <div class="panel-header compact">
                <h2 class="title title-sm">Stock Audits</h2>
            </div>
            <div class="table-panel">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Audit Date</th>
                            <th>Frequency</th>
                            <th>Status</th>
                            <th>Matched / Variance</th>
                            <th>Variance (PKR)</th>
                            <th>Created / Finalized By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($audits as $audit)
                            @php
                                $auditBadge = match ($audit->status) {
                                    'finalized' => 'badge-success',
                                    'in_progress', 'draft' => 'badge-warning',
                                    default => 'badge-muted',
                                };
                            @endphp
                            <tr>
                                <td><strong>{{ $audit->audit_date?->format('M d, Y') ?? $audit->audit_date }}</strong></td>
                                <td>{{ ucfirst($audit->frequency ?? 'daily') }}</td>
                                <td><span class="badge {{ $auditBadge }}">{{ ucfirst(str_replace('_', ' ', $audit->status ?? 'draft')) }}</span></td>
                                <td>{{ (int) ($audit->matched_items ?? 0) }} matched / {{ (int) ($audit->variance_items ?? 0) }} variance</td>
                                <td>PKR {{ number_format((float) ($audit->total_variance_value ?? 0), 2) }}</td>
                                <td class="muted">
                                    {{ $audit->createdBy?->name ?? '-' }}
                                    @if ($audit->finalizedBy)
                                        → {{ $audit->finalizedBy->name }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">No stock audits recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($audits, 'links'))
                <div class="pagination-wrap">{{ $audits->links() }}</div>
            @endif
        </section>

    {{-- TAB 7: BILLING & PLANS --}}
    @elseif ($tab === 'billing')
        <section class="panel" style="margin-bottom: 18px;">
            <div class="panel-header compact">
                <h2 class="title title-sm">Subscription History ({{ $subscriptions->count() }})</h2>
            </div>
            <div class="table-panel">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Price</th>
                            <th>Period</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subscriptions as $subscription)
                            @php
                                $sBadge = match ($subscription->status) {
                                    'active' => 'badge-success',
                                    'trial', 'pending' => 'badge-warning',
                                    'expired', 'cancelled' => 'badge-danger',
                                    default => 'badge-muted',
                                };
                            @endphp
                            <tr>
                                <td><strong>{{ $subscription->plan?->name ?? '-' }}</strong></td>
                                <td><span class="badge {{ $sBadge }}">{{ ucfirst($subscription->status) }}</span></td>
                                <td>PKR {{ number_format((float) $subscription->price, 2) }}</td>
                                <td>{{ $subscription->starts_at?->format('Y-m-d') ?? '-' }} to {{ $subscription->ends_at?->format('Y-m-d') ?? '-' }}</td>
                                <td class="muted">{{ $subscription->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">No subscriptions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <div class="panel-header compact">
                <h2 class="title title-sm">Payment History ({{ $payments->count() }})</h2>
            </div>
            <div class="table-panel">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Plan</th>
                            <th>Method</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Proof</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            @php
                                $pBadge = match ($payment->status) {
                                    'approved' => 'badge-success',
                                    'pending' => 'badge-warning',
                                    'rejected' => 'badge-danger',
                                    default => 'badge-muted',
                                };
                            @endphp
                            <tr>
                                <td>{{ $payment->subscription?->plan?->name ?? '-' }}</td>
                                <td>{{ strtoupper($payment->payment_method) }}</td>
                                <td>PKR {{ number_format((float) $payment->amount, 2) }}</td>
                                <td><span class="badge {{ $pBadge }}">{{ ucfirst($payment->status) }}</span></td>
                                <td>
                                    @if ($payment->screenshot_path)
                                        @php
                                            $proofUrl = route('admin.subscription-payments.download', $payment);
                                        @endphp
                                        <button type="button" class="button soft" data-lightbox-src="{{ $proofUrl }}">Preview Proof</button>
                                    @else
                                        <span class="muted">N/A</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="actions">
                                        <a class="button" href="{{ route('admin.subscription-payments.edit', $payment) }}">
                                            {{ $payment->status === 'pending' ? 'Review' : 'View' }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">No payment records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Shared Lightbox Modal for Purchase Slips & IBFT Proofs --}}
    <div class="lightbox" data-lightbox hidden role="dialog" aria-modal="true" aria-label="Document preview">
        <button type="button" class="lightbox-close" data-lightbox-close>Close (Esc)</button>
        <img src="" alt="Preview image">
    </div>
@endsection
