@extends('layouts.app')

@section('title', $poll->title)
@section('breadcrumb')
    <a href="{{ route('polls.index') }}">Employee polls</a>
    <span aria-hidden="true">/</span>
    {{ Str::limit($poll->title, 36) }}
@endsection
@section('eyebrow', 'Employee poll')
@section('heading', $poll->title)
@section('description', $poll->description ?: 'Choose the option that best represents your view.')

@section('content')
    @php($isClosed = $poll->ends_at?->isPast() ?? false)
    <div class="poll-detail-layout">
        <section class="surface-panel poll-detail-card" aria-labelledby="poll-response-heading">
            <div class="surface-panel-body">
                <div class="poll-detail-topline">
                    <span class="poll-status-pill {{ $isClosed ? 'poll-status-closed' : 'poll-status-open' }}">
                        <span class="poll-status-dot" aria-hidden="true"></span>
                        {{ $isClosed ? 'Poll closed' : 'Open for voting' }}
                    </span>
                    <span class="poll-anonymous-pill">{{ $poll->is_anonymous ? 'Anonymous responses' : 'Company poll' }}</span>
                </div>

                <h2 class="poll-response-heading" id="poll-response-heading">
                    @if ($userVote)
                        Your response
                    @elseif ($isClosed)
                        Voting is closed
                    @else
                        Choose your answer
                    @endif
                </h2>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif

                @if ($userVote)
                    <div class="poll-state-message poll-state-success" role="status">
                        <span class="poll-state-icon" aria-hidden="true">✓</span>
                        <div><strong>Thanks for taking part.</strong><span>Your response has been recorded.</span></div>
                    </div>
                @elseif ($isClosed)
                    <div class="poll-state-message" role="status">
                        <span class="poll-state-icon" aria-hidden="true">i</span>
                        <div><strong>This poll has ended.</strong><span>You can review the results below.</span></div>
                    </div>
                @else
                    <form method="POST" action="{{ route('polls.votes.store', $poll) }}">
                        @csrf
                        <fieldset class="poll-choice-fieldset">
                            <legend class="visually-hidden">Choose one answer</legend>
                            <div class="poll-choice-list">
                                @foreach ($poll->options as $option)
                                    <label class="poll-option">
                                        <input class="form-check-input" type="radio" name="poll_option_id" value="{{ $option->id }}" @required($loop->first)>
                                        <span class="poll-option-label">{{ $option->label }}</span>
                                        <span class="poll-option-selected" aria-hidden="true">Selected</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('poll_option_id')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                        </fieldset>
                        <div class="poll-submit-row">
                            <p>Your selection can only be submitted once.</p>
                            <button class="btn btn-primary" type="submit">Submit response</button>
                        </div>
                    </form>
                @endif

                @if ($resultsVisible)
                    <section class="poll-results" aria-labelledby="poll-results-heading">
                        <div class="poll-results-heading">
                            <div>
                                <h2 id="poll-results-heading">Results{{ $poll->is_anonymous ? ' (anonymous)' : '' }}</h2>
                                <p>{{ $poll->votes_count }} {{ Str::plural('response', $poll->votes_count) }}{{ $poll->is_anonymous ? ' · Anonymous' : '' }}</p>
                            </div>
                        </div>
                        @if ($poll->votes_count === 0)
                            <p class="poll-no-results">No responses have been submitted yet.</p>
                        @else
                            @foreach ($poll->options as $option)
                                @php($percent = (int) round($option->votes_count / $poll->votes_count * 100))
                                <div class="poll-result-row">
                                    <div class="poll-result-heading">
                                        <strong>{{ $option->label }}</strong>
                                        <span>{{ $option->votes_count }} · {{ $percent }}%</span>
                                    </div>
                                    <div class="progress" role="progressbar" aria-label="Results for {{ $option->label }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar" style="width: {{ $percent }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </section>
                @else
                    <p class="poll-privacy-note">Results will be available after you vote or when the poll closes.</p>
                @endif
            </div>
        </section>

        <aside class="surface-panel poll-info-card" aria-labelledby="poll-details-heading">
            <div class="surface-panel-header"><h2 id="poll-details-heading">Poll details</h2></div>
            <div class="surface-panel-body">
                <dl class="poll-info-list">
                    <div><dt>Status</dt><dd>{{ $isClosed ? 'Closed' : 'Open' }}</dd></div>
                    <div><dt>Responses</dt><dd>{{ $poll->votes_count }}</dd></div>
                    <div><dt>{{ $isClosed ? 'Closed' : 'Closes' }}</dt><dd>{{ $poll->ends_at?->format('d M Y · H:i') ?: 'No closing date' }}</dd></div>
                </dl>
                <div class="poll-info-creator">
                    @if ($poll->creator)
                        <x-user-avatar :user="$poll->creator" size="tiny" />
                    @endif
                    <span>Created by <strong>{{ $poll->creator?->name ?: 'TeamBoard' }}</strong></span>
                </div>
                <p class="poll-info-note">{{ $poll->is_anonymous ? 'Individual choices are not shown; only the total results are shared.' : 'Results are shown after you vote or once the poll has closed.' }}</p>
                <a class="link-action" href="{{ route('polls.index') }}">Back to all polls</a>
            </div>
        </aside>
    </div>
@endsection
