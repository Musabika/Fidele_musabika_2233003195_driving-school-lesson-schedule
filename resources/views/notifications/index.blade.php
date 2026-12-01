@extends('layouts.app')
@section('title', 'Notifications')
@section('subtitle', $unreadCount ? "You have {$unreadCount} unread ".Str::plural('notification', $unreadCount).'.' : 'You are all caught up.')
@section('actions')
    <div class="segmented">
        <a href="{{ route('notifications.index') }}" @class(['active' => $filter === 'all'])>All</a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" @class(['active' => $filter === 'unread'])>Unread @if($unreadCount)<span class="badge badge-red no-dot" style="padding:.1rem .45rem">{{ $unreadCount }}</span>@endif</a>
    </div>
    @if($unreadCount)
        <form method="POST" action="{{ route('notifications.read-all') }}" class="inline">
            @csrf
            <button type="submit" class="btn btn-primary"><x-icon name="check" :size="17" :stroke="3" /> Mark all as read</button>
        </form>
    @endif
    <form method="POST" action="{{ route('notifications.destroy-read') }}" class="inline">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-ghost" title="Delete notifications you have already read"><x-icon name="trash" :size="17" /> Clear read</button>
    </form>
@endsection

@section('content')
    <div class="lesson-list">
        @forelse($notifications as $notification)
            @php($data = $notification->data)
            <a href="{{ route('notifications.open', $notification->id) }}" class="lesson-row notification-row {{ $notification->read_at ? 'is-read' : 'is-unread' }}" style="color:inherit">
                <span class="blob tone-{{ $data['tone'] ?? 'violet' }}"><x-icon :name="$data['icon'] ?? 'bell'" :size="20" /></span>
                <div class="info">
                    <div class="title">
                        {{ $data['title'] ?? 'Notification' }}
                        @unless($notification->read_at)<span class="badge badge-blue">New</span>@endunless
                    </div>
                    <div class="small text-2" style="font-weight:600">{{ $data['message'] ?? '' }}</div>
                </div>
                <div class="side">
                    <span class="xs muted bold nowrap" title="{{ $notification->created_at->format('d M Y H:i') }}">{{ $notification->created_at->diffForHumans() }}</span>
                    <span class="icon-btn" aria-hidden="true"><x-icon name="chevron-right" :size="18" /></span>
                </div>
            </a>
        @empty
            <div class="card">
                <x-empty icon="bell" :title="$filter === 'unread' ? 'No unread notifications' : 'No notifications yet'">
                    Booking requests, confirmations, cancellations and feedback will appear here.
                </x-empty>
            </div>
        @endforelse
    </div>
    {{ $notifications->links() }}
@endsection
