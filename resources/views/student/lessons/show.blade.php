@extends('layouts.app')
@php($mine = $lesson->student_id === auth()->id())
@php($status = $lesson->status)
@section('title', $lesson->type->label())
@section('back', $mine ? route('student.lessons.index') : route('student.book.index'))
@section('back_label', $mine ? 'My lessons' : 'Book a lesson')
@section('eyebrow')<x-type-chip :type="$lesson->type" />@endsection
@section('heading')
    {{ $lesson->starts_at->format('D d M') }}, {{ $lesson->starts_at->format('H:i') }} @if($mine)<x-status :lesson="$lesson" style="vertical-align:middle" />@endif
@endsection
@section('subtitle', 'With '.$lesson->instructor->name.' Â· '.$lesson->location)
@section('actions')
    @can('cancel', $lesson)
        <button type="button" class="btn btn-soft-pink" data-open="cancel-booking"><x-icon name="x-circle" :size="17" /> Cancel booking</button>
    @endcan
    @can('book', $lesson)
        <button type="button" class="btn btn-primary" data-open="book-{{ $lesson->id }}"><x-icon name="calendar-plus" :size="17" /> Book this lesson</button>
    @endcan
@endsection

@section('content')
<div class="stack">
    @if($mine && $status === \App\Enums\LessonStatus::Pending)
        <div class="callout tone-peach">
            <span class="blob tone-peach"><x-icon name="hourglass" /></span>
            <div class="grow"><strong>Waiting for confirmation.</strong> {{ $lesson->instructor->name }} will review your request shortly.</div>
        </div>
    @elseif($mine && $status === \App\Enums\LessonStatus::Confirmed)
        <div class="callout tone-mint">
            <span class="blob tone-mint"><x-icon name="check" :stroke="3" /></span>
            <div class="grow"><strong>You're all set!</strong> Please arrive 5 minutes early at {{ $lesson->location }} with your learner permit.</div>
        </div>
    @elseif($mine && $status === \App\Enums\LessonStatus::Cancelled)
        <div class="callout tone-pink">
            <span class="blob tone-pink"><x-icon name="x-circle" /></span>
            <div class="grow"><strong>Cancelled by your instructor.</strong> {{ $lesson->cancellation_reason }}</div>
            <a href="{{ route('student.book.index') }}" class="btn btn-ghost btn-sm">Book another slot</a>
        </div>
    @endif

    @if($mine && in_array($status, \App\Enums\LessonStatus::active(), true) && ! $lesson->studentCanStillCancel())
        <div class="callout tone-lemon">
            <span class="blob tone-lemon"><x-icon name="info" /></span>
            <div class="grow">This lesson starts in less than {{ \App\Models\Lesson::STUDENT_CANCELLATION_HOURS }} hours and can no longer be cancelled online.
                Please call your instructor{{ $lesson->instructor->phone ? ' on '.$lesson->instructor->phone : '' }}.</div>
        </div>
    @endif

    <div class="grid grid-7-5">
        <section class="card">
            <div class="card-head"><h2>Lesson details</h2></div>
            @include('partials.lesson-facts')
            @if($mine && $lesson->student_notes)
                <div class="label mt-3">Your note</div>
                <p class="quote tone-peach">{{ $lesson->student_notes }}</p>
            @endif
        </section>

        <div class="stack" style="align-content:start">
            <section class="card">
                <div class="card-head"><h2>Your instructor</h2></div>
                <div class="row">
                    <x-avatar :user="$lesson->instructor" :size="54" />
                    <div class="grow">
                        <div class="bold" style="font-size:1.05rem">{{ $lesson->instructor->name }}</div>
                        <div class="small text-2">Licence {{ $lesson->instructor->license_number ?: 'â€”' }}</div>
                    </div>
                </div>
                <div class="stack-sm mt-2">
                    <span class="meta-line"><x-icon name="phone" :size="16" /> {{ $lesson->instructor->phone ?: 'No phone' }}</span>
                    <span class="meta-line"><x-icon name="mail" :size="16" /> {{ $lesson->instructor->email }}</span>
                </div>
                @if($lesson->instructor->bio)<p class="quote mt-2 small">{{ $lesson->instructor->bio }}</p>@endif
            </section>

            @if($mine)
                <section class="card">
                    <div class="card-head"><h2>Activity</h2></div>
                    @include('partials.lesson-history')
                </section>
            @endif
        </div>
    </div>

    @if($mine && $status === \App\Enums\LessonStatus::Completed)
        <section class="card">
            <div class="card-head">
                <h2><span class="blob blob-sm tone-violet"><x-icon name="award" :size="17" /></span> Instructor feedback</h2>
                @if($lesson->rating)<x-stars :rating="$lesson->rating" :size="22" />@endif
            </div>
            <p class="quote">{{ $lesson->instructor_feedback }}</p>
        </section>
    @endif
</div>

@can('cancel', $lesson)
    <x-modal id="cancel-booking" title="Cancel your booking?" icon="alert" tone="pink">
        <p class="modal-text">The slot on {{ $lesson->starts_at->format('l d M, H:i') }} will be released so another student can book it.</p>
        <form method="POST" action="{{ route('student.lessons.cancel', $lesson) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="_modal" value="cancel-booking">
            <x-field name="reason" label="Reason" :optional="true">
                <input id="reason" type="text" name="reason" maxlength="255" value="{{ old('reason') }}" placeholder="e.g. Exam at school that day">
            </x-field>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-close>Keep booking</button>
                <button type="submit" class="btn btn-pink">Yes, cancel</button>
            </div>
        </form>
    </x-modal>
@endcan

@can('book', $lesson)
    @include('student.partials.book-modal')
@endcan
@endsection
