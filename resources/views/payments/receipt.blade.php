<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <title>Receipt {{ $lesson->receiptNumber() }} · {{ config('app.name') }}</title>
    <style>
        .receipt { max-width: 720px; margin: 28px auto; padding: 2.4rem; }
        .receipt-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; border-bottom: 2px dashed var(--slate-soft); padding-bottom: 1.4rem; }
        .receipt-meta { text-align: right; }
        .receipt-meta strong { display: block; font-size: 1.3rem; }
        .receipt-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.4rem; margin: 1.6rem 0; }
        .receipt-grid h3 { font-size: .72rem; letter-spacing: .1em; text-transform: uppercase; color: var(--ink-3); margin-bottom: .35rem; }
        .receipt-table { width: 100%; border-collapse: collapse; }
        .receipt-table th, .receipt-table td { text-align: left; padding: .75rem .4rem; border-bottom: 1px solid var(--slate-soft); }
        .receipt-table th { font-size: .72rem; letter-spacing: .1em; text-transform: uppercase; color: var(--ink-3); }
        .receipt-total { display: flex; justify-content: flex-end; gap: 2rem; align-items: baseline; margin-top: 1.2rem; font-size: 1.3rem; font-weight: 900; }
        .paid-stamp { display: inline-block; padding: .35rem 1rem; border: 3px solid var(--mint); color: var(--mint-deep); border-radius: 12px; font-weight: 900; letter-spacing: .15em; transform: rotate(-6deg); }
        .no-print { display: flex; justify-content: center; gap: .7rem; margin: 0 auto 30px; }
        @media print {
            body { background: #fff !important; }
            .receipt { box-shadow: none !important; margin: 0; max-width: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<article class="card receipt">
    <header class="receipt-head">
        <div class="logo" style="padding:0">
            <span class="blob tone-violet"><x-icon name="steering" :size="22" /></span>
            <span>Drive<b>Schedule</b></span>
        </div>
        <div class="receipt-meta">
            <span class="xs muted bold">RECEIPT</span>
            <strong>{{ $lesson->receiptNumber() }}</strong>
            <span class="small text-2">{{ $lesson->paid_at->format('d F Y, H:i') }}</span>
        </div>
    </header>

    <div class="receipt-grid">
        <div>
            <h3>Received from</h3>
            <div class="bold">{{ $lesson->student?->name }}</div>
            <div class="small text-2">{{ $lesson->student?->email }}</div>
            @if($lesson->student?->license_number)<div class="small text-2">Permit {{ $lesson->student->license_number }}</div>@endif
        </div>
        <div>
            <h3>Payment</h3>
            <div class="bold">{{ $lesson->payment_method?->label() }}</div>
            @if($lesson->payment_reference)<div class="small text-2">Reference {{ $lesson->payment_reference }}</div>@endif
            @if($lesson->paymentRecorder)<div class="small text-2">Recorded by {{ $lesson->paymentRecorder->name }}</div>@endif
        </div>
    </div>

    <table class="receipt-table">
        <thead><tr><th>Description</th><th>Date</th><th style="text-align:right">Amount</th></tr></thead>
        <tbody>
        <tr>
            <td><strong>Driving lesson — {{ $lesson->type->label() }}</strong><br><span class="small text-2">{{ $lesson->durationInMinutes() }} min with {{ $lesson->instructor->name }} · {{ $lesson->location }}</span></td>
            <td class="nowrap">{{ $lesson->starts_at->format('d M Y H:i') }}</td>
            <td class="nowrap" style="text-align:right">{{ number_format($lesson->price) }} {{ config('driving.currency') }}</td>
        </tr>
        </tbody>
    </table>

    <div class="receipt-total">
        <span class="paid-stamp">PAID</span>
        <span>Total {{ number_format($lesson->price) }} {{ config('driving.currency') }}</span>
    </div>

    <p class="xs muted bold mt-3" style="text-align:center">Thank you for learning with {{ config('app.name') }}. Keep this receipt for your records.</p>
</article>

<div class="no-print">
    <button type="button" class="btn btn-primary" onclick="window.print()"><x-icon name="download" :size="17" /> Print / save as PDF</button>
    <a href="{{ url()->previous() }}" class="btn btn-ghost">Back</a>
</div>
</body>
</html>
