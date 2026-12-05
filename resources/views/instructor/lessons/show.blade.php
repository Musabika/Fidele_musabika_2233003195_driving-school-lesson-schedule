@extends('layouts.app')
@section('title', $lesson->type->label())
@section('back', route('instructor.lessons.index'))
@section('back_label', 'All lessons')
@section('eyebrow')<x-type-chip :type="$lesson->type" />@endsection
@section('heading')
    {{ $lesson->starts_at->format('D d M') }}, {{ $lesson->starts_at->format('H:i') }} <x-status :lesson="$lesson" style="vertical-align:middle" />
@endsection
@section('subtitle', $lesson->student ? 'Lesson with '.$lesson->student->name.'.' : 'Open slot — waiting for a student to book.')
@section('actions')
    @if($lesson->status !== \App\Enums\LessonStatus::Cancelled && ! $lesson->hasStarted())
        <a href="{{ route('calendar.lesson', $lesson) }}" class="btn btn-ghost btn-sm"><x-icon name="download" :size="15" /> Add to calendar</a>
    @endif
    @include('instructor.partials.actions', ['compact' => false])
@endsection

@section('content')
<div class="stack">
    @if($lesson->status === \App\Enums\LessonStatus::Cancelled)
        <div class="callout tone-pink">
            <span class="blob tone-pink"><x-icon name="x-circle" /></span>
            <div class="grow"><strong>This lesson was cancelled.</strong> {{ $lesson->cancellation_reason }}</div>
        </div>
    @endif

    <div class="grid grid-7-5">
        <section class="card">
            <div class="card-head"><h2>Lesson details</h2></div>
            @include('partials.lesson-facts')
        </section>

        <div class="stack" style="align-content:start">
            <section class="card">
                <div class="card-head"><h2>Student</h2></div>
                @if($lesson->student)
                    <div class="row">
                        <x-avatar :user="$lesson->student" :size="54" />
                        <div class="grow">
                            <a href="{{ route('instructor.students.show', $lesson->student) }}" class="bold" style="color:var(--ink);font-size:1.05rem">{{ $lesson->student->name }}</a>
                            <div class="small text-2">Permit {{ $lesson->student->license_number ?: '—' }}</div>
                        </div>
                    </div>
                    <div class="stack-sm mt-2">
                        <span class="meta-line"><x-icon name="mail" :size="16" /> {{ $lesson->student->email }}</span>
                        <span class="meta-line"><x-icon name="phone" :size="16" /> {{ $lesson->student->phone ?: 'No phone' }}</span>
                    </div>
                    @if($lesson->student_notes)
                        <div class="label mt-2">Note from the student</div>
                        <p class="quote tone-peach">{{ $lesson->student_notes }}</p>
                    @endif
                @else
                    <x-empty icon="user-plus" title="Not booked yet">Students can see and book this slot right now.</x-empty>
                @endif
            </section>

            <section class="card">
                <div class="card-head"><h2>Activity</h2></div>
                @include('partials.lesson-history')
            </section>

            @include('partials.payment-panel')
        </div>
    </div>

    @if($lesson->status === \App\Enums\LessonStatus::Completed)
        <section class="card">
            <div class="card-head">
                <h2><span class="blob blob-sm tone-violet"><x-icon name="award" :size="17" /></span> Feedback given</h2>
                @if($lesson->rating)<x-stars :rating="$lesson->rating" :size="20" />@endif
            </div>
            <p class="quote">{{ $lesson->instructor_feedback }}</p>
        </section>
    @endif

    @can('complete', $lesson)
        <section class="card" id="complete">
            <div class="card-head">
                <h2><span class="blob blob-sm tone-violet"><x-icon name="award" :size="17" /></span> Complete lesson & give feedback</h2>
            </div>
            <form method="POST" action="{{ route('instructor.lessons.complete', $lesson) }}" class="form" novalidate>
                @csrf @method('PATCH')
                <div class="field">
                    <span class="label">Skill rating</span>
                    <div class="rating-input" role="radiogroup" aria-label="Rating">
                        @for($i = 5; $i >= 1; $i--)
                            <input type="radio" id="rating-{{ $i }}" name="rating" value="{{ $i }}" @checked((int) old('rating') === $i)>
                            <label for="rating-{{ $i }}" title="{{ $i }} / 5"><x-icon name="star" :size="30" :stroke="0" style="fill: currentColor" /></label>
                        @endfor
                    </div>
                    @error('rating')<div class="error"><x-icon name="alert" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <x-field name="feedback" label="Feedback for {{ $lesson->student?->name }}" hint="What went well, and what should be practised next time?">
                    <textarea id="feedback" name="feedback" required @class(['is-invalid' => $errors->has('feedback')])
                              placeholder="e.g. Smooth gear changes. Next time: roundabout lane discipline.">{{ old('feedback') }}</textarea>
                </x-field>
                <div><button type="submit" class="btn btn-mint btn-lg"><x-icon name="check" :size="18" :stroke="3" /> Save & complete lesson</button></div>
            </form>
        </section>
    @endcan
</div>
@endsection
