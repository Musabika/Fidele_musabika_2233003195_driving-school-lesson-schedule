@extends('layouts.app')
@section('title', 'Students')
@section('subtitle', 'Everyone who has booked a lesson with you.')
@section('actions')
    <form method="GET" class="row">
        <div class="field input-icon" style="min-width:250px">
            <x-icon name="search" :size="18" />
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name or email" aria-label="Search students">
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
@endsection

@section('content')
    <div class="grid grid-cards">
        @forelse($students as $student)
            <article class="card">
                <div class="row">
                    <x-avatar :user="$student" :size="52" />
                    <div class="grow">
                        <div class="bold" style="font-size:1.05rem">{{ $student->name }}</div>
                        <div class="small text-2" style="overflow:hidden;text-overflow:ellipsis">{{ $student->email }}</div>
                    </div>
                </div>
                <div class="grid mt-2" style="grid-template-columns:repeat(3,1fr);gap:.6rem;text-align:center">
                    <div class="clay-inset" style="padding:.7rem .3rem"><div class="bold" style="font-size:1.25rem">{{ $student->completed_count }}</div><div class="xs muted bold">Done</div></div>
                    <div class="clay-inset" style="padding:.7rem .3rem"><div class="bold" style="font-size:1.25rem">{{ $student->upcoming_count }}</div><div class="xs muted bold">Upcoming</div></div>
                    <div class="clay-inset" style="padding:.7rem .3rem"><div class="bold" style="font-size:1.25rem">{{ $student->average_rating ? number_format($student->average_rating, 1) : '—' }}</div><div class="xs muted bold">Rating</div></div>
                </div>
                <a href="{{ route('instructor.students.show', $student) }}" class="btn btn-ghost btn-block mt-2">View progress <x-icon name="arrow-right" :size="16" /></a>
            </article>
        @empty
            <div class="card" style="grid-column:1/-1">
                <x-empty icon="users" title="No students yet">Publish lesson slots so students can book you.</x-empty>
            </div>
        @endforelse
    </div>
    {{ $students->links() }}
@endsection
