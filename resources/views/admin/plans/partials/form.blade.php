@php($plan = $plan ?? null)

<label class="field">
    <span>Name</span>
    <input name="name" type="text" value="{{ old('name', $plan?->name) }}" class="@error('name') is-invalid @enderror" @error('name') aria-invalid="true" @enderror required>
    @error('name')
        <span class="field-error">{{ $message }}</span>
    @enderror
</label>

<label class="field">
    <span>Slug</span>
    <input name="slug" type="text" value="{{ old('slug', $plan?->slug) }}" placeholder="auto-generated if empty" class="@error('slug') is-invalid @enderror" @error('slug') aria-invalid="true" @enderror>
    @error('slug')
        <span class="field-error">{{ $message }}</span>
    @enderror
</label>

<label class="field">
    <span>Description</span>
    <textarea name="description" rows="4" class="@error('description') is-invalid @enderror" @error('description') aria-invalid="true" @enderror>{{ old('description', $plan?->description) }}</textarea>
    @error('description')
        <span class="field-error">{{ $message }}</span>
    @enderror
</label>

<div class="field">
    <span>Duration Presets</span>
    <div class="preset-bar" role="group" aria-label="Quick duration presets">
        <button type="button" class="preset-btn" data-duration-preset data-days="7" data-label="7 Days" data-trial="1">7 Days (Trial)</button>
        <button type="button" class="preset-btn" data-duration-preset data-days="30" data-label="1 Month">1 Month (30d)</button>
        <button type="button" class="preset-btn" data-duration-preset data-days="60" data-label="2 Months">2 Months (60d)</button>
        <button type="button" class="preset-btn" data-duration-preset data-days="90" data-label="3 Months">3 Months (90d)</button>
        <button type="button" class="preset-btn" data-duration-preset data-days="365" data-label="1 Year">1 Year (365d)</button>
    </div>
</div>

<div class="grid two">
    <label class="field">
        <span>Duration (Days)</span>
        <input name="duration_days" type="number" min="1" value="{{ old('duration_days', $plan?->duration_days ?? 30) }}" class="@error('duration_days') is-invalid @enderror" @error('duration_days') aria-invalid="true" @enderror required>
        @error('duration_days')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>

    <label class="field">
        <span>Duration Label</span>
        <input name="duration_label" type="text" maxlength="60" value="{{ old('duration_label', $plan?->duration_label) }}" placeholder="e.g. 7 Days, 1 Month, 2 Months" class="@error('duration_label') is-invalid @enderror" @error('duration_label') aria-invalid="true" @enderror>
        @error('duration_label')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>
</div>

<div class="grid two">
    <label class="field">
        <span>Price (PKR)</span>
        <input name="price" type="number" min="0" step="0.01" value="{{ old('price', $plan?->price) }}" placeholder="0 for free trial" class="@error('price') is-invalid @enderror" @error('price') aria-invalid="true" @enderror required>
        @error('price')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>

    <label class="field">
        <span>Max Shops</span>
        <input name="max_shops" type="number" min="1" value="{{ old('max_shops', $plan?->max_shops ?? 1) }}" class="@error('max_shops') is-invalid @enderror" @error('max_shops') aria-invalid="true" @enderror required>
        @error('max_shops')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>
</div>

<div class="grid two">
    <label class="field">
        <span>Max Users (Per Shop)</span>
        <input name="max_users" type="number" min="1" value="{{ old('max_users', $plan?->max_users ?? 1) }}" class="@error('max_users') is-invalid @enderror" @error('max_users') aria-invalid="true" @enderror required>
        @error('max_users')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>

    <label class="field">
        <span>Max Investors (Per Shop)</span>
        <input name="max_investors" type="number" min="0" value="{{ old('max_investors', $plan?->max_investors ?? 0) }}" class="@error('max_investors') is-invalid @enderror" @error('max_investors') aria-invalid="true" @enderror required>
        <span class="muted">0 = Investors disabled on this plan</span>
        @error('max_investors')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </label>
</div>

<div class="grid two">
    <label class="checkbox-card">
        <input type="hidden" name="is_trial" value="0">
        <input name="is_trial" type="checkbox" value="1" @checked(old('is_trial', $plan?->is_trial ?? false))>
        <div>
            <strong>Free Trial Plan</strong>
            <small>Activates immediately without payment proof; set Price to 0.</small>
        </div>
    </label>

    <label class="checkbox-card">
        <input type="hidden" name="is_one_time" value="0">
        <input name="is_one_time" type="checkbox" value="1" @checked(old('is_one_time', $plan?->is_one_time ?? false))>
        <div>
            <strong>One-Time Use Only</strong>
            <small>Each shop/owner can only use this plan once.</small>
        </div>
    </label>
</div>

<label class="checkbox-card">
    <input type="hidden" name="allow_investor_view" value="0">
    <input name="allow_investor_view" type="checkbox" value="1" @checked(old('allow_investor_view', $plan?->allow_investor_view ?? false))>
    <div>
        <strong>Allow Investor View</strong>
        <small>Investors can log in to view their own read-only earnings &amp; reports.</small>
    </div>
</label>

<label class="checkbox">
    <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $plan?->is_active ?? true))>
    <span>Active plan</span>
</label>
