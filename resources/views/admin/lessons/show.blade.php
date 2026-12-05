@extends('layouts.app')
@section('title', $lesson->type->label())
@section('back', route('admin.lessons.index'))
@section('back_label', 'All lessons')
@section('eyebrow')<x-type-chip :type="$lesson->type" />@endsection
@section('heading')
    {{ $lesson->starts_at->format('D d M') }}, {{ $lesson->starts_at->format('H:i') }} <x-status :lesson="$lesson" style="vertical-align:middle" />
@endsection
@section('subtitle', 'Lesson #'.$lesson->id.' · '.$lesson->location)
@section('actions')
    @can('cancel', $lesson)
        <button type="button" class="btn btn-soft-pink" data-open="admin-cancel"><x-icon name="x-circle" :size="17" /> Cancel lesson</button>
    @endcan
@endsection

@section('content')
<div class="stack">
    @if($lesson->status === \App\Enums\LessonStatus::Cancelled)
        <div class="callout tone-pink">
            <span class="blob tone-pink"><x-icon name="x-circle" /></span>
            <div class="grow"><strong>Cancelled{{ $lesson->canceller ? ' by '.$lesson->canceller->name : '' }}.</strong> {{ $lesson->cancellation_reason }}</div>
        </div>
    @endif

    <div class="grid grid-7-5">
        <section class="card">
            <div class="card-head"><h2>Lesson details</h2></div>
            @include('partials.lesson-facts')
            @if($lesson->student_notes)
                <div class="label mt-3">Student's note</div>
                <p class="quote tone-peach">{{ $lesson->student_notes }}</p>
            @endif
            @if($lesson->instructor_feedback)
                <div class="row between mt-3">
                    <span class="label" style="margin:0">Instructor feedback</span>
                    @if($lesson->rating)<x-stars :rating="$lesson->rating" />@endif
                </div>
                <p class="quote mt-1">{{ $lesson->instructor_feedback }}</p>
            @endif
        </section>

        <div class="stack" style="align-content:start">
            <section class="card">
                <div class="card-head"><h2>People</h2></div>
                <div class="stack-sm">
                    @foreach(['Instructor' => $lesson->instructor, 'Student' => $lesson->student] as $label => $person)
                        <div class="clay-inset row" style="padding:.8rem">
                            @if($person)
                                <x-avatar :user="$person" :size="44" />
                                <div class="grow">
                                    <div class="xs muted bold">{{ $label }}</div>
                                    <a href="{{ route('admin.users.show', $person) }}" class="bold" style="color:var(--ink)">{{ $person->name }}</a>
                                    <div class="xs text-2 bold">{{ $person->phone ?: $person->email }}</div>
                                </div>
                            @else
                                <span class="blob tone-slate" style="width:44px;height:44px"><x-icon name="user" :size="18" /></span>
                                <div class="grow"><div class="xs muted bold">{{ $label }}</div><span class="bold text-2">Not booked yet</span></div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2>Activity</h2></div>
                @include('partials.lesson-history')
            </section>

            @include('partials.payment-panel')
        </div>
    </div>
</div>

@can('cancel', $lesson)
    <x-modal id="admin-cancel" title="Cancel this lesson?" icon="alert" tone="pink">
        <p class="modal-text">The lesson is cancelled for {{ $lesson->instructor->name }}@if($lesson->student) and {{ $lesson->student->name }}@endif. Both will see your reason.</p>
        <form method="POST" action="{{ route('admin.lessons.cancel', $lesson) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="_modal" value="admin-cancel">
            <x-field name="reason" label="Reason">
                <input id="reason" type="text" name="reason" required maxlength="255" value="{{ old('reason') }}" placeholder="e.g. School closed for a public holiday">
            </x-field>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-close>Keep lesson</button>
                <button type="submit" class="btn btn-pink">Cancel lesson</button>
            </div>
        </form>
    </x-modal>
@endcan
@endsection
