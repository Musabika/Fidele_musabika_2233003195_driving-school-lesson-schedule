@extends('layouts.app')
@section('title', $instructor->name)
@section('back', route('student.book.index'))
@section('back_label', 'Book a lesson')
@section('subtitle', 'Driving instructor · '.$completedLessons.' '.Str::plural('lesson', $completedLessons).' taught')
@section('actions')
    <a href="{{ route('student.book.index', ['instructor_id' => $instructor->id]) }}" class="btn btn-primary"><x-icon name="calendar-plus" :size="18" /> See all open slots</a>
@endsection

@section('content')
<div class="stack">
    <div class="grid grid-5-7" style="grid-template-columns:minmax(0,4fr) minmax(0,8fr)">
        <section class="card profile-card">
            <x-avatar :user="$instructor" :size="92" />
            <h2>{{ $instructor->name }}</h2>
            <span class="badge badge-green no-dot">Instructor</span>
            @if($instructor->bio)<p class="quote small mt-1" style="text-align:left;width:100%">{{ $instructor->bio }}</p>@endif
            <div class="profile-list">
                <div><x-icon name="phone" :size="16" /><span>{{ $instructor->phone ?: 'No phone listed' }}</span></div>
                <div><x-icon name="id-card" :size="16" /><span>Licence {{ $instructor->license_number ?: '—' }}</span></div>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2><span class="blob blob-sm tone-lemon"><x-icon name="star" :size="17" /></span> What students say</h2></div>
            @include('partials.review-summary')
            <div class="reviews-grid mt-3">
                @forelse($reviews as $review)
                    @include('partials.review-card')
                @empty
                    <x-empty icon="star" title="No reviews yet" style="grid-column:1/-1">Be the first to review {{ strtok($instructor->name, ' ') }} after your lesson.</x-empty>
                @endforelse
            </div>
            {{ $reviews->links() }}
        </section>
    </div>

    <section>
        <div class="card-head"><h2>Next open slots with {{ strtok($instructor->name, ' ') }}</h2></div>
        <div class="grid grid-cards">
            @forelse($openSlots as $lesson)
                @include('student.partials.slot-card')
            @empty
                <div class="card" style="grid-column:1/-1"><x-empty icon="calendar" title="No open slots right now">Check back soon for new availability.</x-empty></div>
            @endforelse
        </div>
    </section>
</div>
@endsection
