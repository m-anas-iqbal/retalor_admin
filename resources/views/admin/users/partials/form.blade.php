<label class="field">
    <span>Name</span>
    <input type="text" name="name" value="{{ old('name', $user?->name) }}" class="@error('name') is-invalid @enderror" @error('name') aria-invalid="true" @enderror required>
    @error('name')
        <span class="field-error">{{ $message }}</span>
    @enderror
</label>

<label class="field">
    <span>Email</span>
    <input type="email" name="email" value="{{ old('email', $user?->email) }}" class="@error('email') is-invalid @enderror" @error('email') aria-invalid="true" @enderror required>
    @error('email')
        <span class="field-error">{{ $message }}</span>
    @enderror
</label>

<label class="field">
    <span>Password</span>
    <div class="password-field">
        <input type="password" name="password" class="@error('password') is-invalid @enderror" @error('password') aria-invalid="true" @enderror @if (! $user) required @endif>
        <button type="button" class="password-toggle" data-password-toggle aria-label="Toggle password visibility" aria-pressed="false">Show</button>
    </div>
    @if ($user)
        <span class="muted">Leave blank to keep the current password.</span>
    @endif
    @error('password')
        <span class="field-error">{{ $message }}</span>
    @enderror
</label>
