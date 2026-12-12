@extends('layouts.app')

@section('title', 'Onboarding and offboarding')
@section('breadcrumb', 'People operations')
@section('eyebrow', 'HR management')
@section('heading', 'Onboarding and offboarding')
@section('description', 'Create employee checklists and follow progress across the organisation.')
@section('page_actions')
    <a class="btn btn-primary" href="{{ route('admin.onboarding-cases.create') }}">
        <x-ui-icon name="plus" />
        <span>Create checklist</span>
    </a>
@endsection

@section('content')
    <div class="onboarding-list-intro">
        <span class="onboarding-list-intro-icon"><x-ui-icon name="checklist" /></span>
        <div>
            <h2>Checklist progress</h2>
            <p>Review each employee’s transition, task completion, and due date.</p>
        </div>
        <span class="onboarding-list-total">{{ $cases->total() }} {{ \Illuminate\Support\Str::plural('checklist', $cases->total()) }}</span>
    </div>

    <section class="onboarding-case-list" aria-label="Employee checklists">
        @forelse ($cases as $case)
            @php($progressPercent = $case->tasks_count > 0 ? (int) round(($case->completed_tasks_count / $case->tasks_count) * 100) : 0)
            <a class="onboarding-case-card" href="{{ route('admin.onboarding-cases.show', $case) }}">
                <span class="onboarding-case-icon onboarding-case-icon-{{ $case->type }}">
                    <x-ui-icon name="{{ $case->type === 'offboarding' ? 'arrow-right' : 'checklist' }}" />
                </span>
                <span class="onboarding-case-summary">
                    <span class="onboarding-case-name">{{ $case->employee->name }}</span>
                    <span class="onboarding-case-meta">
                        <span>{{ $case->employee->department?->name ?: 'No department' }}</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ ucfirst($case->type) }}</span>
                        @if ($case->due_date)
                            <span aria-hidden="true">·</span>
                            <span>Due {{ $case->due_date->format('d M Y') }}</span>
                        @endif
                    </span>
                </span>
                <span class="onboarding-case-progress">
                    <span class="onboarding-progress-label">
                        <span>{{ $case->completed_tasks_count }} of {{ $case->tasks_count }} tasks</span>
                        <strong>{{ $progressPercent }}%</strong>
                    </span>
                    <span class="progress onboarding-progress" role="progressbar"
                          aria-label="Progress for {{ $case->employee->name }}"
                          aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                        <span class="progress-bar" style="width: {{ $progressPercent }}%"></span>
                    </span>
                </span>
                <span class="status-badge {{ $case->status === 'completed' ? 'status-active' : 'status-draft' }}">
                    {{ ucfirst(str_replace('_', ' ', $case->status)) }}
                </span>
                <span class="onboarding-case-arrow" aria-hidden="true"><x-ui-icon name="arrow-right" /></span>
            </a>
        @empty
            <div class="empty-state onboarding-empty-state">
                <span class="onboarding-empty-icon"><x-ui-icon name="checklist" /></span>
                <h2 class="h6">No checklists have been created</h2>
                <p class="text-secondary">Start with an onboarding or offboarding checklist for an employee.</p>
                <a class="btn btn-primary" href="{{ route('admin.onboarding-cases.create') }}">
                    <x-ui-icon name="plus" />
                    <span>Create the first checklist</span>
                </a>
            </div>
        @endforelse
    </section>

    @if ($cases->hasPages())
        <div class="onboarding-pagination">{{ $cases->links() }}</div>
    @endif
@endsection
