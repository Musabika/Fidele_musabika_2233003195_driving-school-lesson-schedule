@extends('layouts.app')
@section('title', 'Calendar')
@section('eyebrow')<x-icon name="calendar" :size="14" /> Week {{ $start->isoWeek() }}@endsection
@section('heading', $start->format('d M').' – '.$end->format('d M Y'))
@section('subtitle', $weekTotal.' '.Str::plural('lesson', $weekTotal).' scheduled this week.')
@section('actions')
    <div class="row">
        <a href="{{ route('instructor.calendar', ['week' => $previous]) }}" class="icon-btn" aria-label="Previous week"><x-icon name="chevron-left" /></a>
        <a href="{{ route('instructor.calendar') }}" class="btn btn-ghost btn-sm">Today</a>
        <a href="{{ route('instructor.calendar', ['week' => $next]) }}" class="icon-btn" aria-label="Next week"><x-icon name="chevron-right" /></a>
    </div>
    <a href="{{ route('instructor.lessons.bulk') }}" class="btn btn-ghost"><x-icon name="repeat" :size="18" /> Many slots</a>
    <a href="{{ route('instructor.lessons.create') }}" class="btn btn-primary"><x-icon name="plus" :size="18" /> New slot</a>
@endsection

@section('content')
<div class="stack">
    <div class="legend">
        @foreach(\App\Enums\LessonStatus::cases() as $status)
            @continue($status === \App\Enums\LessonStatus::Cancelled)
            <span class="badge badge-{{ $status->color() }}">{{ $status->label() }}</span>
        @endforeach
    </div>

    <div class="week-scroll">
        <div class="week">
            @foreach($days as $day)
                @php($dayLessons = $lessons->get($day->toDateString(), collect()))
                <section @class(['day', 'today' => $day->isToday(), 'past' => $day->isPast() && ! $day->isToday()])>
                    <header class="day-head">
                        <div>
                            <div class="dn">{{ $day->format('D') }}</div>
                            <div class="dd">{{ $day->format('d') }}</div>
                        </div>
                        @if($dayLessons->isNotEmpty())<span class="badge badge-gray no-dot">{{ $dayLessons->count() }}</span>@endif
                    </header>

                    @forelse($dayLessons as $lesson)
                        @php($tone = ['available' => 'sky', 'pending' => 'peach', 'confirmed' => 'mint', 'completed' => 'slate'][$lesson->status->value] ?? 'violet')
                        <a href="{{ route('instructor.lessons.show', $lesson) }}" class="event tone-{{ $tone }}">
                            <span class="t">{{ $lesson->starts_at->format('H:i') }} – {{ $lesson->ends_at->format('H:i') }}</span>
                            <span class="n">{{ $lesson->student?->name ?? 'Open slot' }}</span>
                            <span class="s">{{ $lesson->type->label() }}</span>
                        </a>
                    @empty
                        <span class="none">Free day</span>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
</div>
@endsection
