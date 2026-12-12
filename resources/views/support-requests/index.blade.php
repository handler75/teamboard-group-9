@extends('layouts.app')

@section('title', 'Support requests')
@section('breadcrumb', 'Support requests')
@section('eyebrow', 'Internal help desk')
@section('heading', 'Support requests')
@section('description', auth()->user()->can('manage-support') ? 'Triage incoming requests and keep employees informed.' : 'Submit and track your internal support requests.')
@section('page_actions')
    <a class="btn btn-primary responsive-icon-button" href="{{ route('support-requests.create') }}"
       aria-label="New support request" title="New support request">
        <x-ui-icon name="plus" />
        <span class="responsive-action-label">New request</span>
    </a>
@endsection

@section('content')
    @php($maxStatusCount = max((int) $statusCounts->max(), 1))
    <section class="surface-panel support-analytics-panel mb-4" aria-labelledby="support-overview-heading">
        <div class="surface-panel-header">
            <div>
                <p class="page-eyebrow mb-1">Request insights</p>
                <h2 id="support-overview-heading">Requests by status</h2>
            </div>
            @if (request()->filled('status'))
                <a class="link-action" href="{{ route('support-requests.index') }}">Clear status filter</a>
            @endif
        </div>
        <div class="support-status-chart">
            @foreach ($statusCounts as $status => $count)
                <a class="support-status-chart-item {{ request('status') === $status ? 'is-selected' : '' }}"
                   href="{{ route('support-requests.index', ['status' => $status]) }}"
                   @if (request('status') === $status) aria-current="page" @endif>
                    <span class="support-status-chart-label">
                        <span class="status-badge support-status-{{ str_replace('_', '-', $status) }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
                        <strong>{{ number_format($count) }}</strong>
                    </span>
                    <span class="support-chart-track" role="progressbar"
                          aria-label="{{ ucfirst(str_replace('_', ' ', $status)) }} requests"
                          aria-valuenow="{{ $count }}" aria-valuemin="0" aria-valuemax="{{ $maxStatusCount }}">
                        <span class="support-chart-bar support-chart-bar-{{ str_replace('_', '-', $status) }}"
                              style="width: {{ ($count / $maxStatusCount) * 100 }}%"></span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="surface-panel support-request-list" aria-labelledby="support-request-list-heading">
        <div class="surface-panel-header">
            <div>
                <h2 id="support-request-list-heading">@can('manage-support') Request queue @else My requests @endcan</h2>
                <p class="support-request-list-note">Track ownership, priority, and progress in one place.</p>
            </div>
            <span class="support-request-count">{{ $requests->total() }} {{ Str::plural('request', $requests->total()) }}</span>
        </div>
        @forelse ($requests as $supportRequest)
            <a class="support-request-row" href="{{ route('support-requests.show', $supportRequest) }}">
                <span class="support-request-main">
                    <span class="support-request-category support-category-{{ Str::slug($supportRequest->category) }}" aria-hidden="true">{{ Str::upper(Str::substr($supportRequest->category, 0, 2)) }}</span>
                    <span class="support-request-copy">
                        <span class="support-request-heading">
                            <strong>{{ $supportRequest->subject }}</strong>
                            <span class="support-request-reference">SR-{{ str_pad((string) $supportRequest->id, 5, '0', STR_PAD_LEFT) }}</span>
                        </span>
                        <span class="support-request-subtitle">
                            <span>{{ $supportRequest->requester->name }}</span>
                            <span>{{ $supportRequest->category }}</span>
                            <time datetime="{{ $supportRequest->created_at->toIso8601String() }}">{{ $supportRequest->created_at->format('d M Y') }}</time>
                        </span>
                    </span>
                </span>
                <span class="support-request-meta">
                    <span class="support-request-meta-item">
                        <small>Priority</small>
                        <span class="status-badge priority-{{ $supportRequest->priority }}">{{ ucfirst($supportRequest->priority) }}</span>
                    </span>
                    <span class="support-request-meta-item">
                        <small>Status</small>
                        <span class="status-badge support-status-{{ str_replace('_', '-', $supportRequest->status) }}">{{ ucfirst(str_replace('_', ' ', $supportRequest->status)) }}</span>
                    </span>
                    <span class="support-request-meta-item support-request-assignee">
                        <small>Assigned to</small>
                        <span>{{ $supportRequest->assignee?->name ?: 'Awaiting assignment' }}</span>
                    </span>
                </span>
                <span class="support-request-open" aria-hidden="true">View</span>
            </a>
        @empty
            <div class="empty-state"><h2 class="h6">No requests yet</h2><p class="text-secondary mb-3">Create a request when you need help from a colleague.</p><a class="btn btn-primary btn-sm" href="{{ route('support-requests.create') }}">Create a request</a></div>
        @endforelse
        @if ($requests->hasPages())
            <div class="p-3 border-top">{{ $requests->links() }}</div>
        @endif
    </section>
@endsection
