@extends('layouts.app')

@section('title', 'My checklists')
@section('breadcrumb', 'My checklists')
@section('eyebrow', 'People operations')
@section('heading', 'My onboarding and offboarding')
@section('description', 'Track the tasks assigned to you and review your employee checklists.')

@section('content')
    @if ($assignedTasks->isNotEmpty())
        <section class="onboarding-employee-section" aria-labelledby="assigned-tasks-heading">
            <div class="onboarding-section-heading">
                <div>
                    <h2 id="assigned-tasks-heading">Tasks assigned to you</h2>
                    <p>Update each task as you complete it.</p>
                </div>
                <span class="onboarding-task-count">{{ $assignedTasks->count() }} {{ \Illuminate\Support\Str::plural('task', $assignedTasks->count()) }}</span>
            </div>
            <div class="onboarding-task-list">
                @foreach ($assignedTasks as $task)
                    <article class="onboarding-task-row">
                        <span class="onboarding-task-state {{ $task->status === 'completed' ? 'is-complete' : '' }}">
                            <x-ui-icon name="{{ $task->status === 'completed' ? 'check' : 'clock' }}" />
                        </span>
                        <span class="onboarding-task-copy">
                            <strong>{{ $task->title }}</strong>
                            <span>
                                {{ $task->onboardingCase->employee->name }} · {{ ucfirst($task->onboardingCase->type) }}
                                @if ($task->due_date)
                                    <span aria-hidden="true">·</span> Due {{ $task->due_date->format('d M Y') }}
                                @endif
                            </span>
                        </span>
                        <form class="onboarding-task-action" method="POST" action="{{ route('onboarding.tasks.update', $task) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $task->status === 'completed' ? 'pending' : 'completed' }}">
                            <button class="btn {{ $task->status === 'completed' ? 'btn-outline-secondary' : 'btn-outline-primary' }} btn-sm" type="submit">
                                <x-ui-icon name="{{ $task->status === 'completed' ? 'clock' : 'check' }}" />
                                <span>{{ $task->status === 'completed' ? 'Reopen task' : 'Mark complete' }}</span>
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="onboarding-employee-section" aria-labelledby="my-cases-heading">
        <div class="onboarding-section-heading">
            <div>
                <h2 id="my-cases-heading">My checklists</h2>
                <p>Transition plans shared with you by your HR team.</p>
            </div>
            <span class="onboarding-task-count">{{ $cases->count() }} {{ \Illuminate\Support\Str::plural('checklist', $cases->count()) }}</span>
        </div>

        @forelse ($cases as $case)
            @php
                $taskCount = $case->tasks->count();
                $completedTaskCount = $case->tasks->where('status', 'completed')->count();
                $progressPercent = $taskCount > 0 ? (int) round(($completedTaskCount / $taskCount) * 100) : 0;
            @endphp
            <article class="onboarding-employee-case">
                <div class="onboarding-employee-case-header">
                    <div class="onboarding-detail-person">
                        <span class="onboarding-case-icon onboarding-case-icon-{{ $case->type }}">
                            <x-ui-icon name="{{ $case->type === 'offboarding' ? 'arrow-right' : 'checklist' }}" />
                        </span>
                        <div>
                            <span class="onboarding-type-label">{{ ucfirst($case->type) }} checklist</span>
                            <h3>{{ $case->employee->name }}</h3>
                            <p>Created {{ $case->created_at->format('d M Y') }}</p>
                        </div>
                    </div>
                    <span class="status-badge {{ $case->status === 'completed' ? 'status-active' : 'status-draft' }}">
                        {{ ucfirst(str_replace('_', ' ', $case->status)) }}
                    </span>
                </div>

                <div class="onboarding-employee-progress">
                    <div class="onboarding-progress-label">
                        <span>{{ $completedTaskCount }} of {{ $taskCount }} tasks complete</span>
                        <strong>{{ $progressPercent }}%</strong>
                    </div>
                    <div class="progress onboarding-progress" role="progressbar" aria-label="Checklist progress"
                         aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                        <span class="progress-bar" style="width: {{ $progressPercent }}%"></span>
                    </div>
                </div>

                @if ($case->due_date)
                    <p class="onboarding-case-due"><x-ui-icon name="calendar" /> Due {{ $case->due_date->format('d M Y') }}</p>
                @endif
                @if ($case->notes)
                    <p class="onboarding-detail-notes">{{ $case->notes }}</p>
                @endif

                <div class="onboarding-task-list">
                    @foreach ($case->tasks as $task)
                        <article class="onboarding-task-row">
                            <span class="onboarding-task-state {{ $task->status === 'completed' ? 'is-complete' : '' }}">
                                <x-ui-icon name="{{ $task->status === 'completed' ? 'check' : 'clock' }}" />
                            </span>
                            <span class="onboarding-task-copy">
                                <strong>{{ $task->title }}</strong>
                                <span>{{ $task->assignee?->name ? 'Assigned to '.$task->assignee->name : 'Unassigned' }}</span>
                            </span>
                            @if ($task->assigned_to_id === auth()->id())
                                <form class="onboarding-task-action" method="POST" action="{{ route('onboarding.tasks.update', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $task->status === 'completed' ? 'pending' : 'completed' }}">
                                    <button class="btn btn-outline-secondary btn-sm" type="submit">
                                        <x-ui-icon name="{{ $task->status === 'completed' ? 'clock' : 'check' }}" />
                                        <span>{{ $task->status === 'completed' ? 'Reopen' : 'Complete' }}</span>
                                    </button>
                                </form>
                            @else
                                <span class="status-badge {{ $task->status === 'completed' ? 'status-active' : 'status-draft' }}">
                                    {{ ucfirst($task->status) }}
                                </span>
                            @endif
                        </article>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="empty-state onboarding-empty-state">
                <span class="onboarding-empty-icon"><x-ui-icon name="checklist" /></span>
                <h3 class="h6">No checklists yet</h3>
                <p class="text-secondary mb-0">Your HR team will share an onboarding or offboarding checklist when one is needed.</p>
            </div>
        @endforelse
    </section>
@endsection
