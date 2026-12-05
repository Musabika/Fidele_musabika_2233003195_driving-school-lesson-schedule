@extends('layouts.app')
@section('title', 'Publish many slots')
@section('back', route('instructor.lessons.create'))
@section('back_label', 'Single slot')
@section('subtitle', 'Fill weeks of your calendar at once: pick the days and start times, we create every slot.')

@section('content')
@php($weekdayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'])
<form method="POST" action="{{ route('instructor.lessons.bulk.store') }}" id="bulk-form" novalidate>
    @csrf
    <div class="grid grid-8-4">
        <div class="stack">
            <section class="card form">
                <div class="card-head" style="margin:0"><h2><span class="blob blob-sm tone-sky"><x-icon name="calendar" :size="17" /></span> Period</h2></div>
                <div class="form-grid">
                    <x-field name="from" label="From">
                        <input id="from" type="date" name="from" min="{{ today()->toDateString() }}" value="{{ old('from', today()->addDay()->toDateString()) }}" @class(['is-invalid' => $errors->has('from')])>
                    </x-field>
                    <x-field name="to" label="To" hint="Up to {{ \App\Http\Requests\Lesson\BulkLessonRequest::MAX_DAYS / 7 }} weeks.">
                        <input id="to" type="date" name="to" min="{{ today()->toDateString() }}" value="{{ old('to', today()->addDays(14)->toDateString()) }}" @class(['is-invalid' => $errors->has('to')])>
                    </x-field>
                </div>
                <div class="field">
                    <span class="label">Days of the week</span>
                    <div class="segmented" style="display:flex">
                        @foreach($weekdayNames as $iso => $name)
                            <label><input type="checkbox" name="weekdays[]" value="{{ $iso }}" @checked(in_array($iso, array_map('intval', old('weekdays', [1, 2, 3, 4, 5])), true))><span>{{ $name }}</span></label>
                        @endforeach
                    </div>
                    @error('weekdays')<div class="error"><x-icon name="alert" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </section>

            <section class="card form">
                <div class="card-head" style="margin:0"><h2><span class="blob blob-sm tone-violet"><x-icon name="clock" :size="17" /></span> Start times & duration</h2></div>
                <div class="field">
                    <span class="label">Start times</span>
                    <div class="time-grid">
                        @foreach($times as $time)
                            <label class="time-chip"><input type="checkbox" name="times[]" value="{{ $time }}" @checked(in_array($time, old('times', ['08:00', '10:00', '14:00']), true))><span>{{ $time }}</span></label>
                        @endforeach
                    </div>
                    @error('times')<div class="error"><x-icon name="alert" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <span class="label">Duration</span>
                    <div class="segmented">
                        @foreach($durations as $minutes)
                            <label><input type="radio" name="duration_minutes" value="{{ $minutes }}" @checked((int) old('duration_minutes', 60) === $minutes)><span>{{ $minutes }} min</span></label>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="card form">
                <div class="card-head" style="margin:0"><h2><span class="blob blob-sm tone-peach"><x-icon name="book" :size="17" /></span> Lesson details</h2></div>
                <x-field name="type" label="Lesson type">
                    <select id="type" name="type">
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type', 'beginner') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field name="location" label="Meeting point">
                    <input id="location" type="text" name="location" required maxlength="255" value="{{ old('location') }}" placeholder="e.g. Main office, Kicukiro" @class(['is-invalid' => $errors->has('location')])>
                </x-field>
                <div class="form-grid">
                    <x-field name="vehicle" label="Vehicle" :optional="true">
                        <input id="vehicle" type="text" name="vehicle" maxlength="255" value="{{ old('vehicle') }}" placeholder="e.g. Toyota Corolla (manual)">
                    </x-field>
                    <x-field name="price" :label="'Price ('.config('driving.currency').')'">
                        <input id="price" type="number" name="price" min="0" step="500" value="{{ old('price', 20000) }}">
                    </x-field>
                </div>
            </section>
        </div>

        <aside class="stack" style="align-content:start;position:sticky;top:20px;align-self:start">
            <section class="card" style="text-align:center">
                <span class="blob blob-lg tone-violet"><x-icon name="calendar-plus" :size="26" /></span>
                <div class="mt-2" style="font-size:2.6rem;font-weight:900;line-height:1" id="slot-count">—</div>
                <div class="small text-2 bold">slots will be created</div>
                <p class="xs muted bold mt-1">Times that overlap your existing lessons or are already past are skipped automatically.</p>
                <button type="submit" class="btn btn-primary btn-lg btn-block mt-2"><x-icon name="check" :size="18" :stroke="3" /> Publish slots</button>
            </section>
        </aside>
    </div>
</form>

<script>
    // Live preview of how many slots the form will create (the server re-checks everything).
    (() => {
        const form = document.getElementById('bulk-form');
        const out = document.getElementById('slot-count');
        const max = {{ \App\Http\Requests\Lesson\BulkLessonRequest::MAX_SLOTS }};
        const update = () => {
            const from = new Date(form.from.value + 'T00:00');
            const to = new Date(form.to.value + 'T00:00');
            const days = [...form.querySelectorAll('[name="weekdays[]"]:checked')].map((i) => Number(i.value));
            const times = form.querySelectorAll('[name="times[]"]:checked').length;
            if (isNaN(from) || isNaN(to) || to < from) { out.textContent = '0'; return; }
            let count = 0;
            for (let d = new Date(from); d <= to; d.setDate(d.getDate() + 1)) {
                const iso = d.getDay() === 0 ? 7 : d.getDay();
                if (days.includes(iso)) count += times;
            }
            out.textContent = count;
            out.style.color = count > max ? 'var(--pink-deep)' : '';
        };
        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    })();
</script>
@endsection
