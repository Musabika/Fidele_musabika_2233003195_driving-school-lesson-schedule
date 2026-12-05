@extends('layouts.app')
@section('title', 'Payments')
@section('subtitle', 'What you owe for your lessons and the receipts for what you have paid.')

@section('content')
@php($currency = config('driving.currency'))
<div class="stack">
    <div class="stats">
        <x-stat :value="number_format($summary['due'])" :suffix="$currency" label="Amount due" icon="wallet" tone="peach" />
        <x-stat :value="$summary['unpaid_count']" label="Unpaid lessons" icon="hourglass" tone="lemon" />
        <x-stat :value="number_format($summary['paid'])" :suffix="$currency" label="Paid so far" icon="check-circle" tone="mint" />
    </div>

    <section class="card">
        <div class="card-head">
            <h2><span class="blob blob-sm tone-peach"><x-icon name="hourglass" :size="17" /></span> To pay</h2>
        </div>
        <div class="lesson-list">
            @forelse($unpaid as $lesson)
                <article class="lesson-row">
                    <x-date-tile :date="$lesson->starts_at" :tone="$lesson->type->color()" />
                    <div class="info">
                        <div class="title"><a href="{{ route('student.lessons.show', $lesson) }}">{{ $lesson->type->label() }}</a> <x-status :lesson="$lesson" /></div>
                        <div class="meta">
                            <span><x-icon name="clock" :size="14" /> {{ $lesson->starts_at->format('H:i') }}</span>
                            <span><x-icon name="user" :size="14" /> {{ $lesson->instructor->name }}</span>
                        </div>
                    </div>
                    <div class="side"><span class="price">{{ number_format($lesson->price) }}<small>{{ $currency }}</small></span></div>
                </article>
            @empty
                <x-empty icon="check-circle" title="Nothing to pay" tone="mint">All your booked lessons are paid.</x-empty>
            @endforelse
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h2><span class="blob blob-sm tone-mint"><x-icon name="book" :size="17" /></span> Receipts</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Receipt</th><th>Lesson</th><th>Paid on</th><th>Method</th><th>Amount</th><th></th></tr></thead>
                <tbody>
                @forelse($paid as $lesson)
                    <tr>
                        <td class="bold nowrap">{{ $lesson->receiptNumber() }}</td>
                        <td>{{ $lesson->type->label() }}<br><span class="xs muted bold">{{ $lesson->starts_at->format('d M Y H:i') }} · {{ $lesson->instructor->name }}</span></td>
                        <td class="nowrap">{{ $lesson->paid_at->format('d M Y') }}</td>
                        <td>{{ $lesson->payment_method?->label() }}</td>
                        <td class="bold nowrap">{{ number_format($lesson->price) }} {{ $currency }}</td>
                        <td><a href="{{ route('payments.receipt', $lesson) }}" class="btn btn-ghost btn-sm" target="_blank"><x-icon name="book" :size="15" /> View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="book" title="No receipts yet">Receipts appear here once a payment is recorded.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $paid->links() }}
    </section>
</div>
@endsection
