@extends('admin.layouts.app')

@section('title', 'Payment Reviews — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Payment Reviews</h1>
    </div>

    <section class="panel">
        <div class="table-panel">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Shop</th>
                        <th>Plan</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Amount</th>
                        <th>Proof</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        @php
                            $statusClass = match ($payment->status) {
                                'approved' => 'badge-success',
                                'pending' => 'badge-warning',
                                'rejected' => 'badge-danger',
                                default => 'badge-muted',
                            };
                        @endphp
                        <tr>
                            <td>{{ $payment->shop->name }}</td>
                            <td>{{ $payment->plan->name }}</td>
                            <td>{{ strtoupper($payment->payment_method) }}</td>
                            <td><span class="badge {{ $statusClass }}">{{ ucfirst($payment->status) }}</span></td>
                            <td>PKR {{ number_format((float) $payment->amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $payment->screenshot_path ? 'badge-success' : 'badge-muted' }}">
                                    {{ $payment->screenshot_path ? 'Uploaded' : 'N/A' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.subscription-payments.edit', $payment) }}">
                                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <span>{{ $payment->status === 'pending' ? 'Review' : 'View' }}</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">No subscription payments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $payments->links() }}</div>
    </section>
@endsection
