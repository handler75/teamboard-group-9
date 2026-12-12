@extends('layouts.app')

@section('title', 'Departments')
@section('breadcrumb', 'Departments')
@section('eyebrow', 'People')
@section('heading', 'Departments')
@section('description', 'Explore teams and see the colleagues who work together.')

@section('page_actions')
    @can('manage-departments')
        <a class="btn btn-primary" href="{{ route('admin.departments.create') }}">Add department</a>
    @endcan
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    @if ($departments->isNotEmpty())
        <div class="department-grid">
            @foreach ($departments as $department)
                <a class="department-card" href="{{ route('departments.show', $department) }}">
                    <span class="department-mark" aria-hidden="true">{{ mb_substr($department->name, 0, 1) }}</span>
                    <span class="department-card-copy">
                        <strong>{{ $department->name }}</strong>
                        <span>
                            @if ($department->head)
                                Led by {{ $department->head->name }} ·
                            @endif
                            {{ Str::limit($department->description ?: 'View department members and details.', 90) }}
                        </span>
                    </span>
                    <span class="department-card-count">{{ $department->employees_count }} {{ Str::plural('member', $department->employees_count) }}</span>
                </a>
            @endforeach
        </div>
    @else
        <div class="empty-state surface-panel">
            <span class="empty-state-mark" aria-hidden="true">D</span>
            <h2 class="h6">No departments yet</h2>
            <p class="text-secondary mb-3">Departments help colleagues find and connect with their teams.</p>
            @can('manage-departments')
                <a class="btn btn-primary btn-sm" href="{{ route('admin.departments.create') }}">Create first department</a>
            @endcan
        </div>
    @endif
@endsection
