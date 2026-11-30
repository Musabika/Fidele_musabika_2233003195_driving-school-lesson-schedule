<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <title>{{ config('app.name') }} · Driving school lesson scheduling</title>
</head>
<body>
<div class="landing">
    <nav class="landing-nav clay">
        <a href="{{ route('home') }}" class="logo">
            <span class="blob tone-violet"><x-icon name="steering" :size="22" /></span>
            <span>Drive<b>Schedule</b></span>
        </a>
        <div class="row">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary">Open dashboard <x-icon name="arrow-right" :size="17" /></a>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost hide-sm">Log in</a>
                <a href="{{ route('register') }}" class="btn btn-primary">Get started</a>
            @endauth
        </div>
    </nav>

    <section class="landing-hero">
        <div>
            <div class="eyebrow"><x-icon name="sparkles" :size="15" /> Driving school scheduling, simplified</div>
            <h1>Book driving lessons <span>without the phone calls.</span></h1>
            <p class="lead">Instructors publish their open slots, students book the time that suits them, and every
                completed lesson comes with feedback that tracks progress toward test day.</p>
            <div class="row-wrap">
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg"><x-icon name="graduation" :size="19" /> I'm a student</a>
                <a href="{{ route('register') }}" class="btn btn-ghost btn-lg"><x-icon name="steering" :size="19" /> I'm an instructor</a>
            </div>
            <div class="trust">
                <div><strong>24/7</strong><span>online booking</span></div>
                <div><strong>0</strong><span>double bookings</span></div>
                <div><strong>1–5 ★</strong><span>feedback per lesson</span></div>
            </div>
        </div>

        <div class="hero-art" aria-hidden="true">
            <div class="panel"></div>
            <span class="art-ball b1" style="width:110px;height:110px"></span>
            <span class="art-ball b2"></span>
            <span class="art-ball b3"></span>
            <div class="art-card c1">
                <x-date-tile :date="now()->addDays(2)" tone="violet" />
                <div><strong>Parking & Manoeuvres</strong><small>09:00 – 10:00 · Remera</small><br><span class="badge badge-green" style="margin-top:.35rem">Confirmed</span></div>
            </div>
            <div class="art-card c2">
                <span class="blob tone-peach"><x-icon name="star" :size="20" /></span>
                <div><strong>“Great clutch control!”</strong><x-stars :rating="5" :size="13" /></div>
            </div>
            <div class="art-card c3">
                <div class="ring" style="--p:63;--size:84px"><div class="ring-inner"><strong style="font-size:1rem">63%</strong></div></div>
                <div><strong>12.5 of 20 hours</strong><small>Almost test ready</small></div>
            </div>
        </div>
    </section>

    <div class="section-title">
        <h2>Everything a driving school needs</h2>
        <p>Two dedicated workspaces — one for students, one for instructors.</p>
    </div>
    <section class="features-grid">
        <article class="feature clay">
            <span class="blob tone-violet"><x-icon name="calendar-plus" /></span>
            <h3>Smart availability</h3>
            <p>Publish single or weekly-repeating slots. Overlaps are detected automatically.</p>
        </article>
        <article class="feature clay">
            <span class="blob tone-mint"><x-icon name="zap" /></span>
            <h3>One-click booking</h3>
            <p>Students filter by instructor, lesson type and date, then book with a note.</p>
        </article>
        <article class="feature clay">
            <span class="blob tone-peach"><x-icon name="message" /></span>
            <h3>Feedback & ratings</h3>
            <p>Instructors record what went well and what to practise after each lesson.</p>
        </article>
        <article class="feature clay">
            <span class="blob tone-sky"><x-icon name="trending-up" /></span>
            <h3>Progress tracking</h3>
            <p>Hours driven, completed lessons and average rating — always up to date.</p>
        </article>
    </section>

    <div class="section-title">
        <h2>How it works</h2>
    </div>
    <section class="steps">
        <article class="step clay"><span class="num">1</span><span class="blob tone-violet"><x-icon name="calendar-plus" /></span><h3>Instructor opens slots</h3><p>Choose a date, duration, meeting point and vehicle.</p></article>
        <article class="step clay"><span class="num">2</span><span class="blob tone-mint"><x-icon name="calendar-check" /></span><h3>Student books</h3><p>The request appears instantly on the instructor's dashboard.</p></article>
        <article class="step clay"><span class="num">3</span><span class="blob tone-peach"><x-icon name="check-circle" /></span><h3>Confirm & drive</h3><p>The instructor confirms; both see it in their schedule.</p></article>
        <article class="step clay"><span class="num">4</span><span class="blob tone-pink"><x-icon name="award" /></span><h3>Feedback</h3><p>After the lesson, feedback and a rating are recorded.</p></article>
    </section>

    <section class="cta">
        <div>
            <h2>Ready to get on the road?</h2>
            <p>Create a free account in less than a minute.</p>
        </div>
        <a href="{{ route('register') }}" class="btn btn-ghost btn-lg">Create account <x-icon name="arrow-right" :size="18" /></a>
    </section>

    <footer class="app-footer">&copy; {{ date('Y') }} {{ config('app.name') }}</footer>
</div>
</body>
</html>
