<article class="card slot">
    <header class="slot-top tone-{{ $lesson->type->color() }}">
        <span class="blob tone-{{ $lesson->type->color() }}"><x-icon :name="$lesson->type->icon()" :size="20" /></span>
        <div class="grow">
            <h3>{{ $lesson->type->label() }}</h3>
            <span class="xs bold" style="color:var(--tone-deep)">{{ $lesson->durationInMinutes() }} minutes</span>
        </div>
    </header>
    <div class="slot-body">
        <div class="slot-when">
            <x-date-tile :date="$lesson->starts_at" :tone="$lesson->type->color()" />
            <div>
                <strong>{{ $lesson->starts_at->format('H:i') }} – {{ $lesson->ends_at->format('H:i') }}</strong>
                <span class="small text-2 bold">{{ $lesson->starts_at->diffForHumans() }}</span>
            </div>
        </div>
        <div class="slot-facts">
            <span class="meta-line">
                <x-avatar :user="$lesson->instructor" :size="24" />
                <a href="{{ route('student.instructors.show', $lesson->instructor) }}" class="instructor-link">{{ $lesson->instructor->name }}</a>
                @if($lesson->instructor->received_reviews_avg_rating)
                    <span class="row" style="gap:.15rem" title="Average student review"><x-icon name="star" :size="13" :stroke="0" style="fill:var(--lemon)" /><b>{{ number_format($lesson->instructor->received_reviews_avg_rating, 1) }}</b></span>
                @endif
            </span>
            <span class="meta-line"><x-icon name="map-pin" :size="16" /> {{ $lesson->location }}</span>
            @if($lesson->vehicle)<span class="meta-line"><x-icon name="car" :size="16" /> {{ $lesson->vehicle }}</span>@endif
        </div>
        <div class="slot-foot">
            <span class="price">{{ number_format($lesson->price) }}<small>{{ config('driving.currency') }}</small></span>
            @can('book', $lesson)
                <button type="button" class="btn btn-primary btn-sm" data-open="book-{{ $lesson->id }}"><x-icon name="calendar-plus" :size="16" /> Book</button>
            @endcan
        </div>
    </div>
</article>

@include('student.partials.book-modal')
