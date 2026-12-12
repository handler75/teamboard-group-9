@extends('layouts.app')

@section('title', $employee->name)
@section('breadcrumb')
    <a href="{{ route('employees.index') }}">Employees</a>
    <span aria-hidden="true">/</span>
    {{ $employee->name }}
@endsection
@section('eyebrow', 'Employee profile')
@section('heading', $employee->name)
@section('description', $employee->job_title ?: 'TeamBoard colleague')

@section('page_actions')
    @can('manage-employees')
        <a class="btn btn-outline-secondary responsive-icon-button" href="{{ route('admin.employees.edit', $employee) }}"
           aria-label="Edit profile" title="Edit profile">
            <x-ui-icon name="edit" />
            <span class="responsive-action-label">Edit profile</span>
        </a>
    @endcan
@endsection

@section('content')
    <section class="profile-hero surface-panel mb-4" aria-label="Employee summary">
        <div class="profile-avatar">
            @if ($employee->photo_path)
                <img src="{{ route('employees.photo', $employee) }}" alt="{{ $employee->name }}">
            @else
                <span aria-hidden="true">{{ $employee->initials() }}</span>
            @endif
        </div>
        <div class="profile-hero-copy">
            <span class="status-badge {{ $employee->is_active ? 'status-active' : 'status-inactive' }}">{{ $employee->is_active ? 'Active' : 'Inactive' }}</span>
            <h2>{{ $employee->name }}</h2>
            <p>{{ $employee->job_title ?: 'Team member' }}@if ($employee->department) <span aria-hidden="true">·</span> <a href="{{ route('departments.show', $employee->department) }}">{{ $employee->department->name }}</a>@endif</p>
            @if ($employee->bio)
                <p class="profile-bio">{{ $employee->bio }}</p>
            @endif
        </div>
        <div class="profile-quick-links">
            <a class="btn btn-primary responsive-icon-button" href="mailto:{{ $employee->email }}"
               aria-label="Email {{ $employee->name }}" title="Email colleague">
                <x-ui-icon name="email" />
                <span class="responsive-action-label">Email colleague</span>
            </a>
            <a class="btn btn-outline-secondary responsive-icon-button" href="{{ route('org-chart.index') }}"
               aria-label="Open organisation chart" title="Organisation chart">
                <x-ui-icon name="org-chart" />
                <span class="responsive-action-label">Organisation chart</span>
            </a>
            @if ($employee->phone)
                <a class="btn btn-outline-secondary responsive-icon-button"
                   href="tel:{{ preg_replace('/[^0-9+]/', '', $employee->phone) }}"
                   aria-label="Call {{ $employee->name }}" title="Call">
                    <x-ui-icon name="phone" />
                    <span class="responsive-action-label">Call</span>
                </a>
            @endif
            @if ($employee->is_active && auth()->id() !== $employee->id)
                <form method="POST" action="{{ route('chat.direct') }}">
                    @csrf
                    <input type="hidden" name="recipient_id" value="{{ $employee->id }}">
                    <button class="btn btn-outline-primary responsive-icon-button" type="submit"
                            aria-label="Send message to {{ $employee->name }}" title="Message">
                        <x-ui-icon name="message" />
                        <span class="responsive-action-label">Message</span>
                    </button>
                </form>
            @endif
            @can('manage-employees')
                <form method="POST" action="{{ route('admin.employees.toggle-status', $employee) }}" onsubmit="return confirm('{{ $employee->is_active ? 'Deactivate' : 'Reactivate' }} this employee account?');">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-outline-secondary responsive-icon-button" type="submit"
                            aria-label="{{ $employee->is_active ? 'Deactivate' : 'Reactivate' }} {{ $employee->name }} account"
                            title="{{ $employee->is_active ? 'Deactivate' : 'Reactivate' }} account">
                        <x-ui-icon name="{{ $employee->is_active ? 'user-remove' : 'user-add' }}" />
                        <span class="responsive-action-label">{{ $employee->is_active ? 'Deactivate' : 'Reactivate' }} account</span>
                    </button>
                </form>
            @endcan
        </div>
    </section>

    <div class="detail-grid">
        <section class="surface-panel" aria-labelledby="contact-heading">
            <div class="surface-panel-header"><h2 id="contact-heading">Contact information</h2></div>
            <dl class="detail-list">
                <div><dt>Work email</dt><dd><a href="mailto:{{ $employee->email }}">{{ $employee->email }}</a></dd></div>
                <div><dt>Telephone</dt><dd>@if ($employee->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $employee->phone) }}">{{ $employee->phone }}</a>@else<span class="text-secondary">Not provided</span>@endif</dd></div>
                <div><dt>Department</dt><dd>{{ $employee->department?->name ?: 'Not assigned' }}</dd></div>
                <div><dt>Job title</dt><dd>{{ $employee->job_title ?: 'Not provided' }}</dd></div>
                <div>
                    <dt>Reports to</dt>
                    <dd>
                        @if ($employee->manager && $employee->manager->is_active)
                            <a href="{{ route('employees.show', $employee->manager) }}">{{ $employee->manager->name }}</a>
                        @else
                            <span class="text-secondary">Not assigned</span>
                        @endif
                    </dd>
                </div>
                <div><dt>Joined TeamBoard</dt><dd>{{ $employee->joined_at?->format('d M Y') ?: 'Not provided' }}</dd></div>
            </dl>
        </section>
        <aside class="surface-panel profile-completeness" aria-labelledby="profile-completeness-heading">
            <div class="surface-panel-header"><h2 id="profile-completeness-heading">Profile completeness</h2></div>
            <div class="surface-panel-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-secondary small">Profile details</span>
                    <strong>{{ $employee->profileCompleteness() }}%</strong>
                </div>
                <div class="progress" role="progressbar" aria-label="Profile completeness" aria-valuenow="{{ $employee->profileCompleteness() }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: {{ $employee->profileCompleteness() }}%"></div>
                </div>
                <p class="text-secondary small mt-3 mb-0">A complete profile helps colleagues identify and contact each other.</p>
            </div>
        </aside>
    </div>
    @if ($employee->directReports->isNotEmpty())
        <section class="surface-panel mt-4" aria-labelledby="direct-reports-heading">
            <div class="surface-panel-header">
                <h2 id="direct-reports-heading">Team members reporting to {{ $employee->name }}</h2>
                <span class="text-secondary small">{{ $employee->directReports->count() }} {{ Str::plural('person', $employee->directReports->count()) }}</span>
            </div>
            <div class="org-unassigned-list p-3">
                @foreach ($employee->directReports as $report)
                    <a class="org-person-card" href="{{ route('employees.show', $report) }}">
                        <x-user-avatar :user="$report" size="small" />
                        <span><strong>{{ $report->name }}</strong><small>{{ $report->job_title ?: 'Team member' }}</small></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
