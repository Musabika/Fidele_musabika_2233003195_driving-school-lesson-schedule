@extends('layouts.app')
@section('title', 'All lessons')
@section('subtitle', 'Every lesson slot in the school, from every instructor.')
@section('actions')
    <div class="segmented">
        <a href="{{ request()->fullUrlWithQuery(['sort' => null, 'page' => null]) }}" @class(['active' => ($filters['sort'] ?? '') !== 'oldest'])>Newest first</a>
        <a href="{{ request()->fullUrlWithQuery(['sort' => 'oldest', 'page' => null]) }}" @class(['active' => ($filters['sort'] ?? '') === 'oldest'])>Oldest first</a>
    </div>
    <a href="{{ route('admin.lessons.export', request()->except('page')) }}" class="btn btn-ghost" title="Download the lessons matching these filters"><x-icon name="download" :size="18" /> Export CSV</a>
@endsection

@section('content')
<div class="stack">
    <form method="GET" class="card filter-bar">
        <input type="hidden" name="sort" value="{{ $filters['sort'] ?? '' }}">
        @if(! empty($filters['student_id']))<input type="hidden" name="student_id" value="{{ $filters['student_id'] }}">@endif
        <div class="field" style="flex:2 1 220px">
            <label for="search">Search</label>
            <div class="input-icon">
                <x-icon name="search" :size="18" />
                <input id="search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Student, instructor or place">
            </div>
        </div>
        <div class="field">
            <label for="instructor_id">Instructor</label>
            <select id="instructor_id" name="instructor_id">
                <option value="">All instructors</option>
                @foreach($instructors as $id => $name)
                    <option value="{{ $id }}" @selected((string) ($filters['instructor_id'] ?? '') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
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
            <label for="payment">Payment</label>
            <select id="payment" name="payment">
                <option value="">Any</option>
                <option value="unpaid" @selected(($filters['payment'] ?? '') === 'unpaid')>Unpaid</option>
                <option value="paid" @selected(($filters['payment'] ?? '') === 'paid')>Paid</option>
            </select>
        </div>
        <div class="field">
            <label for="type">Type</label>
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
            <a href="{{ route('admin.lessons.index') }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    @if(! empty($filters['student_id']))
        <div class="callout tone-sky">
            <span class="blob tone-sky"><x-icon name="graduation" /></span>
            <div class="grow">Showing lessons for one student only.</div>
            <a href="{{ request()->fullUrlWithQuery(['student_id' => null]) }}" class="btn btn-ghost btn-sm">Show everyone</a>
        </div>
    @endif

    <span class="small text-2 bold">{{ $lessons->total() }} {{ Str::plural('lesson', $lessons->total()) }}</span>

    <div class="lesson-list">
        @forelse($lessons as $lesson)
            @include('admin.partials.lesson-row')
        @empty
            <div class="card"><x-empty icon="search" title="No lessons match these filters">Try a wider date range or a different status.</x-empty></div>
        @endforelse
    </div>
    {{ $lessons->links() }}
</div>
@endsection
