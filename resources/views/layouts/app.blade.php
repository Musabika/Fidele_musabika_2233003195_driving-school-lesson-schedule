<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
</head>
{{-- If a form inside a modal failed validation, re-open that modal so the errors are visible. --}}
<body @if($errors->any() && old('_modal')) data-reopen="{{ old('_modal') }}" @endif>
@php($user = auth()->user())
<input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true">

<div class="shell">
    <aside class="sidebar" aria-label="Main navigation">
        <a href="{{ route('dashboard') }}" class="logo">
            <span class="blob tone-violet"><x-icon name="steering" :size="22" /></span>
            <span>Drive<b>Schedule</b></span>
        </a>

        <div class="side-label">{{ $user->isAdmin() ? 'Administration' : ($user->isInstructor() ? 'Teaching' : 'Learning') }}</div>
        <nav class="side-nav">
            @if($user->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>
                    <x-icon name="dashboard" /> Overview
                </a>
                <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*') && ! request()->routeIs('admin.users.create')])>
                    <x-icon name="users" /> Users
                    @if($navCounts['inactive'])<span class="count" title="Deactivated accounts" style="background:var(--slate)">{{ $navCounts['inactive'] }}</span>@endif
                </a>
                <a href="{{ route('admin.users.create') }}" @class(['active' => request()->routeIs('admin.users.create')])>
                    <x-icon name="user-plus" /> Add user
                </a>
                <a href="{{ route('admin.lessons.index') }}" @class(['active' => request()->routeIs('admin.lessons.*')])>
                    <x-icon name="list" /> All lessons
                </a>
                <a href="{{ route('admin.activity.index') }}" @class(['active' => request()->routeIs('admin.activity.*')])>
                    <x-icon name="shield" /> Activity log
                </a>
            @elseif($user->isInstructor())
                <a href="{{ route('instructor.dashboard') }}" @class(['active' => request()->routeIs('instructor.dashboard')])>
                    <x-icon name="dashboard" /> Dashboard
                    @if($navCounts['pending'])<span class="count" title="Pending requests">{{ $navCounts['pending'] }}</span>@endif
                </a>
                <a href="{{ route('instructor.calendar') }}" @class(['active' => request()->routeIs('instructor.calendar')])>
                    <x-icon name="calendar" /> Calendar
                </a>
                <a href="{{ route('instructor.lessons.index') }}" @class(['active' => request()->routeIs('instructor.lessons.*') && ! request()->routeIs('instructor.lessons.create', 'instructor.lessons.bulk')])>
                    <x-icon name="list" /> All lessons
                </a>
                <a href="{{ route('instructor.lessons.create') }}" @class(['active' => request()->routeIs('instructor.lessons.create', 'instructor.lessons.bulk')])>
                    <x-icon name="calendar-plus" /> New slot
                </a>
                <a href="{{ route('instructor.students.index') }}" @class(['active' => request()->routeIs('instructor.students.*')])>
                    <x-icon name="users" /> Students
                </a>
                <a href="{{ route('instructor.reviews.index') }}" @class(['active' => request()->routeIs('instructor.reviews.*')])>
                    <x-icon name="star" /> Reviews
                </a>
            @else
                <a href="{{ route('student.dashboard') }}" @class(['active' => request()->routeIs('student.dashboard')])>
                    <x-icon name="dashboard" /> Dashboard
                </a>
                <a href="{{ route('student.book.index') }}" @class(['active' => request()->routeIs('student.book.*')])>
                    <x-icon name="calendar-plus" /> Book a lesson
                </a>
                <a href="{{ route('student.lessons.index') }}" @class(['active' => request()->routeIs('student.lessons.*')])>
                    <x-icon name="calendar-check" /> My lessons
                    @if($navCounts['upcoming'])<span class="count" title="Upcoming lessons">{{ $navCounts['upcoming'] }}</span>@endif
                </a>
                <a href="{{ route('student.payments') }}" @class(['active' => request()->routeIs('student.payments')])>
                    <x-icon name="wallet" /> Payments
                    @if($navCounts['unpaid'])<span class="count" title="Unpaid lessons" style="background:var(--peach)">{{ $navCounts['unpaid'] }}</span>@endif
                </a>
            @endif
        </nav>

        <div class="side-label">Account</div>
        <nav class="side-nav">
            <a href="{{ route('notifications.index') }}" @class(['active' => request()->routeIs('notifications.*')])>
                <x-icon name="bell" /> Notifications
                @if($navCounts['notifications'])<span class="count" title="Unread notifications">{{ $navCounts['notifications'] > 99 ? '99+' : $navCounts['notifications'] }}</span>@endif
            </a>
            <a href="{{ route('profile.edit') }}" @class(['active' => request()->routeIs('profile.*')])>
                <x-icon name="settings" /> Profile & security
            </a>
        </nav>

        <div class="side-promo" style="margin-top:auto">
            @if($user->isAdmin())
                <strong>Grow the team</strong>
                <p>Create instructor accounts and keep everyone's details up to date.</p>
                <a href="{{ route('admin.users.create', ['role' => 'instructor']) }}" class="btn btn-ghost btn-sm"><x-icon name="user-plus" :size="16" /> Add instructor</a>
            @elseif($user->isInstructor())
                <strong>Open more slots</strong>
                <p>Repeat a slot weekly to fill your calendar in seconds.</p>
                <a href="{{ route('instructor.lessons.create') }}" class="btn btn-ghost btn-sm"><x-icon name="plus" :size="16" /> New slot</a>
            @else
                <strong>Ready for the road?</strong>
                <p>Book your next lesson while slots are still open.</p>
                <a href="{{ route('student.book.index') }}" class="btn btn-ghost btn-sm"><x-icon name="calendar-plus" :size="16" /> Find a slot</a>
            @endif
        </div>

        <div class="side-user clay-inset">
            <x-avatar :user="$user" :size="40" />
            <div class="grow">
                <div class="name">{{ $user->name }}</div>
                <div class="xs muted bold">{{ $user->role->label() }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="icon-btn" title="Log out" aria-label="Log out"><x-icon name="logout" :size="18" /></button>
            </form>
        </div>
    </aside>
    <label for="nav-toggle" class="scrim" aria-hidden="true"></label>

    <div class="main">
        <header class="mobile-bar clay">
            <a href="{{ route('dashboard') }}" class="logo">
                <span class="blob tone-violet"><x-icon name="steering" :size="18" /></span>
                <span>Drive<b>Schedule</b></span>
            </a>
            <label for="nav-toggle" class="icon-btn" aria-label="Open menu"><x-icon name="menu" /></label>
        </header>

        <header class="page-header">
            <div>
                @hasSection('back')
                    <a href="@yield('back')" class="back-link"><x-icon name="arrow-left" :size="15" /> @yield('back_label', 'Back')</a>
                @endif
                @hasSection('eyebrow')<div class="eyebrow">@yield('eyebrow')</div>@endif
                <h1>@yield('heading', View::getSection('title'))</h1>
                @hasSection('subtitle')<p>@yield('subtitle')</p>@endif
            </div>
            @hasSection('actions')<div class="page-actions">@yield('actions')</div>@endif
        </header>

        @yield('content')

        <footer class="app-footer">&copy; {{ date('Y') }} {{ config('app.name') }} · Driving school lesson scheduling</footer>
    </div>
</div>

@include('partials.flash')
</body>
</html>
