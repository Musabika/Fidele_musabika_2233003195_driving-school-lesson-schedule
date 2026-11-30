@extends('layouts.app')
@section('title', 'Book a lesson')
@section('subtitle', 'Pick an open slot. Your instructor confirms the booking.')

@section('content')
<div class="stack">
    <form method="GET" class="card filter-bar">
        <div class="field">
            <label for="instructor_id">Instructor</label>
            <select id="instructor_id" name="instructor_id">
                <option value="">Any instructor</option>
                @foreach($instructors as $id => $name)
                    <option value="{{ $id }}" @selected((string) ($filters['instructor_id'] ?? '') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="type">Lesson type</label>
            <select id="type" name="type">
                <option value="">Any type</option>
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="date">Date</label>
            <input id="date" type="date" name="date" min="{{ today()->toDateString() }}" value="{{ $filters['date'] ?? '' }}">
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary"><x-icon name="search" :size="17" /> Search</button>
            <a href="{{ route('student.book.index') }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    <span class="small text-2 bold">{{ $lessons->total() }} open {{ Str::plural('slot', $lessons->total()) }}</span>

    <div class="grid grid-cards">
        @forelse($lessons as $lesson)
            @include('student.partials.slot-card')
        @empty
            <div class="card" style="grid-column:1/-1">
                <x-empty icon="search" title="No open slots match your search">Try another date, lesson type or instructor.</x-empty>
            </div>
        @endforelse
    </div>
    {{ $lessons->links() }}
</div>
@endsection
