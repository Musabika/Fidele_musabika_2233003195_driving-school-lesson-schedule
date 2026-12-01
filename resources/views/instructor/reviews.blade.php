@extends('layouts.app')
@section('title', 'My reviews')
@section('subtitle', 'What your students say after their lessons.')

@section('content')
<div class="stack">
    <section class="card">
        @include('partials.review-summary')
    </section>

    <div class="reviews-grid">
        @forelse($reviews as $review)
            @include('partials.review-card', ['showFullName' => true])
        @empty
            <div class="card" style="grid-column:1/-1">
                <x-empty icon="star" title="No reviews yet">Students can review you once you mark their lesson as completed.</x-empty>
            </div>
        @endforelse
    </div>
    {{ $reviews->links() }}
</div>
@endsection
