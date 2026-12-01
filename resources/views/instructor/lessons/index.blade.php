@extends('layouts.app')
@section('title', 'All lessons')
@section('subtitle', 'Every slot you have published, with its booking status.')
@section('actions')
    <div class="segmented">
        <a href="{{ request()->fullUrlWithQuery(['when' => 'upcoming', 'page' => null]) }}" @class(['active' => $filters['when'] === 'upcoming'])>Upcoming</a>
        <a href="{{ request()->fullUrlWithQuery(['when' => 'past', 'page' => null]) }}" @class(['active' => $filters['when'] === 'past'])>Past</a>
        <a href="{{ request()->fullUrlWithQuery(['when' => 'all', 'page' => null]) }}" @class(['active' => $filters['when'] === 'all'])>All</a>
    </div>
    <a href="{{ route('instructor.lessons.export', request()->except('page')) }}" class="btn btn-ghost" title="Download the lessons matching these filters"><x-icon name="download" :size="18" /> Export CSV</a>
    <a href="{{ route('instructor.lessons.create') }}" class="btn btn-primary"><x-icon name="plus" :size="18" /> New slot</a>
@endsection

@section('content')
<div class="stack">
    <form method="GET" class="card filter-bar">
        <input type="hidden" name="when" value="{{ $filters['when'] }}">
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Any status</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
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
            <label for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="field">
            <label for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary"><x-icon name="search" :size="17" /> Filter</button>
            <a href="{{ route('instructor.lessons.index') }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    <div class="row between">
        <span class="small text-2 bold">{{ $lessons->total() }} {{ Str::plural('lesson', $lessons->total()) }} found</span>
    </div>

    <div class="lesson-list">
        @forelse($lessons as $lesson)
            @include('instructor.partials.lesson-row', ['compact' => false])
        @empty
            <div class="card">
                <x-empty icon="search" title="No lessons match these filters">
                    Try a different period or status — or publish a new slot.
                    <x-slot:action><a href="{{ route('instructor.lessons.create') }}" class="btn btn-primary btn-sm mt-1"><x-icon name="plus" :size="16" /> New slot</a></x-slot:action>
                </x-empty>
            </div>
        @endforelse
    </div>
    {{ $lessons->links() }}
</div>
@endsection
