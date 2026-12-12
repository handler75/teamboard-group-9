@extends('layouts.app')

@section('title', 'Notifications')
@section('breadcrumb', 'Notifications')
@section('eyebrow', 'Updates')
@section('heading', 'Notifications')
@section('description', 'Keep track of important announcements and activity in your workspace.')

@section('page_actions')
    @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            @method('PATCH')
            <button class="btn btn-outline-secondary" type="submit">Mark all as read</button>
        </form>
    @endif
@endsection

@section('content')
    <section class="surface-panel" aria-label="Notification history">
        @forelse ($notifications as $notification)
            <div class="history-notification {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                <span class="notification-dot" aria-hidden="true"></span>
                <div>
                    <strong>{{ data_get($notification->data, 'title', 'New TeamBoard update') }}</strong>
                    <p>{{ data_get($notification->data, 'category', 'Workspace update') }} · {{ $notification->created_at->format('d M Y, H:i') }}</p>
                </div>
                @if (! $notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        @method('PATCH')
                        <button class="link-action" type="submit">Read</button>
                    </form>
                @elseif (filled(data_get($notification->data, 'announcement_id')))
                    <a class="link-action" href="{{ route('announcements.show', data_get($notification->data, 'announcement_id')) }}">Open</a>
                @endif
            </div>
        @empty
            <div class="empty-state">
                <span class="empty-state-mark" aria-hidden="true">N</span>
                <h2 class="h6">No notifications yet</h2>
                <p class="text-secondary mb-0">Important updates will appear here.</p>
            </div>
        @endforelse
        @if ($notifications->hasPages())
            <div class="p-3 border-top">{{ $notifications->links() }}</div>
        @endif
    </section>
@endsection
