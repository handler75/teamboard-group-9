@extends('layouts.app')

@section('title', 'Organisation chart')
@section('breadcrumb', 'Organisation chart')
@section('eyebrow', 'People and teams')
@section('heading', 'Organisation chart')
@section('description', 'Explore department leadership and reporting relationships across the company.')

@section('content')
    @if ($teams->isEmpty() && $unassignedEmployees->isEmpty())
        <div class="empty-state surface-panel">
            <span class="empty-state-mark" aria-hidden="true">O</span>
            <h2 class="h6">The organisation chart is not ready yet</h2>
            <p class="text-secondary mb-0">Active employees and departments will appear here when they are set up.</p>
        </div>
    @else
        <div class="org-chart-teams">
            @foreach ($teams as $team)
                <section class="org-department surface-panel" aria-labelledby="department-{{ $team['department']->id }}">
                    <header class="org-department-header">
                        <div>
                            <p class="page-eyebrow mb-1">Department</p>
                            <h2 id="department-{{ $team['department']->id }}">{{ $team['department']->name }}</h2>
                            <span>{{ $team['memberCount'] }} {{ Str::plural('active employee', $team['memberCount']) }}</span>
                        </div>
                        <a class="link-action" href="{{ route('departments.show', $team['department']) }}">Department details</a>
                    </header>
                    @if ($team['roots']->isNotEmpty())
                        <p class="org-chart-scroll-hint">
                            <x-ui-icon name="arrows-horizontal" />
                            <span>Scroll horizontally to explore wider teams</span>
                        </p>
                        <div class="org-chart-scroll" role="region" tabindex="0"
                             aria-label="{{ $team['department']->name }} reporting chart">
                            <ul class="org-chart-roots" role="list">
                                @foreach ($team['roots'] as $node)
                                    @include('org-chart.partials.person', [
                                        'node' => $node,
                                        'departmentHeadId' => $team['head']?->id,
                                    ])
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <p class="org-chart-empty">No active employees are assigned to this department.</p>
                    @endif
                </section>
            @endforeach
        </div>

        @if ($unassignedEmployees->isNotEmpty())
            <section class="org-department surface-panel mt-4" aria-labelledby="unassigned-heading">
                <header class="org-department-header">
                    <div>
                        <p class="page-eyebrow mb-1">Directory</p>
                        <h2 id="unassigned-heading">Not assigned to a department</h2>
                        <span>{{ $unassignedEmployees->count() }} {{ Str::plural('active employee', $unassignedEmployees->count()) }}</span>
                    </div>
                </header>
                <div class="org-unassigned-list">
                    @foreach ($unassignedEmployees as $employee)
                        <a class="org-person-card" href="{{ route('employees.show', $employee) }}">
                            <span class="person-avatar">
                                @if ($employee->photo_path)
                                    <img src="{{ route('employees.photo', $employee) }}" alt="" loading="lazy">
                                @else
                                    <span aria-hidden="true">{{ $employee->initials() }}</span>
                                @endif
                            </span>
                            <span><strong>{{ $employee->name }}</strong><small>{{ $employee->job_title ?: 'Team member' }}</small></span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
@endsection
