@extends('layouts.app')
@section('title', 'Dashboard')
@section('eyebrow')<x-icon name="calendar" :size="14" /> {{ now()->format('l, d F Y') }}@endsection
@section('heading', 'Hello, '.strtok(auth()->user()->name, ' '))
@section('subtitle', 'Here is how your driving training is going.')

@section('content')
@php($target = config('driving.recommended_hours'))
@php($percent = min(100, (int) round($progress['hours'] / max($target, 1) * 100)))
@php($next = $upcoming->first())
<div class="stack">
    <section class="card hero-card">
        <div class="ring" style="--p: {{ $percent }}">
            <div class="ring-inner"><strong>{{ $percent }}%</strong><span>test ready</span></div>
        </div>
        <div class="grow" style="min-width:240px">
            @if($next)
                <div class="eyebrow"><x-icon name="steering" :size="14" /> Next lesson {{ $next->starts_at->diffForHumans() }}</div>
                <h2>{{ $next->type->label() }} with {{ $next->instructor->name }}</h2>
                <p>{{ $next->starts_at->format('l d M') }} at {{ $next->starts_at->format('H:i') }} · {{ $next->location }} ·
                    {{ $next->status === \App\Enums\LessonStatus::Pending ? 'waiting for confirmation' : 'confirmed' }}</p>
                <div class="row-wrap">
                    <a href="{{ route('student.lessons.show', $next) }}" class="btn btn-primary">View lesson <x-icon name="arrow-right" :size="16" /></a>
                    <a href="{{ route('student.book.index') }}" class="btn btn-ghost"><x-icon name="calendar-plus" :size="17" /> Book another</a>
                </div>
            @else
                <div class="eyebrow"><x-icon name="sparkles" :size="14" /> {{ $progress['hours'] }} of {{ $target }} recommended hours</div>
                <h2>Keep the momentum going</h2>
                <p>You have no upcoming lessons. Regular practice is the fastest way to pass your test.</p>
                <a href="{{ route('student.book.index') }}" class="btn btn-primary"><x-icon name="calendar-plus" :size="17" /> Book a lesson</a>
            @endif
        </div>
    </section>

    @if($toReview)
        <div class="callout tone-lemon">
            <span class="blob tone-lemon"><x-icon name="star" /></span>
            <div class="grow"><strong>How was your {{ $toReview->type->label() }} lesson with {{ $toReview->instructor->name }}?</strong> Your review helps other students choose.</div>
            <a href="{{ route('student.lessons.show', $toReview) }}#review" class="btn btn-ghost btn-sm">Leave a review <x-icon name="arrow-right" :size="15" /></a>
        </div>
    @endif

    <div class="stats">
        <x-stat :value="$progress['completed']" label="Lessons completed" icon="check-circle" tone="mint" />
        <x-stat :value="$progress['hours']" suffix="h" label="Hours behind the wheel" icon="clock" tone="sky" />
        <x-stat :value="$progress['upcoming']" label="Upcoming lessons" icon="calendar" tone="peach" />
        <x-stat :value="$progress['average_rating'] ?? '—'" :suffix="$progress['average_rating'] ? '/5' : null" label="Average rating" icon="star" tone="lemon" />
    </div>

    <div class="grid grid-7-5">
        <section class="card">
            <div class="card-head">
                <h2><span class="blob blob-sm tone-violet"><x-icon name="calendar-check" :size="17" /></span> Upcoming lessons</h2>
                <a href="{{ route('student.lessons.index') }}" class="link">View all <x-icon name="arrow-right" :size="14" /></a>
            </div>
            <div class="lesson-list">
                @forelse($upcoming as $lesson)
                    @include('student.partials.lesson-row')
                @empty
                    <x-empty icon="calendar-plus" title="No lessons booked">
                        Pick an open slot from one of our instructors.
                        <x-slot:action><a href="{{ route('student.book.index') }}" class="btn btn-primary btn-sm mt-1">Find a slot</a></x-slot:action>
                    </x-empty>
                @endforelse
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <h2><span class="blob blob-sm tone-peach"><x-icon name="message" :size="17" /></span> Latest feedback</h2>
            </div>
            <div class="stack-sm">
                @forelse($recentFeedback as $lesson)
                    <div class="clay-inset" style="padding:1rem 1.1rem">
                        <div class="row between">
                            <strong>{{ $lesson->type->label() }}</strong>
                            @if($lesson->rating)<x-stars :rating="$lesson->rating" :size="14" />@endif
                        </div>
                        <div class="xs muted bold">{{ $lesson->starts_at->format('d M Y') }} · {{ $lesson->instructor->name }}</div>
                        <p class="small text-2 mt-1">{{ $lesson->instructor_feedback }}</p>
                    </div>
                @empty
                    <x-empty icon="message" title="No feedback yet">Your instructor's notes appear here after each completed lesson.</x-empty>
                @endforelse
            </div>
        </section>
    </div>

    <section>
        <div class="card-head">
            <h2>Next available slots</h2>
            <a href="{{ route('student.book.index') }}" class="link">Browse all <x-icon name="arrow-right" :size="14" /></a>
        </div>
        <div class="grid grid-cards">
            @forelse($nextAvailable as $lesson)
                @include('student.partials.slot-card')
            @empty
                <div class="card" style="grid-column:1/-1"><x-empty icon="calendar" title="No open slots right now">Check back soon — instructors add new slots regularly.</x-empty></div>
            @endforelse
        </div>
    </section>
</div>
@endsection
