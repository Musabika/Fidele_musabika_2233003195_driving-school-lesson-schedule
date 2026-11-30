@extends('layouts.app')
@php($editing = $user->exists)
@php($self = $editing && $user->is(auth()->user()))
@php($roleLocked = $editing && ($self || $user->teachingLessons()->exists() || $user->bookedLessons()->exists()))
@section('title', $editing ? 'Edit '.$user->name : 'Add user')
@section('back', $editing ? route('admin.users.show', $user) : route('admin.users.index'))
@section('back_label', $editing ? 'Back to profile' : 'Users')
@section('subtitle', $editing ? 'Update account details, role or access.' : 'Create an account for a student, instructor or another administrator.')

@section('content')
<form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" novalidate>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="grid grid-8-4">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2><span class="blob blob-sm tone-violet"><x-icon name="id-card" :size="17" /></span> Role</h2></div>
                @php($roleMeta = ['student' => ['graduation', 'sky', 'Books lessons'], 'instructor' => ['steering', 'mint', 'Publishes slots & teaches'], 'admin' => ['shield', 'peach', 'Manages the whole school']])
                @if($roleLocked)
                    <input type="hidden" name="role" value="{{ $user->role->value }}">
                    <div class="row">
                        <span class="badge badge-{{ $user->role->color() }} no-dot">{{ $user->role->label() }}</span>
                        <span class="small text-2 bold">{{ $self ? 'You cannot change your own role.' : 'Locked because this account already has lessons.' }}</span>
                    </div>
                @else
                    <div class="tiles" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
                        @foreach($roles as $role)
                            @php([$icon, $tone, $hint] = $roleMeta[$role->value])
                            <label class="tile tone-{{ $tone }}">
                                <input type="radio" name="role" value="{{ $role->value }}" @checked(old('role', $user->role?->value) === $role->value)>
                                <span class="tile-body">
                                    <span class="blob blob-sm tone-{{ $tone }}"><x-icon :name="$icon" :size="17" /></span>
                                    <span>{{ $role->label() }}<small>{{ $hint }}</small></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                @error('role')<div class="field"><div class="error"><x-icon name="alert" :size="14" /> {{ $message }}</div></div>@enderror
            </section>

            <section class="card form">
                <div class="card-head" style="margin:0"><h2><span class="blob blob-sm tone-sky"><x-icon name="user" :size="17" /></span> Details</h2></div>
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
                    <x-field name="license_number" label="Licence / permit no." hint="Required for instructors.">
                        <input id="license_number" type="text" name="license_number" value="{{ old('license_number', $user->license_number) }}" @class(['is-invalid' => $errors->has('license_number')])>
                    </x-field>
                </div>
                <x-field name="bio" label="Bio" :optional="true" hint="Shown to students for instructor accounts.">
                    <textarea id="bio" name="bio">{{ old('bio', $user->bio) }}</textarea>
                </x-field>
            </section>

            <section class="card form">
                <div class="card-head" style="margin:0">
                    <h2><span class="blob blob-sm tone-pink"><x-icon name="lock" :size="17" /></span> {{ $editing ? 'Reset password' : 'Password' }}</h2>
                    @if($editing)<span class="xs muted bold">Leave empty to keep the current password</span>@endif
                </div>
                <div class="form-grid">
                    <x-field name="password" :label="$editing ? 'New password' : 'Password'" hint="At least 8 characters.">
                        <input id="password" type="password" name="password" autocomplete="new-password" @class(['is-invalid' => $errors->has('password')])>
                    </x-field>
                    <x-field name="password_confirmation" label="Confirm password">
                        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                    </x-field>
                </div>
            </section>
        </div>

        <aside class="stack" style="align-content:start;position:sticky;top:20px;align-self:start">
            <section class="card">
                <h2>Access</h2>
                <div class="mt-2">
                    @if($self)
                        <input type="hidden" name="is_active" value="1">
                        <span class="badge badge-green">Active</span>
                        <p class="xs muted bold mt-1">You cannot deactivate your own account.</p>
                    @else
                        <label class="switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->exists ? $user->is_active : true))>
                            <span class="track"></span>
                            Account can log in
                        </label>
                        <p class="xs muted bold mt-1">Deactivated users keep their lesson history but cannot log in or use the API.</p>
                    @endif
                </div>
                <div class="stack-sm mt-3">
                    <button type="submit" class="btn btn-primary btn-lg btn-block"><x-icon name="check" :size="18" :stroke="3" /> {{ $editing ? 'Save changes' : 'Create account' }}</button>
                    <a href="{{ $editing ? route('admin.users.show', $user) : route('admin.users.index') }}" class="btn btn-ghost btn-block">Cancel</a>
                </div>
            </section>
        </aside>
    </div>
</form>
@endsection
