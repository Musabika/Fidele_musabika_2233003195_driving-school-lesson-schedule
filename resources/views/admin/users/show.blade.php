@extends('layouts.app')
@php($self = $user->is(auth()->user()))
@section('title', $user->name)
@section('back', route('admin.users.index'))
@section('back_label', 'Users')
@section('subtitle', $user->role->label().' account · created '.$user->created_at->format('d M Y'))
@section('actions')
    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-ghost"><x-icon name="pencil" :size="17" /> Edit</a>
    @can('toggleActive', $user)
        @if($user->is_active)
            <button type="button" class="btn btn-soft-pink" data-open="toggle-user"><x-icon name="lock" :size="17" /> Deactivate</button>
        @else
            <button type="button" class="btn btn-mint" data-open="toggle-user"><x-icon name="check" :size="17" :stroke="3" /> Reactivate</button>
        @endif
    @endcan
    @can('delete', $user)
        <button type="button" class="btn btn-soft-pink" data-open="delete-user"><x-icon name="trash" :size="17" /> Delete</button>
    @endcan
@endsection

@section('content')
<div class="stack">
    @unless($user->is_active)
        <div class="callout tone-slate">
            <span class="blob tone-slate"><x-icon name="lock" /></span>
            <div class="grow"><strong>This account is deactivated.</strong> {{ $user->name }} cannot log in or use the API.</div>
        </div>
    @endunless

    <div class="grid grid-5-7" style="grid-template-columns:minmax(0,4fr) minmax(0,8fr)">
        <section class="card profile-card">
            <x-avatar :user="$user" :size="88" />
            <h2>{{ $user->name }}@if($self) <span class="small muted">(you)</span>@endif</h2>
            <div class="row-wrap" style="justify-content:center">
                <span class="badge badge-{{ $user->role->color() }} no-dot">{{ $user->role->label() }}</span>
                @if($user->is_active)<span class="badge badge-green">Active</span>@else<span class="badge badge-gray">Deactivated</span>@endif
            </div>
            <div class="profile-list">
                <div><x-icon name="mail" :size="16" /><span>{{ $user->email }}</span></div>
                <div><x-icon name="phone" :size="16" /><span>{{ $user->phone ?: 'No phone' }}</span></div>
                <div><x-icon name="id-card" :size="16" /><span>{{ $user->license_number ?: 'No licence / permit no.' }}</span></div>
                <div><x-icon name="clock" :size="16" /><span>Last login {{ $user->last_login_at?->diffForHumans() ?? 'never' }}</span></div>
            </div>
            @if($user->bio)<p class="quote small mt-1" style="text-align:left;width:100%">{{ $user->bio }}</p>@endif
        </section>

        <div class="stack" style="align-content:start">
            @unless($user->isAdmin())
                <div class="stats" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
                    <x-stat :value="$stats['completed']" label="Completed lessons" icon="check-circle" tone="mint" />
                    <x-stat :value="$stats['upcoming']" label="Upcoming" icon="calendar" tone="sky" />
                    <x-stat :value="$stats['cancelled']" label="Cancelled" icon="x-circle" tone="pink" />
                    <x-stat :value="$stats['rating'] ? number_format($stats['rating'], 1) : '—'" :label="$user->isInstructor() ? 'Average student review' : 'Average skill rating'" icon="star" tone="lemon" />
                </div>
            @endunless

            <section class="card">
                <div class="card-head">
                    <h2>{{ $user->isInstructor() ? 'Lessons taught' : ($user->isStudent() ? 'Lessons booked' : 'Lessons') }}</h2>
                    @unless($user->isAdmin())
                        <a href="{{ route('admin.lessons.index', [$user->isInstructor() ? 'instructor_id' : 'student_id' => $user->id]) }}" class="link">Filter all lessons <x-icon name="arrow-right" :size="14" /></a>
                    @endunless
                </div>
                <div class="lesson-list">
                    @if($user->isAdmin())
                        <x-empty icon="shield" title="Administrator account">Administrators manage the school and don't take or teach lessons.</x-empty>
                    @else
                        @forelse($lessons as $lesson)
                            @include('admin.partials.lesson-row')
                        @empty
                            <x-empty icon="calendar" title="No lessons yet" />
                        @endforelse
                    @endif
                </div>
                @unless($user->isAdmin()){{ $lessons->links() }}@endunless
            </section>

            <section class="card">
                <div class="card-head">
                    <h2><span class="blob blob-sm tone-slate"><x-icon name="shield" :size="17" /></span> Recent activity</h2>
                    <a href="{{ route('admin.activity.index', ['user_id' => $user->id]) }}" class="link">Full log <x-icon name="arrow-right" :size="14" /></a>
                </div>
                <div class="lesson-list">
                    @forelse($activity as $entry)
                        @include('admin.partials.activity-row')
                    @empty
                        <x-empty icon="shield" title="No recorded activity yet" />
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>

@can('toggleActive', $user)
    <x-modal id="toggle-user" :title="$user->is_active ? 'Deactivate this account?' : 'Reactivate this account?'" :icon="$user->is_active ? 'lock' : 'check-circle'" :tone="$user->is_active ? 'pink' : 'mint'">
        <p class="modal-text">
            @if($user->is_active)
                {{ $user->name }} will be signed out everywhere and won't be able to log in. Their lesson history is kept.
                @if($user->isInstructor()) Their open slots are hidden from students. @endif
            @else
                {{ $user->name }} will be able to log in again.
            @endif
        </p>
        <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" class="modal-actions">
            @csrf @method('PATCH')
            <button type="button" class="btn btn-ghost" data-close>Cancel</button>
            <button type="submit" class="btn {{ $user->is_active ? 'btn-pink' : 'btn-mint' }}">{{ $user->is_active ? 'Deactivate' : 'Reactivate' }}</button>
        </form>
    </x-modal>
@endcan

@can('delete', $user)
    <x-modal id="delete-user" title="Delete this account?" icon="trash" tone="pink">
        <p class="modal-text">{{ $user->name }}'s account will be removed permanently. This cannot be undone.</p>
        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="modal-actions">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost" data-close>Cancel</button>
            <button type="submit" class="btn btn-pink">Delete account</button>
        </form>
    </x-modal>
@endcan
@endsection
