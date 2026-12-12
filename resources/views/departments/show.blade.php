@extends('layouts.app')

@section('title', $department->name)
@section('breadcrumb')
    <a href="{{ route('departments.index') }}">Departments</a>
    <span aria-hidden="true">/</span>
    {{ $department->name }}
@endsection
@section('eyebrow', 'Department')
@section('heading', $department->name)
@section('description', $department->description ?: 'Colleagues and information for this department.')

@section('page_actions')
    @can('manage-departments')
        <a class="btn btn-outline-secondary" href="{{ route('admin.departments.edit', $department) }}">Edit department</a>
    @endcan
    @can('manage-department', $department)
        <a class="btn btn-outline-primary" href="{{ route('departments.team', $department) }}">Manage team</a>
    @endcan
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    @if ($department->head && $department->head->is_active && $department->head->department_id === $department->id)
        <section class="department-lead surface-panel mb-4" aria-label="Department leadership">
            <span class="org-role-label">Department head</span>
            <a class="org-person-card" href="{{ route('employees.show', $department->head) }}">
                <span class="person-avatar person-avatar-small">
                    @if ($department->head->photo_path)
                        <img src="{{ route('employees.photo', $department->head) }}" alt="" loading="lazy">
                    @else
                        <span aria-hidden="true">{{ $department->head->initials() }}</span>
                    @endif
                </span>
                <span><strong>{{ $department->head->name }}</strong><small>{{ $department->head->job_title ?: 'Department head' }}</small></span>
            </a>
        </section>
    @endif
    <section aria-labelledby="department-members-heading">
        <div class="section-heading">
            <div>
                <p class="page-eyebrow mb-1">People</p>
                <h2 class="section-title" id="department-members-heading">Department members</h2>
            </div>
            <span class="text-secondary small">{{ $department->employees->count() }} {{ Str::plural('member', $department->employees->count()) }}</span>
        </div>
        @if ($department->employees->isNotEmpty())
            <div class="people-grid">
                @foreach ($department->employees as $employee)
                    @include('employees.partials.card', ['employee' => $employee])
                @endforeach
            </div>
        @else
            <div class="empty-state surface-panel">
                <h3 class="h6">No active members assigned</h3>
                <p class="text-secondary mb-0">An administrator can assign employees to this department.</p>
            </div>
        @endif
    </section>

    @can('manage-departments')
        <form class="mt-4" method="POST" action="{{ route('admin.departments.destroy', $department) }}" onsubmit="return confirm('Delete this department? It cannot be deleted while employees are assigned.');">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger btn-sm" type="submit">Delete department</button>
        </form>
    @endcan
@endsection
