@extends('layouts.app')
@section('title', 'My lessons')
@section('subtitle', 'You can cancel a booking up to '.\App\Models\Lesson::STUDENT_CANCELLATION_HOURS.' hours before it starts.')
@section('actions')
    <div class="segmented">
        <a href="{{ route('student.lessons.index', ['tab' => 'upcoming']) }}" @class(['active' => $tab === 'upcoming'])><x-icon name="calendar" :size="16" /> Upcoming</a>
        <a href="{{ route('student.lessons.index', ['tab' => 'history']) }}" @class(['active' => $tab === 'history'])><x-icon name="clock" :size="16" /> History</a>
    </div>
    <a href="{{ route('calendar.mine') }}" class="btn btn-ghost" title="Download your upcoming lessons as a calendar file"><x-icon name="download" :size="18" /> Add to calendar</a>
    <a href="{{ route('student.book.index') }}" class="btn btn-primary"><x-icon name="calendar-plus" :size="18" /> Book a lesson</a>
@endsection

@section('content')
    <div class="lesson-list">
        @forelse($lessons as $lesson)
            @include('student.partials.lesson-row')
        @empty
            <div class="card">
                @if($tab === 'upcoming')
                    <x-empty icon="calendar-plus" title="No upcoming lessons">
                        Book a slot and it will show up here.
                        <x-slot:action><a href="{{ route('student.book.index') }}" class="btn btn-primary btn-sm mt-1">Find a slot</a></x-slot:action>
                    </x-empty>
                @else
                    <x-empty icon="clock" title="No past lessons yet">Completed lessons and their feedback will appear here.</x-empty>
                @endif
            </div>
        @endforelse
    </div>
    {{ $lessons->links() }}
@endsection
