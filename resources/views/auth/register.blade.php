@extends('layouts.guest')
@section('title', 'Create account')
@section('art_title', 'Start your journey behind the wheel.')
@section('art_text', 'Create a free account as a student to book lessons, or as an instructor to publish your availability.')

@section('content')
    <h1>Create your account</h1>
    <p class="sub">It takes less than a minute.</p>

    <form method="POST" action="{{ route('register') }}" class="form" novalidate>
        @csrf
        <div class="field">
            <span class="label">I am a…</span>
            <div class="tiles tiles-2">
                <label class="tile tone-violet">
                    <input type="radio" name="role" value="student" @checked(old('role', 'student') === 'student')>
                    <span class="tile-body">
                        <span class="blob blob-sm tone-violet"><x-icon name="graduation" :size="18" /></span>
                        <span>Student<small>I want to book lessons</small></span>
                    </span>
                </label>
                <label class="tile tone-mint">
                    <input type="radio" name="role" value="instructor" @checked(old('role') === 'instructor')>
                    <span class="tile-body">
                        <span class="blob blob-sm tone-mint"><x-icon name="steering" :size="18" /></span>
                        <span>Instructor<small>I teach driving</small></span>
                    </span>
                </label>
            </div>
            @error('role')<div class="error"><x-icon name="alert" :size="14" /> {{ $message }}</div>@enderror
        </div>

        <x-field name="name" label="Full name">
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="e.g. Eric Mugisha" @class(['is-invalid' => $errors->has('name')])>
        </x-field>
        <x-field name="email" label="Email address">
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="you@example.com" @class(['is-invalid' => $errors->has('email')])>
        </x-field>
        <div class="form-grid">
            <x-field name="phone" label="Phone" :optional="true">
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+250 7…">
            </x-field>
            <x-field name="license_number" label="Licence / permit no." hint="Required for instructors.">
                <input id="license_number" type="text" name="license_number" value="{{ old('license_number') }}" @class(['is-invalid' => $errors->has('license_number')])>
            </x-field>
        </div>
        <div class="form-grid">
            <x-field name="password" label="Password" hint="At least 8 characters.">
                <input id="password" type="password" name="password" required autocomplete="new-password" @class(['is-invalid' => $errors->has('password')])>
            </x-field>
            <x-field name="password_confirmation" label="Confirm password">
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </x-field>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">Create account <x-icon name="arrow-right" :size="18" /></button>
    </form>

    <p class="auth-switch">Already registered? <a href="{{ route('login') }}">Log in</a></p>
@endsection
