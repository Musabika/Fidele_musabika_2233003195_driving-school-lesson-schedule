<div class="facts">
    <div class="fact"><span class="blob tone-violet"><x-icon name="calendar" :size="18" /></span><div><div class="k">Date</div><div class="v">{{ $lesson->starts_at->format('l, d F Y') }}</div></div></div>
    <div class="fact"><span class="blob tone-sky"><x-icon name="clock" :size="18" /></span><div><div class="k">Time</div><div class="v">{{ $lesson->starts_at->format('H:i') }} – {{ $lesson->ends_at->format('H:i') }} <span class="muted small">({{ $lesson->durationInMinutes() }} min)</span></div></div></div>
    <div class="fact"><span class="blob tone-peach"><x-icon name="map-pin" :size="18" /></span><div><div class="k">Meeting point</div><div class="v">{{ $lesson->location }}</div></div></div>
    <div class="fact"><span class="blob tone-mint"><x-icon name="car" :size="18" /></span><div><div class="k">Vehicle</div><div class="v">{{ $lesson->vehicle ?: 'Not specified' }}</div></div></div>
    <div class="fact"><span class="blob tone-lemon"><x-icon name="wallet" :size="18" /></span><div><div class="k">Price</div><div class="v">{{ number_format($lesson->price) }} {{ config('driving.currency') }}</div></div></div>
</div>
