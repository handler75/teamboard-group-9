@extends('layouts.app')

@section('title', 'Search')
@section('breadcrumb', 'Search')
@section('eyebrow', 'Workspace')
@section('heading', 'Search TeamBoard')
@section('description', 'Find colleagues, teams, announcements, shared documents, and events.')

@section('content')
    <section class="surface-panel search-page-form" aria-label="Search the workspace">
        <form method="GET" action="{{ route('search.index') }}">
            <label class="visually-hidden" for="search-query">Search the workspace</label>
            <input class="form-control" id="search-query" name="q" type="search" value="{{ $term }}" maxlength="100" placeholder="Try a name, topic, or location" autofocus>
            <button class="btn btn-primary" type="submit">Search</button>
        </form>
    </section>

    @if ($term === '')
        <div class="empty-state surface-panel mt-4">
            <span class="empty-state-mark" aria-hidden="true">S</span>
            <h2 class="h6">Search your company workspace</h2>
            <p class="text-secondary mb-0">Results respect your access: employees only see published announcements and active colleagues.</p>
        </div>
    @else
        <p class="search-summary">Showing results for <strong>{{ $term }}</strong></p>
        @php($totalResults = collect($results)->sum(fn ($items) => $items->count()))
        @if ($totalResults === 0)
            <div class="empty-state surface-panel">
                <span class="empty-state-mark" aria-hidden="true">?</span>
                <h2 class="h6">No matching results</h2>
                <p class="text-secondary mb-0">Try another name, keyword, or phrase.</p>
            </div>
        @else
            <div class="search-result-groups">
                @foreach ($results as $type => $items)
                    @if ($items->isNotEmpty())
                        <section class="surface-panel search-result-group" aria-labelledby="search-{{ $type }}">
                            <div class="surface-panel-header">
                                <h2 id="search-{{ $type }}">{{ $resultLabels[$type] }}</h2>
                                <span class="text-secondary small">{{ $items->count() }} {{ Str::plural('result', $items->count()) }}</span>
                            </div>
                            <div class="search-result-list">
                                @foreach ($items as $item)
                                    @if ($type === 'employees')
                                        <a class="search-result-row" href="{{ route('employees.show', $item) }}">
                                            <span class="person-avatar person-avatar-small">{{ $item->initials() }}</span>
                                            <span><strong>{{ $item->name }} @if (! $item->is_active)<span class="status-badge status-inactive">Inactive</span>@endif</strong><small>{{ $item->job_title ?: 'Team member' }} · {{ $item->department?->name ?: 'No department' }}</small></span>
                                            <span class="search-result-arrow" aria-hidden="true">View</span>
                                        </a>
                                    @elseif ($type === 'departments')
                                        <a class="search-result-row" href="{{ route('departments.show', $item) }}">
                                            <span class="department-mark" aria-hidden="true">{{ mb_substr($item->name, 0, 1) }}</span>
                                            <span><strong>{{ $item->name }}</strong><small>{{ $item->employees_count }} {{ Str::plural('active employee', $item->employees_count) }}</small></span>
                                            <span class="search-result-arrow" aria-hidden="true">View</span>
                                        </a>
                                    @elseif ($type === 'announcements')
                                        <a class="search-result-row" href="{{ route('announcements.show', $item) }}">
                                            <span class="search-result-mark search-result-mark-blue" aria-hidden="true">A</span>
                                            <span><strong>{{ $item->title }}</strong><small>{{ $item->category }} · {{ $item->published_at?->format('d M Y') ?: 'Draft' }} · {{ Str::limit(strip_tags($item->content), 100) }}</small></span>
                                            <span class="search-result-arrow" aria-hidden="true">Read</span>
                                        </a>
                                    @elseif ($type === 'documents')
                                        <a class="search-result-row" href="{{ route('documents.download', $item) }}">
                                            <span class="file-type-mark file-type-{{ Str::slug($item->extension) }}">{{ strtoupper($item->extension) }}</span>
                                            <span><strong>{{ $item->title }}</strong><small>{{ $item->category }} · {{ $item->formattedSize() }} · Secure download</small></span>
                                            <span class="search-result-arrow" aria-hidden="true">Download</span>
                                        </a>
                                    @else
                                        <a class="search-result-row" href="{{ route('events.show', $item) }}">
                                            <span class="search-result-mark search-result-mark-teal" aria-hidden="true">E</span>
                                            <span><strong>{{ $item->title }}</strong><small>{{ $item->starts_at->format('d M Y · H:i') }} · {{ $item->location ?: $item->category }}</small></span>
                                            <span class="search-result-arrow" aria-hidden="true">View</span>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>
        @endif
    @endif
@endsection
