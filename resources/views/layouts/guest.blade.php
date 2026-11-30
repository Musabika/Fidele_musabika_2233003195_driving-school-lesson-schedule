<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <title>@yield('title') · {{ config('app.name') }}</title>
</head>
<body>
<div class="auth">
    <section class="auth-art">
        <span class="art-ball b1"></span>
        <span class="art-ball b3"></span>

        <a href="{{ route('home') }}" class="logo">
            <span class="blob"><x-icon name="steering" :size="22" /></span>
            <span>Drive<b>Schedule</b></span>
        </a>

        <div>
            <h2>@yield('art_title', 'Every lesson, perfectly on schedule.')</h2>
            <p>@yield('art_text', 'Instructors publish their availability, students book in seconds, and everyone tracks progress toward the driving test.')</p>
        </div>

        <div class="art-scene" aria-hidden="true">
            <span class="art-ball b2"></span>
            <div class="art-card c1">
                <span class="blob blob-sm tone-mint"><x-icon name="check" :size="16" :stroke="3" /></span>
                <div><strong>Lesson confirmed</strong><small>Parking · Tue 09:00</small></div>
            </div>
            <div class="art-card c2">
                <span class="blob blob-sm tone-peach"><x-icon name="star" :size="16" /></span>
                <div><strong>4.8 average rating</strong><small>Great progress this week</small></div>
            </div>
            <div class="art-card c3">
                <span class="blob blob-sm tone-sky"><x-icon name="clock" :size="16" /></span>
                <div><strong>12.5 hours driven</strong><small>63% of the way to test day</small></div>
            </div>
        </div>

        <div class="features">
            <div><span class="blob"><x-icon name="calendar-check" :size="17" /></span> Real-time availability, no double bookings</div>
            <div><span class="blob"><x-icon name="shield" :size="17" /></span> Separate, secure areas for students & instructors</div>
        </div>
    </section>

    <main class="auth-panel">
        <div class="auth-card clay">
            @yield('content')
        </div>
    </main>
</div>
@include('partials.flash')
</body>
</html>
