@extends('layouts.guest')
@section('title', 'Log in')

@section('content')
    <span class="blob blob-lg tone-violet" style="margin-bottom:1.1rem"><x-icon name="lock" :size="26" /></span>
    <h1>Welcome back</h1>
    <p class="sub">Log in to manage your driving lessons.</p>

    <form method="POST" action="{{ route('login') }}" class="form" novalidate>
        @csrf
        <x-field name="email" label="Email address">
            <div class="input-icon">
                <x-icon name="mail" :size="18" />
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       placeholder="you@example.com" @class(['is-invalid' => $errors->has('email')])>
            </div>
        </x-field>
        <x-field name="password" label="Password">
            <div class="input-icon">
                <x-icon name="lock" :size="18" />
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       placeholder="••••••••" @class(['is-invalid' => $errors->has('password')])>
            </div>
        </x-field>
        <label class="checkbox"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button type="submit" class="btn btn-primary btn-lg btn-block">Log in <x-icon name="arrow-right" :size="18" /></button>
    </form>

    <p class="auth-switch">New to {{ config('app.name') }}? <a href="{{ route('register') }}">Create an account</a></p>

    @if(app()->isLocal())
        <div class="demo-box clay-inset">
            <strong>Demo accounts</strong> (password <code>password</code>)<br>
            Instructor: <code>instructor@school.test</code><br>
            Student: <code>student@school.test</code><br>
            Admin: <code>admin@school.test</code>
        </div>
    @endif
@endsection
