<article class="lesson-row">
    <x-date-tile :date="$lesson->starts_at" :tone="$lesson->type->color()" />
    <div class="info">
        <div class="title">
            <a href="{{ route('student.lessons.show', $lesson) }}">{{ $lesson->type->label() }}</a>
            <x-status :lesson="$lesson" />
        </div>
        <div class="meta">
            <span><x-icon name="clock" :size="14" /> {{ $lesson->starts_at->format('H:i') }}–{{ $lesson->ends_at->format('H:i') }}</span>
            <span><x-icon name="user" :size="14" /> {{ $lesson->instructor->name }}</span>
            <span><x-icon name="map-pin" :size="14" /> {{ $lesson->location }}</span>
        </div>
    </div>
    <div class="side">
        @if($lesson->rating)<x-stars :rating="$lesson->rating" />@endif
        <a href="{{ route('student.lessons.show', $lesson) }}" class="icon-btn" aria-label="Open lesson"><x-icon name="chevron-right" :size="18" /></a>
    </div>
</article>
