@extends('layouts.app')

@section('title', $displayName.' · Messages')
@section('breadcrumb', 'Messages')
@section('eyebrow', $conversation->type === 'group' ? 'Group conversation' : 'Direct message')
@section('heading', $displayName)
@section('description', $conversation->type === 'group' ? $conversation->participants->count().' people in this conversation' : 'A private conversation with your colleague.')

@section('content')
    <div class="chat-layout chat-layout-thread">
        <aside class="chat-inbox surface-panel" aria-label="Your conversations">
            <div class="chat-inbox-heading">
                <div>
                    <p class="page-eyebrow mb-1">Inbox</p>
                    <h2>Your conversations</h2>
                </div>
                <a class="chat-new-link" href="{{ route('chat.index') }}" aria-label="Start a conversation">+</a>
            </div>
            @include('chat.partials.conversation-list', ['currentConversation' => $conversation])
        </aside>

        <section
            class="chat-thread surface-panel"
            data-chat-thread
            data-poll-url="{{ route('chat.messages', $conversation) }}"
            data-last-message-id="{{ $messages->last()?->id ?? 0 }}"
            aria-label="Conversation with {{ $displayName }}"
        >
            <header class="chat-thread-header">
                @if ($conversation->type === 'direct')
                    @php($conversationPartner = $conversation->participants->firstWhere('id', '!=', auth()->id()))
                    @if ($conversationPartner)
                        <x-user-avatar :user="$conversationPartner" />
                    @endif
                @else
                    <span class="chat-group-mark chat-group-mark-large" aria-hidden="true">{{ mb_substr($displayName, 0, 1) }}</span>
                @endif
                <div class="chat-thread-heading">
                    <strong>{{ $displayName }}</strong>
                    @if ($conversation->type === 'direct' && $conversationPartner)
                        <span>{{ $conversationPartner->job_title ?: $conversationPartner->department?->name ?: 'TeamBoard colleague' }}</span>
                    @else
                        <span>{{ $conversation->participants->count() }} members · Group chat</span>
                    @endif
                </div>
                <span class="chat-live-status" data-chat-status role="status">Connecting…</span>
            </header>

            <div class="chat-thread-messages" data-chat-messages aria-live="polite" aria-relevant="additions text">
                @forelse ($messages as $message)
                    <article class="chat-message-row {{ $message->sender_id === auth()->id() ? 'is-mine' : '' }}">
                        <x-user-avatar :user="$message->sender" size="tiny" />
                        <div class="chat-message-bubble">
                            <div class="chat-message-meta">
                                @if ($message->sender_id !== auth()->id())
                                    <strong>{{ $message->sender->name }}</strong>
                                @endif
                                <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('H:i') }}</time>
                            </div>
                            <p>{{ $message->body }}</p>
                        </div>
                    </article>
                @empty
                    <div class="chat-thread-empty" data-chat-empty>
                        <span class="chat-empty-mark" aria-hidden="true">✦</span>
                        <strong>This is the start of something good.</strong>
                        <span>Send the first message to get the conversation going.</span>
                    </div>
                @endforelse
            </div>

            <form class="chat-composer" method="POST" action="{{ route('chat.messages.store', $conversation) }}">
                @csrf
                <label class="visually-hidden" for="chat-message-body">Write a message</label>
                <textarea class="form-control" id="chat-message-body" name="body" rows="2" maxlength="2000" placeholder="Write a message…" required>{{ old('body') }}</textarea>
                @error('body')<span class="chat-form-error">{{ $message }}</span>@enderror
                <div class="chat-composer-footer">
                    <span>Messages are visible to conversation members only.</span>
                    <button class="btn btn-primary" type="submit">Send message <span aria-hidden="true">↗</span></button>
                </div>
            </form>
        </section>
    </div>
@endsection
