<article class="lesson-row">
    <x-date-tile :date="$lesson->starts_at" :tone="$lesson->type->color()" />
    <div class="info">
        <div class="title">
            <a href="{{ route('instructor.lessons.show', $lesson) }}">{{ $lesson->type->label() }}</a>
            <x-status :lesson="$lesson" />
        </div>
        <div class="meta">
            <span><x-icon name="clock" :size="14" /> {{ $lesson->starts_at->format('H:i') }}–{{ $lesson->ends_at->format('H:i') }}</span>
            <span><x-icon name="map-pin" :size="14" /> {{ $lesson->location }}</span>
            @if($lesson->student)
                <span><x-icon name="user" :size="14" /> {{ $lesson->student->name }}</span>
            @else
                <span class="muted"><x-icon name="user" :size="14" /> Not booked yet</span>
            @endif
        </div>
        @if(($showNote ?? false) && $lesson->student_notes)
            <div class="note">“{{ $lesson->student_notes }}”</div>
        @endif
    </div>
    <div class="side">
        @include('instructor.partials.actions', ['compact' => $compact ?? true])
        <a href="{{ route('instructor.lessons.show', $lesson) }}" class="icon-btn" aria-label="Open lesson"><x-icon name="chevron-right" :size="18" /></a>
    </div>
</article>
