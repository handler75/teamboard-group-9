@extends('layouts.app')

@section('title', $case->employee->name.' checklist')
@section('breadcrumb')
    <a href="{{ route('admin.onboarding-cases.index') }}">People operations</a>
    <span aria-hidden="true">/</span>
    {{ $case->employee->name }}
@endsection
@section('eyebrow', 'HR checklist')
@section('heading', ucfirst($case->type).' checklist')
@section('description', 'Review the employee’s progress and the tasks in this transition plan.')
@section('page_actions')
    <a class="btn btn-outline-secondary" href="{{ route('admin.onboarding-cases.index') }}">All checklists</a>
@endsection

@section('content')
    @php
        $taskCount = $case->tasks->count();
        $completedTaskCount = $case->tasks->where('status', 'completed')->count();
        $progressPercent = $taskCount > 0 ? (int) round(($completedTaskCount / $taskCount) * 100) : 0;
    @endphp

    <section class="onboarding-detail-overview" aria-label="Checklist overview">
        <div class="onboarding-detail-person">
            <span class="onboarding-case-icon onboarding-case-icon-{{ $case->type }}">
                <x-ui-icon name="{{ $case->type === 'offboarding' ? 'arrow-right' : 'checklist' }}" />
            </span>
            <div>
                <span class="onboarding-type-label">{{ ucfirst($case->type) }}</span>
                <h2>{{ $case->employee->name }}</h2>
                <p>{{ $case->employee->department?->name ?: 'No department assigned' }}</p>
            </div>
        </div>

        <div class="onboarding-detail-stats">
            <div>
                <span>Checklist status</span>
                <strong class="status-badge {{ $case->status === 'completed' ? 'status-active' : 'status-draft' }}">
                    {{ ucfirst(str_replace('_', ' ', $case->status)) }}
                </strong>
            </div>
            <div>
                <span>Due date</span>
                <strong>{{ $case->due_date?->format('d M Y') ?: 'Not set' }}</strong>
            </div>
            <div>
                <span>Tasks complete</span>
                <strong>{{ $completedTaskCount }} of {{ $taskCount }}</strong>
            </div>
            <div class="onboarding-detail-progress">
                <div class="onboarding-progress-label"><span>Overall progress</span><strong>{{ $progressPercent }}%</strong></div>
                <div class="progress onboarding-progress" role="progressbar" aria-label="Checklist progress"
                     aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                    <span class="progress-bar" style="width: {{ $progressPercent }}%"></span>
                </div>
            </div>
        </div>

        @if ($case->notes)
            <p class="onboarding-detail-notes">{{ $case->notes }}</p>
        @endif
    </section>

    <section class="onboarding-detail-tasks" aria-labelledby="checklist-tasks-heading">
        <div class="onboarding-section-heading">
            <div>
                <h2 id="checklist-tasks-heading">Checklist tasks</h2>
                <p>Task ownership and completion at a glance.</p>
            </div>
            <span class="onboarding-task-count">{{ $taskCount }} {{ \Illuminate\Support\Str::plural('task', $taskCount) }}</span>
        </div>

        <div class="onboarding-task-list">
            @forelse ($case->tasks as $task)
                <article class="onboarding-task-row">
                    <span class="onboarding-task-state {{ $task->status === 'completed' ? 'is-complete' : '' }}">
                        <x-ui-icon name="{{ $task->status === 'completed' ? 'check' : 'clock' }}" />
                    </span>
                    <span class="onboarding-task-copy">
                        <strong>{{ $task->title }}</strong>
                        <span>
                            {{ $task->assignee?->name ?: 'Unassigned' }}
                            @if ($task->due_date)
                                <span aria-hidden="true">·</span> Due {{ $task->due_date->format('d M Y') }}
                            @endif
                        </span>
                    </span>
                    <span class="status-badge {{ $task->status === 'completed' ? 'status-active' : 'status-draft' }}">
                        {{ ucfirst($task->status) }}
                    </span>
                </article>
            @empty
                <div class="empty-state"><p class="mb-0">No tasks have been added to this checklist.</p></div>
            @endforelse
        </div>
    </section>
@endsection
