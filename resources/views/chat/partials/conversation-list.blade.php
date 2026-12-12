<div class="chat-conversation-list">
    @forelse ($conversations as $conversation)
        @php
            $otherParticipant = $conversation->type === 'direct'
                ? $conversation->participants->firstWhere('id', '!=', auth()->id())
                : null;
            $isCurrent = isset($currentConversation) && $currentConversation?->is($conversation);
        @endphp
        <a class="chat-conversation-link {{ $isCurrent ? 'is-current' : '' }}" href="{{ route('chat.show', $conversation) }}">
            @if ($otherParticipant)
                <x-user-avatar :user="$otherParticipant" size="small" />
            @else
                <span class="chat-group-mark" aria-hidden="true">{{ mb_substr($conversation->display_name, 0, 1) }}</span>
            @endif
            <span class="chat-conversation-copy">
                <strong>{{ $conversation->display_name }}</strong>
                <small>{{ $conversation->latestMessage?->body ? Str::limit($conversation->latestMessage->body, 42) : ($conversation->type === 'group' ? 'Group conversation' : 'Start a conversation') }}</small>
            </span>
            @if ($conversation->unread_messages_count > 0)
                <span class="chat-unread-count">{{ $conversation->unread_messages_count > 9 ? '9+' : $conversation->unread_messages_count }}</span>
            @endif
        </a>
    @empty
        <div class="chat-list-empty">
            <span class="chat-list-empty-mark" aria-hidden="true">M</span>
            <strong>No conversations yet</strong>
            <span>Start a message with someone on your team.</span>
        </div>
    @endforelse
</div>
