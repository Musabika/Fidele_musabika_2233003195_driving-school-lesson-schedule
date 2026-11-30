@extends('layouts.app')
@section('title', $student->name)
@section('back', route('instructor.students.index'))
@section('back_label', 'Students')
@section('subtitle', 'Learning progress and lesson history.')

@section('content')
@php($target = config('driving.recommended_hours'))
@php($percent = min(100, (int) round($progress['hours'] / max($target, 1) * 100)))
<div class="stack">
    <div class="grid grid-5-7">
        <section class="card profile-card">
            <x-avatar :user="$student" :size="84" />
            <h2>{{ $student->name }}</h2>
            <span class="badge badge-blue no-dot">Student</span>
            <div class="profile-list">
                <div><x-icon name="mail" :size="16" /><span>{{ $student->email }}</span></div>
                <div><x-icon name="phone" :size="16" /><span>{{ $student->phone ?: 'No phone' }}</span></div>
                <div><x-icon name="id-card" :size="16" /><span>Permit {{ $student->license_number ?: '—' }}</span></div>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Progress to test readiness</h2><span class="small text-2 bold">{{ $target }} h recommended</span></div>
            <div class="row" style="gap:1.6rem;flex-wrap:wrap">
                <div class="ring" style="--p: {{ $percent }}"><div class="ring-inner"><strong>{{ $percent }}%</strong><span>{{ $progress['hours'] }} h</span></div></div>
                <div class="grow stats" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem">
                    <x-stat :value="$progress['completed']" label="Lessons completed" icon="check-circle" tone="mint" />
                    <x-stat :value="$progress['upcoming']" label="Upcoming" icon="calendar" tone="sky" />
                    <x-stat :value="$progress['average_rating'] ?? '—'" label="Average rating" icon="star" tone="lemon" />
                </div>
            </div>
        </section>
    </div>

    <section class="card">
        <div class="card-head"><h2>Lessons with you</h2><span class="badge badge-gray no-dot">{{ $lessons->count() }}</span></div>
        <div class="lesson-list">
            @foreach($lessons as $lesson)
                <article class="lesson-row">
                    <x-date-tile :date="$lesson->starts_at" :tone="$lesson->type->color()" />
                    <div class="info">
                        <div class="title"><a href="{{ route('instructor.lessons.show', $lesson) }}">{{ $lesson->type->label() }}</a> <x-status :lesson="$lesson" /></div>
                        <div class="meta"><span><x-icon name="clock" :size="14" /> {{ $lesson->starts_at->format('H:i') }}–{{ $lesson->ends_at->format('H:i') }}</span></div>
                        @if($lesson->instructor_feedback)<div class="note">“{{ Str::limit($lesson->instructor_feedback, 140) }}”</div>@endif
                    </div>
                    <div class="side">@if($lesson->rating)<x-stars :rating="$lesson->rating" />@endif</div>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
