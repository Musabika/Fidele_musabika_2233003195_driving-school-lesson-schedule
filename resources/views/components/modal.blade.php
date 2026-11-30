@props(['id', 'title', 'icon' => 'info', 'tone' => 'violet'])
<dialog id="{{ $id }}" class="modal" aria-labelledby="{{ $id }}-title">
    <div class="modal-card">
        <div class="modal-head">
            <span class="blob tone-{{ $tone }}"><x-icon :name="$icon" :size="22" /></span>
            <h3 id="{{ $id }}-title">{{ $title }}</h3>
            <button type="button" class="icon-btn" data-close aria-label="Close"><x-icon name="x" :size="18" /></button>
        </div>
        {{ $slot }}
    </div>
</dialog>
