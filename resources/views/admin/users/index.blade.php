@extends('layouts.app')
@section('title', 'Users')
@section('subtitle', 'Create, edit and deactivate student, instructor and admin accounts.')
@section('actions')
    <a href="{{ route('admin.users.export', request()->except('page')) }}" class="btn btn-ghost" title="Download the accounts matching these filters"><x-icon name="download" :size="18" /> Export CSV</a>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="user-plus" :size="18" /> Add user</a>
@endsection

@section('content')
<div class="stack">
    <form method="GET" class="card filter-bar">
        <div class="field" style="flex:2 1 240px">
            <label for="search">Search</label>
            <div class="input-icon">
                <x-icon name="search" :size="18" />
                <input id="search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, email or phone">
            </div>
        </div>
        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="">All roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}s</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Any status</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Deactivated</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary"><x-icon name="search" :size="17" /> Filter</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    <span class="small text-2 bold">{{ $users->total() }} {{ Str::plural('account', $users->total()) }}</span>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Lessons</th><th>Last login</th><th></th></tr></thead>
            <tbody>
            @forelse($users as $user)
                <tr @class(['is-inactive' => ! $user->is_active])>
                    <td>
                        <a href="{{ route('admin.users.show', $user) }}" class="row" style="color:var(--ink);gap:.7rem">
                            <x-avatar :user="$user" :size="38" />
                            <span><span class="bold">{{ $user->name }}</span>@if($user->is(auth()->user())) <span class="xs muted">(you)</span>@endif<br><span class="small text-2" style="font-weight:600">{{ $user->email }}</span></span>
                        </a>
                    </td>
                    <td><span class="badge badge-{{ $user->role->color() }} no-dot">{{ $user->role->label() }}</span></td>
                    <td>
                        @if($user->is_active)
                            <span class="badge badge-green">Active</span>
                        @else
                            <span class="badge badge-gray">Deactivated</span>
                        @endif
                    </td>
                    <td class="bold">{{ $user->isInstructor() ? $user->teaching_count : ($user->isStudent() ? $user->booked_count : '—') }}</td>
                    <td class="small text-2 bold nowrap">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td>
                        <div class="row" style="justify-content:flex-end;gap:.4rem">
                            <a href="{{ route('admin.users.edit', $user) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $user->name }}"><x-icon name="pencil" :size="16" /></a>
                            <a href="{{ route('admin.users.show', $user) }}" class="icon-btn" title="View" aria-label="View {{ $user->name }}"><x-icon name="chevron-right" :size="18" /></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="search" title="No accounts match these filters" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
@endsection
