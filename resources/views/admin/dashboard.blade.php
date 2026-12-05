@extends('layouts.app')
@section('title', 'School overview')
@section('eyebrow')<x-icon name="calendar" :size="14" /> {{ now()->format('l, d F Y') }}@endsection
@section('subtitle', 'Everything happening across the driving school at a glance.')
@section('actions')
    <a href="{{ route('admin.lessons.index') }}" class="btn btn-ghost"><x-icon name="list" :size="18" /> All lessons</a>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="user-plus" :size="18" /> Add user</a>
@endsection

@section('content')
@php
    $currency = config('driving.currency');
    $statusTone = ['available' => 'sky', 'pending' => 'peach', 'confirmed' => 'mint', 'completed' => 'slate', 'cancelled' => 'pink'];
    $totalLessons = max(array_sum($byStatus), 1);
    $maxSlots = max(1, $slotsPerDay->max(fn ($d) => $d['booked'] + $d['open']));
    $yMax = (int) (ceil($maxSlots / 4) * 4);
    $maxType = max(1, $types->max('total'));
@endphp
<div class="stack">
    <div class="stats">
        <x-stat :value="$overview['students']" label="Students" icon="graduation" tone="sky" />
        <x-stat :value="$overview['instructors']" label="Instructors" icon="steering" tone="mint" />
        <x-stat :value="$overview['pending_requests']" label="Requests awaiting instructors" icon="inbox" tone="peach" />
        <x-stat :value="number_format($overview['revenue_month'])" :suffix="$currency" label="Revenue this month (completed)" icon="wallet" tone="violet" />
    </div>

    @if($overview['inactive_users'])
        <div class="callout tone-slate">
            <span class="blob tone-slate"><x-icon name="lock" /></span>
            <div class="grow"><strong>{{ $overview['inactive_users'] }} deactivated {{ Str::plural('account', $overview['inactive_users']) }}.</strong> They cannot log in until reactivated.</div>
            <a href="{{ route('admin.users.index', ['status' => 'inactive']) }}" class="btn btn-ghost btn-sm">Review <x-icon name="arrow-right" :size="15" /></a>
        </div>
    @endif

    <div class="grid grid-8-4">
        {{-- Booked vs open slots, next 14 days --}}
        <section class="card">
            <div class="card-head" style="align-items:flex-start;flex-wrap:wrap">
                <div>
                    <h2>Lesson slots · next 14 days</h2>
                    <div class="row-wrap mt-1">
                        <span class="legend-item"><i class="c-booked"></i> Booked</span>
                        <span class="legend-item"><i class="c-open"></i> Open</span>
                    </div>
                </div>
                <div style="text-align:right">
                    <div class="kpi-inline" style="justify-content:flex-end"><strong>{{ $overview['utilisation'] ?? '—' }}{{ $overview['utilisation'] !== null ? '%' : '' }}</strong></div>
                    <div class="xs muted bold">of slots booked</div>
                </div>
            </div>

            <div class="chart" role="img" aria-label="Column chart of booked and open lesson slots per day for the next 14 days">
                <div class="chart-y" aria-hidden="true">
                    @foreach([0, 1, 2, 3, 4] as $i)<span>{{ (int) ($yMax / 4 * $i) }}</span>@endforeach
                </div>
                <div class="chart-plot" style="--n: {{ $slotsPerDay->count() }}">
                    @foreach($slotsPerDay as $day)
                        <div @class(['chart-col', 'weekend' => $day['date']->isWeekend()]) tabindex="0">
                            <div class="chart-bars">
                                @if($day['booked'])<span class="c-booked" style="height: {{ $day['booked'] / $yMax * 210 }}px"></span>@endif
                                @if($day['open'])<span class="c-open" style="height: {{ $day['open'] / $yMax * 210 }}px"></span>@endif
                            </div>
                            <div class="chart-tip" role="tooltip">
                                <strong>{{ $day['date']->format('D d M') }}</strong>
                                <i class="c-booked"></i>{{ $day['booked'] }} booked<br>
                                <i class="c-open"></i>{{ $day['open'] }} open
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="chart-x" style="--n: {{ $slotsPerDay->count() }}" aria-hidden="true">
                    @foreach($slotsPerDay as $day)
                        <span @class(['today' => $day['date']->isToday()])>{{ $day['date']->format('D') }}<br>{{ $day['date']->format('d') }}</span>
                    @endforeach
                </div>
            </div>
            <details class="data-table">
                <summary>Show as table</summary>
                <table>
                    <thead><tr><th>Date</th><th>Booked</th><th>Open</th></tr></thead>
                    <tbody>
                    @foreach($slotsPerDay as $day)
                        <tr><td>{{ $day['date']->format('D d M') }}</td><td>{{ $day['booked'] }}</td><td>{{ $day['open'] }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </details>
        </section>

        {{-- Lessons by status --}}
        <section class="card">
            <div class="card-head">
                <h2>Lessons by status</h2>
                <span class="badge badge-gray no-dot">{{ array_sum($byStatus) }} total</span>
            </div>
            <div class="status-split" aria-hidden="true">
                @foreach($byStatus as $status => $count)
                    @if($count)<span style="width: {{ $count / $totalLessons * 100 }}%; background: var(--{{ $statusTone[$status] }})" title="{{ ucfirst($status) }}: {{ $count }}"></span>@endif
                @endforeach
            </div>
            <div class="status-list">
                @foreach(\App\Enums\LessonStatus::cases() as $status)
                    <div>
                        <span class="badge badge-{{ $status->color() }}">{{ $status->label() }}</span>
                        <a href="{{ route('admin.lessons.index', ['status' => $status->value]) }}" style="color:var(--ink)">{{ $byStatus[$status->value] }}</a>
                    </div>
                @endforeach
            </div>
            <div class="clay-inset mt-2" style="padding:.9rem 1rem">
                <div class="row between"><span class="small text-2 bold">Completed this month</span><strong>{{ $overview['completed_month'] }}</strong></div>
                <div class="row between mt-1"><span class="small text-2 bold">New accounts this month</span><strong>{{ $overview['new_users_month'] }}</strong></div>
                <div class="row between mt-1"><span class="small text-2 bold">Collected this month</span><strong>{{ number_format($overview['collected_month']) }} {{ $currency }}</strong></div>
                <div class="row between mt-1">
                    <a href="{{ route('admin.lessons.index', ['payment' => 'unpaid']) }}" class="small bold" style="color:var(--peach-deep)">Outstanding ({{ $overview['outstanding_count'] }})</a>
                    <strong style="color:var(--peach-deep)">{{ number_format($overview['outstanding_amount']) }} {{ $currency }}</strong>
                </div>
            </div>
        </section>
    </div>

    <div class="grid grid-7-5">
        {{-- Instructor leaderboard --}}
        <section class="card">
            <div class="card-head">
                <h2><span class="blob blob-sm tone-mint"><x-icon name="award" :size="17" /></span> Instructors</h2>
                <a href="{{ route('admin.users.index', ['role' => 'instructor']) }}" class="link">Manage <x-icon name="arrow-right" :size="14" /></a>
            </div>
            <div class="table-wrap">
                <table class="table leaderboard">
                    <thead><tr><th>Instructor</th><th>Done</th><th>Upcoming</th><th>Open</th><th>Reviews</th></tr></thead>
                    <tbody>
                    @forelse($instructors as $instructor)
                        <tr @class(['is-inactive' => ! $instructor->is_active])>
                            <td>
                                <a href="{{ route('admin.users.show', $instructor) }}" class="row" style="color:var(--ink);gap:.6rem">
                                    <x-avatar :user="$instructor" :size="34" /> <span>{{ $instructor->name }}</span>
                                </a>
                            </td>
                            <td class="bold">{{ $instructor->completed_count }}</td>
                            <td class="bold">{{ $instructor->upcoming_count }}</td>
                            <td class="bold">{{ $instructor->open_count }}</td>
                            <td>@if($instructor->average_rating)<span class="row" style="gap:.3rem"><x-icon name="star" :size="14" :stroke="0" style="fill:var(--lemon)" /> <b>{{ number_format($instructor->average_rating, 1) }}</b> <span class="xs muted">({{ $instructor->reviews_count }})</span></span>@else<span class="muted">—</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="steering" title="No instructors yet" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Popular lesson types --}}
        <section class="card">
            <div class="card-head"><h2><span class="blob blob-sm tone-violet"><x-icon name="book" :size="17" /></span> Most booked lesson types</h2></div>
            <div class="hbars">
                @foreach($types as $row)
                    <div class="hbar">
                        <span class="name"><span class="blob blob-sm tone-{{ $row['type']->color() }}" style="width:26px;height:26px;border-radius:9px"><x-icon :name="$row['type']->icon()" :size="13" /></span><span>{{ $row['type']->label() }}</span></span>
                        <span class="track"><span class="fill" style="width: {{ $row['total'] / $maxType * 100 }}%"></span></span>
                        <span class="num">{{ $row['total'] }}</span>
                    </div>
                @endforeach
            </div>
            <p class="xs muted bold mt-2">Counts booked, confirmed and completed lessons.</p>
        </section>
    </div>

    {{-- Recent activity --}}
    <section class="card">
        <div class="card-head">
            <h2><span class="blob blob-sm tone-peach"><x-icon name="clock" :size="17" /></span> Recent activity</h2>
            <a href="{{ route('admin.lessons.index') }}" class="link">All lessons <x-icon name="arrow-right" :size="14" /></a>
        </div>
        <div class="lesson-list">
            @forelse($activity as $lesson)
                @include('admin.partials.lesson-row')
            @empty
                <x-empty icon="inbox" title="No bookings yet">Activity appears here as soon as students start booking.</x-empty>
            @endforelse
        </div>
    </section>
</div>
@endsection
