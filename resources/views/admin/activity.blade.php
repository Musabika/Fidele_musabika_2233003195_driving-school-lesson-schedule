@extends('layouts.app')
@section('title', 'Activity log')
@section('subtitle', 'Who did what and when: sign-ins, lessons, payments, reviews and account changes.')
@section('actions')
    <a href="{{ route('admin.activity.export', request()->except('page')) }}" class="btn btn-ghost"><x-icon name="download" :size="18" /> Export CSV</a>
@endsection

@section('content')
<div class="stack">
    @if($failedToday >= 5)
        <div class="callout tone-pink">
            <span class="blob tone-pink"><x-icon name="alert" /></span>
            <div class="grow"><strong>{{ $failedToday }} failed sign-in attempts today.</strong> Check whether someone is guessing passwords.</div>
            <a href="{{ route('admin.activity.index', ['group' => 'auth', 'from' => today()->toDateString()]) }}" class="btn btn-ghost btn-sm">Review</a>
        </div>
    @endif

    <div class="segmented">
        <a href="{{ route('admin.activity.index', request()->except(['group', 'page'])) }}" @class(['active' => empty($filters['group'])])>All</a>
        @foreach($groups as $key => [$label, $icon])
            <a href="{{ route('admin.activity.index', ['group' => $key] + request()->except(['group', 'page'])) }}" @class(['active' => ($filters['group'] ?? '') === $key])><x-icon :name="$icon" :size="15" /> {{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" class="card filter-bar">
        @if(! empty($filters['group']))<input type="hidden" name="group" value="{{ $filters['group'] }}">@endif
        <div class="field" style="flex:2 1 220px">
            <label for="search">Search</label>
            <div class="input-icon">
                <x-icon name="search" :size="18" />
                <input id="search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, lesson, email or IP">
            </div>
        </div>
        <div class="field">
            <label for="user_id">Done by</label>
            <select id="user_id" name="user_id">
                <option value="">Anyone</option>
                @foreach($users as $id => $name)
                    <option value="{{ $id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $id)>{{ $name }}</option>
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
            <a href="{{ route('admin.activity.index') }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    <span class="small text-2 bold">{{ $entries->total() }} {{ Str::plural('entry', $entries->total()) }} · kept for 180 days</span>

    <div class="lesson-list">
        @forelse($entries as $entry)
            @include('admin.partials.activity-row')
        @empty
            <div class="card"><x-empty icon="shield" title="No activity matches these filters" /></div>
        @endforelse
    </div>
    {{ $entries->links() }}
</div>
@endsection
