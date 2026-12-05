@extends('layouts.app')
@section('title', 'Reschedule lesson')
@section('back', route('student.lessons.show', $lesson))
@section('back_label', 'Back to lesson')
@section('subtitle', 'Pick another open slot with '.$lesson->instructor->name.'. Your current booking is released only when the move succeeds.')

@section('content')
<div class="stack">
    <section class="card">
        <div class="row" style="gap:1rem;flex-wrap:wrap">
            <x-date-tile :date="$lesson->starts_at" :tone="$lesson->type->color()" />
            <div class="grow">
                <div class="xs muted bold" style="text-transform:uppercase;letter-spacing:.08em">Current booking</div>
                <div class="bold" style="font-size:1.1rem">{{ $lesson->type->label() }} · {{ $lesson->starts_at->format('l d M, H:i') }}–{{ $lesson->ends_at->format('H:i') }}</div>
                <div class="small text-2">{{ $lesson->location }}</div>
            </div>
            <x-status :lesson="$lesson" />
        </div>
    </section>

    @forelse($optionsByDay as $day => $slots)
        <section>
            <h2 class="mt-1" style="margin-bottom:.8rem">{{ \Carbon\Carbon::parse($day)->format('l d F') }}</h2>
            <div class="lesson-list">
                @foreach($slots as $slot)
                    <article class="lesson-row">
                        <x-date-tile :date="$slot->starts_at" :tone="$slot->type->color()" />
                        <div class="info">
                            <div class="title">{{ $slot->starts_at->format('H:i') }}–{{ $slot->ends_at->format('H:i') }} <x-type-chip :type="$slot->type" /></div>
                            <div class="meta">
                                <span><x-icon name="map-pin" :size="14" /> {{ $slot->location }}</span>
                                @if($slot->vehicle)<span><x-icon name="car" :size="14" /> {{ $slot->vehicle }}</span>@endif
                                <span><x-icon name="wallet" :size="14" /> {{ number_format($slot->price) }} {{ config('driving.currency') }}</span>
                            </div>
                        </div>
                        <div class="side">
                            <button type="button" class="btn btn-primary btn-sm" data-open="move-{{ $slot->id }}"><x-icon name="repeat" :size="15" /> Move here</button>
                        </div>
                    </article>

                    <x-modal id="move-{{ $slot->id }}" title="Move your lesson?" icon="repeat" tone="sky">
                        <div class="clay-inset" style="padding:.9rem 1rem">
                            <div class="xs muted bold">FROM</div>
                            <div class="bold small">{{ $lesson->starts_at->format('l d M, H:i') }}</div>
                            <div class="xs muted bold mt-1">TO</div>
                            <div class="bold small">{{ $slot->starts_at->format('l d M, H:i') }} · {{ $slot->type->label() }}</div>
                        </div>
                        <p class="modal-text mt-1">The new time needs your instructor's confirmation again.</p>
                        <form method="POST" action="{{ route('student.lessons.reschedule.store', [$lesson, $slot]) }}" class="modal-actions">
                            @csrf
                            <button type="button" class="btn btn-ghost" data-close>Keep current time</button>
                            <button type="submit" class="btn btn-primary">Move lesson</button>
                        </form>
                    </x-modal>
                @endforeach
            </div>
        </section>
    @empty
        <div class="card">
            <x-empty icon="calendar" title="No other open slots with {{ $lesson->instructor->name }}">
                Check back later, or keep your current booking.
                <x-slot:action><a href="{{ route('student.instructors.show', $lesson->instructor) }}" class="btn btn-ghost btn-sm mt-1">View instructor</a></x-slot:action>
            </x-empty>
        </div>
    @endforelse
</div>
@endsection
