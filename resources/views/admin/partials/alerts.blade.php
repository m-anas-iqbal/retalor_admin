@if (session('status'))
    <div class="alert ok" role="status" aria-live="polite">
        <span>{{ session('status') }}</span>
        <button type="button" class="alert-close" data-alert-close aria-label="Dismiss notification">&times;</button>
    </div>
@endif

@if ($errors->any())
    <div class="alert error" role="alert" aria-live="assertive">
        <span>{{ $errors->first() }}</span>
        <button type="button" class="alert-close" data-alert-close aria-label="Dismiss error">&times;</button>
    </div>
@endif
