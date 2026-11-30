<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <title>@yield('code') · {{ config('app.name') }}</title>
</head>
<body>
<main style="min-height:100vh;display:grid;place-items:center;padding:20px">
    <div class="card" style="max-width:480px;width:100%;text-align:center;padding:2.6rem 2rem;border-radius:var(--r-xl)">
        <span class="blob blob-lg tone-@yield('tone', 'violet')"><x-icon :name="View::getSection('icon', 'info')" :size="28" /></span>
        <div style="font-size:3.4rem;font-weight:900;line-height:1;margin-top:1.1rem;color:var(--slate-soft);text-shadow:2px 2px 0 #fff">@yield('code')</div>
        <h1 style="margin-top:.6rem">@yield('heading')</h1>
        <p class="text-2 mt-1">@yield('message')</p>
        <div class="row-wrap mt-3" style="justify-content:center">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-ghost"><x-icon name="arrow-left" :size="17" /> Go back</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="btn btn-primary">{{ auth()->check() ? 'My dashboard' : 'Home page' }}</a>
        </div>
    </div>
</main>
</body>
</html>
