<article class="lesson-row">
    <x-date-tile :date="$lesson->starts_at" :tone="$lesson->type->color()" />
    <div class="info">
        <div class="title">
            <a href="{{ route('admin.lessons.show', $lesson) }}">{{ $lesson->type->label() }}</a>
            <x-status :lesson="$lesson" />
        </div>
        <div class="meta">
            <span><x-icon name="clock" :size="14" /> {{ $lesson->starts_at->format('H:i') }}–{{ $lesson->ends_at->format('H:i') }}</span>
            <span><x-icon name="steering" :size="14" /> {{ $lesson->instructor->name }}</span>
            <span><x-icon name="graduation" :size="14" /> {{ $lesson->student?->name ?? 'Not booked' }}</span>
            <span><x-icon name="map-pin" :size="14" /> {{ $lesson->location }}</span>
        </div>
    </div>
    <div class="side">
        <span class="xs muted bold nowrap">updated {{ $lesson->updated_at->diffForHumans() }}</span>
        <a href="{{ route('admin.lessons.show', $lesson) }}" class="icon-btn" aria-label="Open lesson"><x-icon name="chevron-right" :size="18" /></a>
    </div>
</article>
