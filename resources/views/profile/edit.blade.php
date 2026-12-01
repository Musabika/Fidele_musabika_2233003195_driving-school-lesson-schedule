@extends('layouts.app')
@section('title', 'Profile & security')
@section('subtitle', 'Keep your contact details up to date so your '.($user->isInstructor() ? 'students' : 'instructor').' can reach you.')

@section('content')
<div class="grid grid-5-7" style="grid-template-columns:minmax(0,4fr) minmax(0,8fr)">
    <aside>
        <section class="card profile-card">
            <x-avatar :user="$user" :size="92" />
            <h2>{{ $user->name }}</h2>
            <span class="badge {{ $user->isInstructor() ? 'badge-green' : 'badge-blue' }} no-dot">{{ $user->role->label() }}</span>
            <div class="profile-list">
                <div><x-icon name="mail" :size="16" /><span>{{ $user->email }}</span></div>
                <div><x-icon name="phone" :size="16" /><span>{{ $user->phone ?: 'No phone yet' }}</span></div>
                <div><x-icon name="calendar" :size="16" /><span>Member since {{ $user->created_at->format('M Y') }}</span></div>
            </div>
        </section>

        @unless($user->isAdmin())
            <section class="card mt-3">
                <h2 class="row"><span class="blob blob-sm tone-sky"><x-icon name="calendar" :size="17" /></span> Calendar sync</h2>
                <p class="small text-2 mt-1">Subscribe to this private link in Google Calendar, Outlook or Apple Calendar and your lessons appear there automatically.</p>
                @if($user->calendar_token)
                    <div class="field mt-1">
                        <label for="calendar-url" class="sr-only">Calendar link</label>
                        <input id="calendar-url" type="text" readonly value="{{ route('calendar.feed', $user->calendar_token) }}" onclick="this.select()">
                        <div class="hint">Keep it private — anyone with this link can see your lesson times.</div>
                    </div>
                @endif
                <div class="row-wrap mt-2">
                    <form method="POST" action="{{ route('calendar.reset-token') }}" class="inline">
                        @csrf
                        <button type="submit" class="btn btn-sm {{ $user->calendar_token ? 'btn-ghost' : 'btn-primary' }}">
                            <x-icon name="repeat" :size="15" /> {{ $user->calendar_token ? 'Create new link' : 'Create calendar link' }}
                        </button>
                    </form>
                    <a href="{{ route('calendar.mine') }}" class="btn btn-ghost btn-sm"><x-icon name="download" :size="15" /> Download .ics</a>
                </div>
            </section>
        @endunless
    </aside>

    <form method="POST" action="{{ route('profile.update') }}" class="stack" novalidate>
        @csrf
        @method('PUT')
        <section class="card form">
            <div class="card-head" style="margin:0"><h2><span class="blob blob-sm tone-violet"><x-icon name="user" :size="17" /></span> Personal details</h2></div>
            <div class="form-grid">
                <x-field name="name" label="Full name">
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required @class(['is-invalid' => $errors->has('name')])>
                </x-field>
                <x-field name="email" label="Email address">
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required @class(['is-invalid' => $errors->has('email')])>
                </x-field>
                <x-field name="phone" label="Phone" :optional="true">
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}">
                </x-field>
                <x-field name="license_number" :label="$user->isInstructor() ? 'Instructor licence no.' : 'Learner permit no.'">
                    <input id="license_number" type="text" name="license_number" value="{{ old('license_number', $user->license_number) }}">
                </x-field>
            </div>
            @if($user->isInstructor())
                <x-field name="bio" label="About me" hint="Shown to students on their lesson page.">
                    <textarea id="bio" name="bio" placeholder="Years of experience, languages, teaching style…">{{ old('bio', $user->bio) }}</textarea>
                </x-field>
            @endif
        </section>

        <section class="card form">
            <div class="card-head" style="margin:0">
                <h2><span class="blob blob-sm tone-pink"><x-icon name="lock" :size="17" /></span> Change password</h2>
                <span class="xs muted bold">Leave empty to keep your current password</span>
            </div>
            <div class="form-grid">
                <x-field name="current_password" label="Current password">
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password" @class(['is-invalid' => $errors->has('current_password')])>
                </x-field>
                <x-field name="password" label="New password">
                    <input id="password" type="password" name="password" autocomplete="new-password" @class(['is-invalid' => $errors->has('password')])>
                </x-field>
                <x-field name="password_confirmation" label="Confirm new password">
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                </x-field>
            </div>
        </section>

        <div class="row" style="justify-content:flex-end">
            <button type="submit" class="btn btn-primary btn-lg"><x-icon name="check" :size="18" :stroke="3" /> Save changes</button>
        </div>
    </form>
</div>
@endsection
