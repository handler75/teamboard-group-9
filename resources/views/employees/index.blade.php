@extends('layouts.app')

@section('title', 'Employee directory')
@section('breadcrumb', 'Employees')
@section('eyebrow', 'People')
@section('heading', 'Employee directory')
@section('description', 'Find colleagues, explore teams, and get in touch with the right person.')

@section('page_actions')
    @can('manage-employees')
        <a class="btn btn-primary" href="{{ route('admin.employees.create') }}">Add employee</a>
    @endcan
@endsection

@section('content')
    <section class="surface-panel mb-4" aria-label="Search the employee directory">
        <form class="directory-filters" method="GET" action="{{ route('employees.index') }}">
            <div>
                <label class="form-label" for="employee-search">Search</label>
                <input class="form-control" id="employee-search" name="search" type="search" value="{{ request('search') }}" placeholder="Name or work email">
            </div>
            <div>
                <label class="form-label" for="department-filter">Department</label>
                <select class="form-select" id="department-filter" name="department">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="job-title-filter">Job title</label>
                <select class="form-select" id="job-title-filter" name="job_title">
                    <option value="">All job titles</option>
                    @foreach ($jobTitles as $jobTitle)
                        <option value="{{ $jobTitle }}" @selected(request('job_title') === $jobTitle)>{{ $jobTitle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="directory-filter-actions">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                @if (request()->hasAny(['search', 'department', 'job_title']))
                    <a class="btn btn-outline-secondary" href="{{ route('employees.index') }}">Clear</a>
                @endif
            </div>
        </form>
    </section>

    @if ($recentEmployees->isNotEmpty() && ! request()->hasAny(['search', 'department', 'job_title']))
        <section class="mb-4" aria-labelledby="recent-joiners-heading">
            <div class="section-heading">
                <div>
                    <p class="page-eyebrow mb-1">New colleagues</p>
                    <h2 class="section-title" id="recent-joiners-heading">Recently joined</h2>
                </div>
                <span class="text-secondary small">Welcome to the team</span>
            </div>
            <div class="people-grid people-grid-compact">
                @foreach ($recentEmployees as $employee)
                    @include('employees.partials.card', ['employee' => $employee])
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="directory-results-heading">
        <div class="section-heading">
            <div>
                <p class="page-eyebrow mb-1">Directory</p>
                <h2 class="section-title" id="directory-results-heading">Colleagues</h2>
            </div>
            <span class="text-secondary small">{{ $employees->total() }} {{ Str::plural('person', $employees->total()) }}</span>
        </div>

        @if ($employees->isNotEmpty())
            <div class="people-grid">
                @foreach ($employees as $employee)
                    @include('employees.partials.card', ['employee' => $employee])
                @endforeach
            </div>
            @if ($employees->hasPages())
                <div class="surface-panel mt-3 p-3">{{ $employees->links() }}</div>
            @endif
        @else
            <div class="empty-state surface-panel">
                <span class="empty-state-mark" aria-hidden="true">P</span>
                <h3 class="h6">No colleagues found</h3>
                <p class="text-secondary mb-0">Try another search or clear one of the selected filters.</p>
            </div>
        @endif
    </section>
@endsection
