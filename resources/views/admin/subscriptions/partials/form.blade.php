@php($subscription = $subscription ?? null)

<div class="grid two">
    <label class="field">
        <span>Shop</span>
        <select name="shop_id" class="@error('shop_id') is-invalid @enderror" @error('shop_id') aria-invalid="true" @enderror required>
            <option value="">Select shop</option>
            @foreach ($shops as $shop)
                <option value="{{ $shop->id }}" @selected((string) old('shop_id', $subscription?->shop_id) === (string) $shop->id)>
                    {{ $shop->name }}
                </option>
            @endforeach
        </select>
        @error('shop_id')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>

    <label class="field">
        <span>Plan</span>
        <select name="plan_id" class="@error('plan_id') is-invalid @enderror" @error('plan_id') aria-invalid="true" @enderror required>
            <option value="">Select plan</option>
            @foreach ($plans as $plan)
                <option value="{{ $plan->id }}" @selected((string) old('plan_id', $subscription?->plan_id) === (string) $plan->id)>
                    {{ $plan->name }} - PKR {{ number_format((float) $plan->price, 2) }}
                </option>
            @endforeach
        </select>
        @error('plan_id')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>
</div>

<div class="grid two">
    <label class="field">
        <span>Status</span>
        <select name="status" class="@error('status') is-invalid @enderror" @error('status') aria-invalid="true" @enderror required>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $subscription?->status ?? 'pending') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>

    <label class="field">
        <span>Price (PKR)</span>
        <input name="price" type="number" min="0" step="0.01" value="{{ old('price', $subscription?->price) }}" placeholder="leave empty to use plan price" class="@error('price') is-invalid @enderror" @error('price') aria-invalid="true" @enderror>
        @error('price')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>
</div>

<div class="grid two">
    <label class="field">
        <span>Starts At</span>
        <input name="starts_at" type="date" value="{{ old('starts_at', $subscription?->starts_at?->format('Y-m-d')) }}" class="@error('starts_at') is-invalid @enderror" @error('starts_at') aria-invalid="true" @enderror>
        @error('starts_at')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>

    <label class="field">
        <span>Ends At</span>
        <input name="ends_at" type="date" value="{{ old('ends_at', $subscription?->ends_at?->format('Y-m-d')) }}" class="@error('ends_at') is-invalid @enderror" @error('ends_at') aria-invalid="true" @enderror>
        @error('ends_at')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>
</div>

<div class="grid two">
    <label class="field">
        <span>Trial Ends At</span>
        <input name="trial_ends_at" type="date" value="{{ old('trial_ends_at', $subscription?->trial_ends_at?->format('Y-m-d')) }}" class="@error('trial_ends_at') is-invalid @enderror" @error('trial_ends_at') aria-invalid="true" @enderror>
        @error('trial_ends_at')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>

    <label class="field">
        <span>Subscribed At</span>
        <input name="subscribed_at" type="date" value="{{ old('subscribed_at', $subscription?->subscribed_at?->format('Y-m-d')) }}" class="@error('subscribed_at') is-invalid @enderror" @error('subscribed_at') aria-invalid="true" @enderror>
        @error('subscribed_at')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>
</div>

<label class="field">
    <span>Notes</span>
    <textarea name="notes" rows="4" class="@error('notes') is-invalid @enderror" @error('notes') aria-invalid="true" @enderror>{{ old('notes', $subscription?->notes) }}</textarea>
    @error('notes')
        <span class="field-error">{{ $message }}</span>
    @enderror
</label>
