@if (session('status'))
    <div hidden data-toast-type="success" data-toast-message="{{ session('status') }}"></div>
    <div class="alert ok" role="status" aria-live="polite">
        <span>{{ session('status') }}</span>
        <button type="button" class="alert-close" data-alert-close aria-label="Dismiss notification">&times;</button>
    </div>
@endif

@if (session('error'))
    <div hidden data-toast-type="error" data-toast-message="{{ session('error') }}"></div>
    <div class="alert error" role="alert" aria-live="assertive">
        <span>{{ session('error') }}</span>
        <button type="button" class="alert-close" data-alert-close aria-label="Dismiss error">&times;</button>
    </div>
@endif

@if ($errors->any())
    <div hidden data-toast-type="error" data-toast-message="{{ $errors->first() }}"></div>
    <div class="alert error" role="alert" aria-live="assertive">
        <span>{{ $errors->first() }}</span>
        <button type="button" class="alert-close" data-alert-close aria-label="Dismiss error">&times;</button>
    </div>
@endif
