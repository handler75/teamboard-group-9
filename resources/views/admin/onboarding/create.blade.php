@extends('layouts.app')

@section('title', 'Create checklist')
@section('breadcrumb')
    <a href="{{ route('admin.onboarding-cases.index') }}">People operations</a>
    <span aria-hidden="true">/</span>
    Create checklist
@endsection
@section('eyebrow', 'HR management')
@section('heading', 'Create employee checklist')
@section('description', 'Assign a clear set of onboarding or offboarding tasks.')

@section('content')
    <section class="surface-panel form-panel form-panel-wide">
        <div class="surface-panel-body">
            @if ($errors->any())<div class="alert alert-danger" role="alert">Please review the highlighted fields.</div>@endif
            <div class="onboarding-create-intro">
                <span class="onboarding-list-intro-icon"><x-ui-icon name="checklist" /></span>
                <div>
                    <strong>Plan the employee transition</strong>
                    <span>Choose an employee, set an optional due date, and add up to three tasks.</span>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.onboarding-cases.store') }}">
                @csrf
                <div class="form-grid">
                    <div>
                        <label class="form-label" for="employee_id">Employee</label>
                        <select class="form-select" id="employee_id" name="employee_id" required>
                            <option value="">Select an employee</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->name }} · {{ $employee->department?->name ?: 'No department' }}</option>
                            @endforeach
                        </select>
                        @error('employee_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="type">Checklist type</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="onboarding" @selected(old('type') === 'onboarding')>Onboarding</option>
                            <option value="offboarding" @selected(old('type') === 'offboarding')>Offboarding</option>
                        </select>
                    </div>
                    <div><label class="form-label" for="due_date">Due date</label><input class="form-control" id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"></div>
                    <div class="form-field-wide"><label class="form-label" for="notes">Notes</label><textarea class="form-control" id="notes" name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea></div>
                    @for ($taskIndex = 0; $taskIndex < 3; $taskIndex++)
                        <div class="form-field-wide checklist-task-editor">
                            <h2><span class="onboarding-task-number">{{ $taskIndex + 1 }}</span>Task {{ $taskIndex + 1 }}</h2>
                            <label class="form-label" for="task_title_{{ $taskIndex }}">Task title</label>
                            <input class="form-control" id="task_title_{{ $taskIndex }}" name="tasks[{{ $taskIndex }}][title]" value="{{ old("tasks.$taskIndex.title") }}" maxlength="180" @required($taskIndex === 0)>
                            <label class="form-label mt-2" for="task_assignee_{{ $taskIndex }}">Assigned to</label>
                            <select class="form-select" id="task_assignee_{{ $taskIndex }}" name="tasks[{{ $taskIndex }}][assigned_to_id]">
                                <option value="">Employee on checklist</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected(old("tasks.$taskIndex.assigned_to_id") == $employee->id)>{{ $employee->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endfor
                </div>
                @error('tasks')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">
                        <x-ui-icon name="plus" />
                        <span>Create checklist</span>
                    </button>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.onboarding-cases.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
