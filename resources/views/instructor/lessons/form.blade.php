@extends('layouts.app')
@php($editing = $lesson->exists)
@section('title', $editing ? 'Edit lesson slot' : 'New lesson slot')
@section('back', $editing ? route('instructor.lessons.show', $lesson) : route('instructor.lessons.index'))
@section('back_label', $editing ? 'Back to lesson' : 'All lessons')
@section('subtitle', $editing ? 'Only slots nobody has booked yet can be changed.' : 'Students will see this slot immediately and can request to book it.')

@section('content')
<form method="POST" action="{{ $editing ? route('instructor.lessons.update', $lesson) : route('instructor.lessons.store') }}" novalidate>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="grid grid-8-4">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2><span class="blob blob-sm tone-violet"><x-icon name="book" :size="17" /></span> Lesson type</h2></div>
                <div class="tiles">
                    @foreach(\App\Enums\LessonType::cases() as $type)
                        <label class="tile tone-{{ $type->color() }}">
                            <input type="radio" name="type" value="{{ $type->value }}" @checked(old('type', $lesson->type?->value ?? 'beginner') === $type->value)>
                            <span class="tile-body">
                                <span class="blob blob-sm tone-{{ $type->color() }}"><x-icon :name="$type->icon()" :size="17" /></span>
                                <span>{{ $type->label() }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('type')<div class="field"><div class="error"><x-icon name="alert" :size="14" /> {{ $message }}</div></div>@enderror
            </section>

            <section class="card form">
                <div class="card-head" style="margin:0"><h2><span class="blob blob-sm tone-sky"><x-icon name="clock" :size="17" /></span> Date & time</h2></div>
                <div class="form-grid">
                    <x-field name="starts_at" label="Starts at">
                        <input id="starts_at" type="datetime-local" name="starts_at" required
                               min="{{ now()->format('Y-m-d\TH:i') }}"
                               value="{{ old('starts_at', $lesson->starts_at?->format('Y-m-d\TH:i')) }}"
                               @class(['is-invalid' => $errors->has('starts_at')])>
                    </x-field>
                    @unless($editing)
                        <x-field name="repeat_weeks" label="Repeat weekly" hint="Same weekday and time for the following weeks.">
                            <select id="repeat_weeks" name="repeat_weeks">
                                <option value="0">Don't repeat</option>
                                @foreach(range(1, 12) as $w)
                                    <option value="{{ $w }}" @selected((int) old('repeat_weeks') === $w)>{{ $w }} more {{ Str::plural('week', $w) }}</option>
                                @endforeach
                            </select>
                        </x-field>
                    @endunless
                </div>
                <div class="field">
                    <span class="label">Duration</span>
                    <div class="segmented">
                        @foreach($durations as $minutes)
                            <label><input type="radio" name="duration_minutes" value="{{ $minutes }}" @checked((int) old('duration_minutes', $duration) === $minutes)><span>{{ $minutes }} min</span></label>
                        @endforeach
                    </div>
                    @error('duration_minutes')<div class="error"><x-icon name="alert" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </section>

            <section class="card form">
                <div class="card-head" style="margin:0"><h2><span class="blob blob-sm tone-peach"><x-icon name="map-pin" :size="17" /></span> Place, vehicle & price</h2></div>
                <x-field name="location" label="Meeting point">
                    <input id="location" type="text" name="location" required maxlength="255" placeholder="e.g. Main office, Kicukiro"
                           value="{{ old('location', $lesson->location) }}" @class(['is-invalid' => $errors->has('location')])>
                </x-field>
                <div class="form-grid">
                    <x-field name="vehicle" label="Vehicle" :optional="true">
                        <input id="vehicle" type="text" name="vehicle" maxlength="255" placeholder="e.g. Toyota Corolla (manual)" value="{{ old('vehicle', $lesson->vehicle) }}">
                    </x-field>
                    <x-field name="price" :label="'Price ('.config('driving.currency').')'">
                        <input id="price" type="number" name="price" min="0" step="500" value="{{ old('price', $lesson->price !== null ? (int) $lesson->price : 20000) }}">
                    </x-field>
                </div>
            </section>
        </div>

        <aside class="stack" style="align-content:start;position:sticky;top:20px;align-self:start">
            <section class="card">
                <span class="blob tone-violet"><x-icon name="sparkles" /></span>
                <h2 class="mt-2">{{ $editing ? 'Update slot' : 'Publish slot' }}</h2>
                <p class="small text-2 mt-1">The system checks your calendar and refuses any time that overlaps an existing lesson.</p>
                <div class="stack-sm mt-2">
                    <button type="submit" class="btn btn-primary btn-lg btn-block"><x-icon name="check" :size="18" :stroke="3" /> {{ $editing ? 'Save changes' : 'Publish slot' }}</button>
                    <a href="{{ $editing ? route('instructor.lessons.show', $lesson) : route('instructor.lessons.index') }}" class="btn btn-ghost btn-block">Cancel</a>
                    @unless($editing)
                        <a href="{{ route('instructor.lessons.bulk') }}" class="small bold" style="text-align:center"><x-icon name="repeat" :size="14" /> Publish many slots at once</a>
                    @endunless
                </div>
            </section>
            <section class="card">
                <h3 class="row"><x-icon name="info" :size="18" /> Good to know</h3>
                <ul class="small text-2" style="padding-left:1.1rem;margin:.7rem 0 0;display:grid;gap:.4rem">
                    <li>Students book, then you accept or decline.</li>
                    <li>Students can cancel up to {{ \App\Models\Lesson::STUDENT_CANCELLATION_HOURS }} h before the lesson.</li>
                    <li>Booked slots can no longer be edited.</li>
                </ul>
            </section>
        </aside>
    </div>
</form>
@endsection
