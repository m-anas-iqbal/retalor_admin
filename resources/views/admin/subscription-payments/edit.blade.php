@extends('admin.layouts.app')

@section('title', 'Review Payment — '.config('brand.name'))

@section('content')
    @php
        $statusClass = match ($payment->status) {
            'approved' => 'badge-success',
            'pending' => 'badge-warning',
            'rejected' => 'badge-danger',
            default => 'badge-muted',
        };
    @endphp

    <div class="topbar">
        <h1 class="title">Review Subscription Payment</h1>
        <a class="button" href="{{ route('admin.subscription-payments.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Back</span>
        </a>
    </div>

    <section class="panel">
        <div class="grid two">
            <div class="field">
                <span>Shop</span>
                <strong>{{ $payment->shop->name }}</strong>
            </div>
            <div class="field">
                <span>Plan</span>
                <strong>{{ $payment->plan->name }}</strong>
            </div>
            <div class="field">
                <span>Method</span>
                <strong>{{ strtoupper($payment->payment_method) }}</strong>
            </div>
            <div class="field">
                <span>Status</span>
                <div><span class="badge {{ $statusClass }}">{{ ucfirst($payment->status) }}</span></div>
            </div>
            <div class="field">
                <span>Amount</span>
                <strong>PKR {{ number_format((float) $payment->amount, 2) }}</strong>
            </div>
            <div class="field">
                <span>Reference</span>
                <strong>{{ $payment->reference_no ?: '-' }}</strong>
            </div>
        </div>

        <label class="field mt-4">
            <span>Shopkeeper Note</span>
            <textarea rows="3" readonly>{{ $payment->notes ?: 'No note provided.' }}</textarea>
        </label>

        @if ($payment->screenshot_path)
            @php
                $proofUrl = route('admin.subscription-payments.download', $payment);
            @endphp
            <div class="field mt-4">
                <span>IBFT Payment Screenshot</span>
                <div class="proof-preview">
                    <img
                        class="proof-thumb"
                        src="{{ $proofUrl }}"
                        alt="IBFT payment proof for {{ $payment->shop->name }}"
                        data-lightbox-src="{{ $proofUrl }}"
                    >
                    <div class="grid">
                        <span class="muted">Click the thumbnail to inspect full size, or download a copy.</span>
                        <div class="actions" style="justify-content: flex-start;">
                            <button type="button" class="button" data-lightbox-src="{{ $proofUrl }}">Preview Full Size</button>
                            <a class="button" href="{{ $proofUrl }}">Download Screenshot</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lightbox" data-lightbox hidden role="dialog" aria-modal="true" aria-label="IBFT payment proof preview">
                <button type="button" class="lightbox-close" data-lightbox-close>Close (Esc)</button>
                <img src="" alt="Full-size IBFT payment proof">
            </div>
        @endif

        @if ($payment->status === 'pending')
            <div class="grid two mt-4">
                <form class="form" method="post" action="{{ route('admin.subscription-payments.approve', $payment) }}">
                    @csrf
                    <label class="field">
                        <span>Admin Note (Optional)</span>
                        <textarea name="admin_note" rows="4" class="@error('admin_note') is-invalid @enderror">{{ old('admin_note', $payment->admin_note) }}</textarea>
                        @error('admin_note')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>
                    <button class="button primary" type="submit" data-loading-text="Approving..." data-confirm="Approve this payment and activate the subscription?" data-confirm-title="Approve Payment" data-confirm-btn="Yes, Approve">Approve and Activate</button>
                </form>

                <form class="form" method="post" action="{{ route('admin.subscription-payments.reject', $payment) }}">
                    @csrf
                    <label class="field">
                        <span>Rejection Reason</span>
                        <textarea name="admin_note" rows="4" class="@error('admin_note') is-invalid @enderror" required>{{ old('admin_note', $payment->admin_note) }}</textarea>
                        @error('admin_note')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>
                    <button class="button danger" type="submit" data-loading-text="Rejecting..." data-confirm="Reject this payment?" data-confirm-title="Reject Payment" data-confirm-btn="Yes, Reject" data-confirm-danger="true">Reject Payment</button>
                </form>
            </div>
        @else
            <div class="status-banner mt-4">
                <span class="badge {{ $statusClass }}">{{ ucfirst($payment->status) }}</span>
                <div>
                    <strong>This payment has already been {{ $payment->status }}.</strong>
                    @if ($payment->admin_note)
                        <div class="muted">Admin note: {{ $payment->admin_note }}</div>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
