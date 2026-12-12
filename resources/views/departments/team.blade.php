@extends('layouts.app')

@section('title', $department->name.' team')
@section('breadcrumb')
    <a href="{{ route('departments.index') }}">Departments</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('departments.show', $department) }}">{{ $department->name }}</a>
    <span aria-hidden="true">/</span>
    Team
@endsection
@section('eyebrow', 'Team leadership')
@section('heading', $department->name.' team')
@section('description', 'Review and update team titles, contact details, and reporting lines.')

@section('content')
    <div class="team-management-list">
        @foreach ($department->employees as $employee)
            <section class="surface-panel team-management-item">
                <header class="surface-panel-header">
                    <div>
                        <h2>{{ $employee->name }}</h2>
                        <p class="text-secondary mb-0">{{ $employee->email }}</p>
                    </div>
                    <span class="status-badge {{ $employee->is_active ? 'status-active' : 'status-inactive' }}">{{ $employee->is_active ? 'Active' : 'Inactive' }}</span>
                </header>
                <div class="surface-panel-body">
                    <form method="POST" action="{{ route('departments.team.update', [$department, $employee]) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-grid">
                            <div>
                                <label class="form-label" for="job_title_{{ $employee->id }}">Job title</label>
                                <input class="form-control" id="job_title_{{ $employee->id }}" name="job_title" value="{{ $employee->job_title }}" maxlength="120">
                            </div>
                            <div>
                                <label class="form-label" for="phone_{{ $employee->id }}">Telephone</label>
                                <input class="form-control" id="phone_{{ $employee->id }}" name="phone" type="tel" value="{{ $employee->phone }}" maxlength="40">
                            </div>
                            <div>
                                <label class="form-label" for="manager_{{ $employee->id }}">Reports to</label>
                                <select class="form-select" id="manager_{{ $employee->id }}" name="reports_to_id">
                                    <option value="">No manager assigned</option>
                                    @foreach ($department->employees->where('id', '!=', $employee->id) as $manager)
                                        <option value="{{ $manager->id }}" @selected($employee->reports_to_id === $manager->id)>{{ $manager->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="btn btn-primary btn-sm" type="submit">Save team details</button>
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('employees.show', $employee) }}">View profile</a>
                        </div>
                    </form>
                </div>
            </section>
        @endforeach
    </div>
    @if ($department->employees->isEmpty())
        <div class="empty-state surface-panel"><h2 class="h6">No active team members</h2></div>
    @endif
    <section class="surface-panel mt-4" aria-labelledby="team-activity-heading">
        <div class="surface-panel-header">
            <div>
                <p class="page-eyebrow mb-1">Team updates</p>
                <h2 id="team-activity-heading">Recent activity</h2>
            </div>
        </div>
        @forelse ($teamActivity as $activity)
            <div class="surface-panel-body border-top">
                <p class="mb-1">{{ $activity->description }}</p>
                <small class="text-secondary">{{ $activity->user?->name ?? 'TeamBoard' }} · {{ $activity->created_at->diffForHumans() }}</small>
            </div>
        @empty
            <p class="text-secondary small p-3 mb-0">No recent team activity is available.</p>
        @endforelse
    </section>
@endsection
