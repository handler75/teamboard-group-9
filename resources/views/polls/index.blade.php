@extends('layouts.app')

@section('title', 'Employee polls')
@section('breadcrumb', 'Employee polls')
@section('eyebrow', 'Have your say')
@section('heading', 'Employee polls')
@section('description', 'Share your perspective on workplace decisions.')
@section('page_actions')
    @can('manage-polls')
        <a class="btn btn-primary" href="{{ route('admin.polls.create') }}">Create poll</a>
    @endcan
@endsection

@section('content')
    <div class="section-heading poll-section-heading">
        <div>
            <h2 class="section-title">Your voice matters</h2>
            <p class="poll-section-description">Review each question and cast one response before it closes.</p>
        </div>
        <span class="poll-total-count">{{ $polls->total() }} {{ Str::plural('poll', $polls->total()) }}</span>
    </div>

    <section class="poll-list" aria-label="Employee polls">
        @forelse ($polls as $poll)
            @php($isClosed = $poll->ends_at?->isPast() ?? false)
            <article class="surface-panel poll-card">
                <div class="poll-card-topline">
                    <span class="poll-status-pill {{ $isClosed ? 'poll-status-closed' : 'poll-status-open' }}">
                        <span class="poll-status-dot" aria-hidden="true"></span>
                        {{ $isClosed ? 'Poll closed' : 'Open for voting' }}
                    </span>
                    <span class="poll-card-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false">
                            <path d="M5 4h14v16H5z"/>
                            <path d="M8 8h8M8 12h5M8 16h3"/>
                        </svg>
                    </span>
                </div>

                <div class="poll-card-copy">
                    <h3><a href="{{ route('polls.show', $poll) }}">{{ $poll->title }}</a></h3>
                    <p>{{ $poll->description ?: 'Share your perspective in this short employee poll.' }}</p>
                </div>

                <div class="poll-card-details">
                    <div>
                        <small>Responses</small>
                        <strong>{{ $poll->votes_count }} {{ Str::plural('vote', $poll->votes_count) }}</strong>
                    </div>
                    <div>
                        <small>{{ $isClosed ? 'Closed' : 'Closing' }}</small>
                        <strong>{{ $poll->ends_at?->format('d M Y') ?: 'No closing date' }}</strong>
                    </div>
                </div>

                <footer class="poll-card-footer">
                    <span>Posted by {{ $poll->creator?->name ?: 'TeamBoard' }}</span>
                    <a class="poll-card-link" href="{{ route('polls.show', $poll) }}">
                        View poll
                        <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M4 10h11M10 5l5 5-5 5"/></svg>
                    </a>
                </footer>
            </article>
        @empty
            <div class="empty-state surface-panel poll-empty-state">
                <span class="empty-state-mark" aria-hidden="true">P</span>
                <h2 class="h6">No polls are available</h2>
                <p class="text-secondary mb-0">Published employee polls will appear here when they're ready for your input.</p>
            </div>
        @endforelse
    </section>

    @if ($polls->hasPages())
        <div class="surface-panel mt-3 p-3">{{ $polls->links() }}</div>
    @endif
@endsection
