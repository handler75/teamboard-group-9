@extends('layouts.app')

@section('title', 'Activity log')
@section('breadcrumb', 'Activity log')
@section('eyebrow', 'Administration')
@section('heading', 'Activity log')
@section('description', 'Review important changes and activity across the workspace.')

@section('content')
    @php($maxCategoryCount = max(max($categoryCounts), 1))

    <section class="surface-panel activity-insights-panel mb-4" aria-labelledby="activity-overview-heading">
        <div class="surface-panel-header">
            <div>
                <p class="page-eyebrow mb-1">Workspace pulse</p>
                <h2 id="activity-overview-heading">Activity by area</h2>
            </div>
            <span class="activity-total-count">{{ number_format(array_sum($categoryCounts)) }} events</span>
        </div>
        <div class="activity-category-chart">
            @foreach ($categoryLabels as $category => $label)
                <div class="activity-category-item">
                    <div class="activity-category-label">
                        <span class="activity-category-dot activity-color-{{ $category }}" aria-hidden="true"></span>
                        <span>{{ $label }}</span>
                        <strong>{{ number_format($categoryCounts[$category]) }}</strong>
                    </div>
                    <div class="activity-chart-track" role="progressbar"
                         aria-label="{{ $label }} activity"
                         aria-valuenow="{{ $categoryCounts[$category] }}" aria-valuemin="0"
                         aria-valuemax="{{ $maxCategoryCount }}">
                        <span class="activity-chart-bar activity-color-{{ $category }}"
                              style="width: {{ ($categoryCounts[$category] / $maxCategoryCount) * 100 }}%"></span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="surface-panel activity-log-panel" aria-label="Administrative activity">
        <div class="surface-panel-header">
            <div>
                <h2>Activity history</h2>
                <p class="activity-filter-note">{{ $activities->total() }} matching events</p>
            </div>
        </div>
        <form class="activity-filters" method="GET" action="{{ route('admin.activity.index') }}">
            <div>
                <label class="form-label" for="activity-category-filter">Activity area</label>
                <select class="form-select" id="activity-category-filter" name="category">
                    <option value="">All areas</option>
                    @foreach ($categoryLabels as $category => $label)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="activity-range-filter">Time period</label>
                <select class="form-select" id="activity-range-filter" name="range">
                    <option value="">All time</option>
                    <option value="7" @selected(($filters['range'] ?? '') === '7')>Last 7 days</option>
                    <option value="30" @selected(($filters['range'] ?? '') === '30')>Last 30 days</option>
                    <option value="90" @selected(($filters['range'] ?? '') === '90')>Last 90 days</option>
                </select>
            </div>
            <div class="activity-filter-actions">
                <button class="btn btn-primary" type="submit">
                    <x-ui-icon name="filter" />
                    <span>Apply filters</span>
                </button>
                @if (filled($filters['category'] ?? null) || filled($filters['range'] ?? null))
                    <a class="btn btn-outline-secondary" href="{{ route('admin.activity.index') }}">Clear</a>
                @endif
            </div>
        </form>

        @forelse ($activities as $activity)
            <article class="activity-row activity-row-{{ $activity->category_key }}">
                <span class="activity-mark activity-mark-{{ $activity->category_key }}" aria-hidden="true">
                    <x-ui-icon name="activity" />
                </span>
                <div class="activity-copy">
                    <p>{{ $activity->description }}</p>
                    <span>{{ $activity->user?->name ?: 'Former account' }}</span>
                </div>
                <span class="activity-category-pill activity-color-{{ $activity->category_key }}">
                    {{ $categoryLabels[$activity->category_key] }}
                </span>
                <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('d M Y, H:i') }}</time>
            </article>
        @empty
            <div class="empty-state">
                <span class="empty-state-mark" aria-hidden="true">A</span>
                <h2 class="h6">No activity matches these filters</h2>
                <p class="text-secondary mb-0">Try another area or time period.</p>
            </div>
        @endforelse
        @if ($activities->hasPages())
            <div class="p-3 border-top">{{ $activities->links() }}</div>
        @endif
    </section>
@endsection
