{{-- Flash messages rendered as auto-dismissing clay toasts (see public/js/app.js). --}}
<div class="toasts" aria-live="polite">
    @if(session('success'))
        <div class="toast" role="status">
            <span class="blob blob-sm tone-mint"><x-icon name="check" :size="18" :stroke="3" /></span>
            <div class="grow">{{ session('success') }}</div>
            <button type="button" class="icon-btn" data-dismiss-toast aria-label="Dismiss"><x-icon name="x" :size="16" /></button>
        </div>
    @endif
    @if(session('error'))
        <div class="toast" role="alert">
            <span class="blob blob-sm tone-pink"><x-icon name="alert" :size="18" /></span>
            <div class="grow">{{ session('error') }}</div>
            <button type="button" class="icon-btn" data-dismiss-toast aria-label="Dismiss"><x-icon name="x" :size="16" /></button>
        </div>
    @endif
</div>
