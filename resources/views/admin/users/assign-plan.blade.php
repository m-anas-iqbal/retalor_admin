@extends('admin.layouts.app')

@section('title', 'Assign Plan to '.$user->name.' — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Assign Plan to {{ $user->name }}</h1>
        <a class="button" href="{{ route('admin.api-users.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Back to Shopkeepers</span>
        </a>
    </div>

    <section class="panel">
        <div class="owner-card">
            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div>
                <strong>{{ $user->name }}</strong>
                <span class="muted">{{ $user->email }}</span>
            </div>
        </div>

        <form class="form" method="post" action="{{ route('admin.users.assign-plan.store', $user) }}">
            @csrf

            @if ($user->ownedShops->isNotEmpty())
                <label class="field">
                    <span>Shop</span>
                    <select name="shop_id" class="@error('shop_id') is-invalid @enderror" @error('shop_id') aria-invalid="true" @enderror required>
                        @foreach ($user->ownedShops as $shop)
                            @php
                                $currentSub = $shop->subscriptions->sortByDesc('id')->first();
                            @endphp
                            <option value="{{ $shop->id }}" @selected((string) old('shop_id') === (string) $shop->id)>
                                {{ $shop->name }}
                                @if ($currentSub)
                                    (Current: {{ $currentSub->plan?->name ?? 'Plan' }} — {{ ucfirst($currentSub->status) }})
                                @else
                                    (No active plan)
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('shop_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>
            @else
                <label class="field">
                    <span>New Shop Name</span>
                    <input
                        type="text"
                        name="new_shop_name"
                        value="{{ old('new_shop_name') }}"
                        placeholder="e.g. {{ $user->name }}'s Shop"
                        class="@error('new_shop_name') is-invalid @enderror"
                        @error('new_shop_name') aria-invalid="true" @enderror
                    >
                    <span class="muted">This shopkeeper has no shop yet — one will be created automatically.</span>
                    @error('new_shop_name')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>
            @endif

            <label class="field">
                <span>Plan</span>
                <select name="plan_id" class="@error('plan_id') is-invalid @enderror" @error('plan_id') aria-invalid="true" @enderror required>
                    <option value="">Select a plan</option>
                    @foreach ($plans as $plan)
                        @php
                            $priceText = (float) $plan->price <= 0 ? 'Free' : 'PKR '.number_format((float) $plan->price, 0);
                            $durationText = method_exists($plan, 'formattedDuration')
                                ? $plan->formattedDuration()
                                : ($plan->duration_label ?: $plan->duration_days.' Days');
                        @endphp
                        <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>
                            {{ $plan->name }} — {{ $priceText }} · {{ $durationText }} ({{ $plan->max_shops }} Shops · {{ $plan->max_users }} Users · {{ $plan->max_investors ?? 0 }} Investors)
                        </option>
                    @endforeach
                </select>
                @error('plan_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <label class="field">
                <span>Subscription Status</span>
                <select name="status" class="@error('status') is-invalid @enderror" @error('status') aria-invalid="true" @enderror required>
                    <option value="active" @selected(old('status', 'active') === 'active')>Active (Immediate)</option>
                    <option value="trial" @selected(old('status') === 'trial')>Trial</option>
                </select>
                @error('status')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <div class="grid two">
                <label class="field">
                    <span>Start Date</span>
                    <input
                        type="date"
                        name="starts_at"
                        value="{{ old('starts_at', now()->toDateString()) }}"
                        class="@error('starts_at') is-invalid @enderror"
                        @error('starts_at') aria-invalid="true" @enderror
                    >
                    @error('starts_at')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>End Date (Optional)</span>
                    <input
                        type="date"
                        name="ends_at"
                        value="{{ old('ends_at') }}"
                        class="@error('ends_at') is-invalid @enderror"
                        @error('ends_at') aria-invalid="true" @enderror
                    >
                    <span class="muted">Leave empty to auto-calculate from plan duration.</span>
                    @error('ends_at')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>
            </div>

            <label class="field">
                <span>Notes (Optional)</span>
                <textarea
                    name="notes"
                    rows="3"
                    placeholder="e.g. Cash received at office / Manual upgrade"
                    class="@error('notes') is-invalid @enderror"
                    @error('notes') aria-invalid="true" @enderror
                >{{ old('notes') }}</textarea>
                @error('notes')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <div class="actions mt-4" style="justify-content: flex-start;">
                <button class="button primary" type="submit" data-loading-text="Assigning...">
                    <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    <span>Assign Plan</span>
                </button>
            </div>
        </form>
    </section>
@endsection
