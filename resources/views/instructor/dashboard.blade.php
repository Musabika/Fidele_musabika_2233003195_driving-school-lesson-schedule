@extends('layouts.app')
@section('title', 'Dashboard')
@section('eyebrow')<x-icon name="calendar" :size="14" /> {{ now()->format('l, d F Y') }}@endsection
@section('heading', 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening')).', '.strtok(auth()->user()->name, ' '))
@section('subtitle', 'Here is what is happening with your lessons today.')
@section('actions')
    <a href="{{ route('instructor.calendar') }}" class="btn btn-ghost"><x-icon name="calendar" :size="18" /> Calendar</a>
    <a href="{{ route('instructor.lessons.create') }}" class="btn btn-primary"><x-icon name="plus" :size="18" /> New slot</a>
@endsection

@section('content')
<div class="stack">
    <div class="stats">
        <x-stat :value="$stats['pending']" label="Requests to review" icon="inbox" tone="peach" />
        <x-stat :value="$stats['today']" label="Lessons today" icon="steering" tone="mint" />
        <x-stat :value="$stats['open']" label="Open slots" icon="calendar" tone="sky" />
        <x-stat :value="$stats['completed_month']" label="Completed this month" icon="award" tone="violet" />
    </div>

    @if($toComplete->isNotEmpty())
        <div class="callout tone-lemon">
            <span class="blob tone-lemon"><x-icon name="hourglass" /></span>
            <div class="grow"><strong>{{ $toComplete->count() }} past {{ Str::plural('lesson', $toComplete->count()) }} waiting for feedback.</strong>
                Record how it went so your students can track their progress.</div>
            <a href="{{ route('instructor.lessons.index', ['status' => 'confirmed', 'when' => 'past']) }}" class="btn btn-ghost btn-sm">Review now <x-icon name="arrow-right" :size="15" /></a>
        </div>
    @endif

    <div class="grid grid-7-5">
        <section class="card">
            <div class="card-head">
                <h2><span class="blob blob-sm tone-peach"><x-icon name="inbox" :size="17" /></span> Booking requests</h2>
                <a href="{{ route('instructor.lessons.index', ['status' => 'pending']) }}" class="link">View all <x-icon name="arrow-right" :size="14" /></a>
            </div>
            <div class="lesson-list">
                @forelse($pendingRequests as $lesson)
                    @include('instructor.partials.lesson-row', ['showNote' => true])
                @empty
                    <x-empty icon="check-circle" title="You're all caught up" tone="mint">New booking requests from students will appear here.</x-empty>
                @endforelse
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <h2><span class="blob blob-sm tone-mint"><x-icon name="clock" :size="17" /></span> Today</h2>
                <span class="badge badge-green no-dot">{{ $todayLessons->count() }} {{ Str::plural('lesson', $todayLessons->count()) }}</span>
            </div>
            @if($todayLessons->isEmpty())
                <x-empty icon="calendar" title="No lessons today">Enjoy the free time — or open a few slots.</x-empty>
            @else
                <ol class="timeline">
                    @foreach($todayLessons as $lesson)
                        <li class="tone-{{ $lesson->type->color() }}">
                            <span class="time">{{ $lesson->starts_at->format('H:i') }}</span>
                            <span class="rail"><i></i></span>
                            <a href="{{ route('instructor.lessons.show', $lesson) }}" class="body" style="color:inherit">
                                <strong>{{ $lesson->student?->name }}</strong>
                                <div class="small text-2">{{ $lesson->type->label() }} · {{ $lesson->location }}</div>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    <section class="card">
        <div class="card-head">
            <h2><span class="blob blob-sm tone-violet"><x-icon name="calendar-check" :size="17" /></span> Upcoming confirmed lessons</h2>
            <a href="{{ route('instructor.calendar') }}" class="link">Open calendar <x-icon name="arrow-right" :size="14" /></a>
        </div>
        <div class="lesson-list">
            @forelse($upcoming as $lesson)
                @include('instructor.partials.lesson-row')
            @empty
                <x-empty icon="calendar-check" title="Nothing confirmed yet">Accept booking requests to fill your schedule.</x-empty>
            @endforelse
        </div>
    </section>
</div>
@endsection
