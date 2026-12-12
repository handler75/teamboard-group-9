@extends('layouts.app')

@section('title', 'Messages')
@section('breadcrumb', 'Messages')
@section('eyebrow', 'Team communication')
@section('heading', 'Messages')
@section('description', 'Thoughtful conversations, right here in your workspace.')

@section('content')
    <div class="chat-layout chat-layout-start">
        <aside class="chat-inbox surface-panel" aria-label="Your conversations">
            <div class="chat-inbox-heading">
                <div>
                    <p class="page-eyebrow mb-1">Inbox</p>
                    <h2>Your conversations</h2>
                </div>
                <span class="chat-inbox-total">{{ $conversations->count() }}</span>
            </div>
            @include('chat.partials.conversation-list', ['currentConversation' => null])
        </aside>

        <section class="chat-start-panel surface-panel" aria-labelledby="chat-start-heading">
            <div class="chat-welcome">
                <div class="chat-illustration" aria-hidden="true">
                    <span class="chat-illustration-bubble chat-illustration-bubble-blue">Hi</span>
                    <span class="chat-illustration-bubble chat-illustration-bubble-teal">Team</span>
                    <span class="chat-illustration-dot"></span>
                </div>
                <p class="page-eyebrow mb-1">A little closer, every day</p>
                <h2 id="chat-start-heading">Good work starts with a conversation.</h2>
                <p>Ask a quick question, share an idea, or bring a few teammates together.</p>
            </div>

            <div class="chat-start-forms">
                <form class="chat-create-form" method="POST" action="{{ route('chat.direct') }}">
                    @csrf
                    <span class="chat-form-icon chat-form-icon-blue" aria-hidden="true">↗</span>
                    <div class="chat-form-copy">
                        <h3>Send a direct message</h3>
                        <p>Pick a colleague to open a private conversation.</p>
                    </div>
                    <label class="visually-hidden" for="recipient-id">Choose a colleague</label>
                    <select class="form-select" id="recipient-id" name="recipient_id" required>
                        <option value="">Choose a colleague</option>
                        @foreach ($people as $person)
                            <option value="{{ $person->id }}" @selected((string) old('recipient_id') === (string) $person->id)>
                                {{ $person->name }} · {{ $person->job_title ?: $person->department?->name ?: 'TeamBoard colleague' }}
                            </option>
                        @endforeach
                    </select>
                    @error('recipient_id')<span class="chat-form-error">{{ $message }}</span>@enderror
                    <button class="btn btn-primary" type="submit">Open conversation</button>
                </form>

                <form class="chat-create-form chat-create-form-group" method="POST" action="{{ route('chat.groups.store') }}">
                    @csrf
                    <span class="chat-form-icon chat-form-icon-violet" aria-hidden="true">+</span>
                    <div class="chat-form-copy">
                        <h3>Start a group chat</h3>
                        <p>Give the group a name and choose at least one colleague.</p>
                    </div>
                    <label class="form-label" for="group-name">Group name</label>
                    <input class="form-control" id="group-name" name="name" type="text" maxlength="80" value="{{ old('name') }}" placeholder="e.g. Product launch team" required>
                    @error('name')<span class="chat-form-error">{{ $message }}</span>@enderror
                    <label class="form-label mt-2" for="group-participants">Invite colleagues</label>
                    <select class="form-select chat-member-select" id="group-participants" name="participant_ids[]" multiple required>
                        @foreach ($people as $person)
                            <option value="{{ $person->id }}" @selected(collect(old('participant_ids', []))->contains((string) $person->id))>
                                {{ $person->name }}{{ $person->department?->name ? ' · '.$person->department->name : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('participant_ids')<span class="chat-form-error">{{ $message }}</span>@enderror
                    @error('participant_ids.*')<span class="chat-form-error">{{ $message }}</span>@enderror
                    <button class="btn btn-outline-primary" type="submit">Create group</button>
                </form>
            </div>
        </section>
    </div>
@endsection
