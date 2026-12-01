@php
    $events = collect([
        ['at' => $lesson->created_at, 'label' => 'Slot published', 'icon' => 'calendar-plus', 'tone' => 'sky'],
        ['at' => $lesson->booked_at, 'label' => 'Booking requested', 'icon' => 'inbox', 'tone' => 'peach'],
        ['at' => $lesson->confirmed_at, 'label' => 'Confirmed by instructor', 'icon' => 'check', 'tone' => 'mint'],
        ['at' => $lesson->reminder_sent_at, 'label' => 'Reminder sent', 'icon' => 'bell', 'tone' => 'sky'],
        ['at' => $lesson->completed_at, 'label' => 'Completed with feedback', 'icon' => 'award', 'tone' => 'violet'],
        ['at' => $lesson->cancelled_at, 'label' => 'Cancelled'.($lesson->canceller ? ' by '.$lesson->canceller->name : ''), 'icon' => 'x', 'tone' => 'pink'],
    ])->filter(fn ($e) => $e['at'])->sortBy('at');
@endphp
<ul class="history">
    @foreach($events as $event)
        <li>
            <span class="blob tone-{{ $event['tone'] }}"><x-icon :name="$event['icon']" :size="15" :stroke="2.6" /></span>
            <div><strong>{{ $event['label'] }}</strong><span class="xs muted bold">{{ $event['at']->format('d M Y, H:i') }}</span></div>
        </li>
    @endforeach
</ul>
