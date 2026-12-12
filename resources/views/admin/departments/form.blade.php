@php($isEditing = $department !== null)

<section class="surface-panel form-panel">
    <div class="surface-panel-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">Please review the highlighted fields and try again.</div>
        @endif
        <form method="POST" action="{{ $isEditing ? route('admin.departments.update', $department) : route('admin.departments.store') }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif
            <div class="mb-3">
                <label class="form-label" for="name">Department name</label>
                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $department?->name) }}" maxlength="120" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="form-label" for="description">Description</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4" maxlength="1000">{{ old('description', $department?->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mt-3">
                <label class="form-label" for="head_user_id">Department head</label>
                <select class="form-select @error('head_user_id') is-invalid @enderror" id="head_user_id" name="head_user_id">
                    <option value="">No department head assigned</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string) old('head_user_id', $department?->head_user_id) === (string) $employee->id)>{{ $employee->name }}{{ $employee->job_title ? ' · '.$employee->job_title : '' }}</option>
                    @endforeach
                </select>
                <div class="form-text">Only active employees assigned to this department are listed.</div>
                @error('head_user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save changes' : 'Create department' }}</button>
                <a class="btn btn-outline-secondary" href="{{ $isEditing ? route('departments.show', $department) : route('departments.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</section>
