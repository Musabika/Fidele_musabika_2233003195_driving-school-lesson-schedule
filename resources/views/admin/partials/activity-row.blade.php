@php([$groupLabel, $icon, $tone] = $entry->style())
<article class="lesson-row">
    <span class="blob tone-{{ $tone }}" title="{{ $groupLabel }}"><x-icon :name="$icon" :size="19" /></span>
    <div class="info">
        <div class="title" style="font-weight:700">{{ $entry->description }}</div>
        <div class="meta">
            <span><x-icon name="user" :size="14" /> {{ $entry->user?->name ?? 'System' }}</span>
            <span><x-icon name="clock" :size="14" /> <span title="{{ $entry->created_at->format('d M Y H:i:s') }}">{{ $entry->created_at->diffForHumans() }}</span></span>
            @if($entry->ip_address)<span><x-icon name="map-pin" :size="14" /> {{ $entry->ip_address }}</span>@endif
            <span class="badge badge-gray no-dot" style="font-size:.68rem">{{ $entry->action }}</span>
        </div>
    </div>
    <div class="side">
        @if($entry->subject instanceof \App\Models\Lesson)
            <a href="{{ route('admin.lessons.show', $entry->subject) }}" class="icon-btn" title="Open lesson" aria-label="Open lesson"><x-icon name="calendar" :size="17" /></a>
        @elseif($entry->subject instanceof \App\Models\User)
            <a href="{{ route('admin.users.show', $entry->subject) }}" class="icon-btn" title="Open account" aria-label="Open account"><x-icon name="user" :size="17" /></a>
        @endif
    </div>
</article>
