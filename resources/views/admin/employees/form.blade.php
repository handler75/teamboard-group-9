@php($isEditing = $employee !== null)

<section class="surface-panel form-panel form-panel-wide">
    <div class="surface-panel-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">Please review the highlighted fields and try again.</div>
        @endif

        <form method="POST"
              action="{{ $isEditing ? route('admin.employees.update', $employee) : route('admin.employees.store') }}"
              enctype="multipart/form-data">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <input type="hidden" name="is_active" value="0">
            <div class="form-grid">
                <div>
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $employee?->name) }}" autocomplete="name" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="email">Work email</label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $employee?->email) }}" autocomplete="email" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="job_title">Job title</label>
                    <input class="form-control @error('job_title') is-invalid @enderror" id="job_title" name="job_title" value="{{ old('job_title', $employee?->job_title) }}" maxlength="120">
                    @error('job_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="department_id">Department</label>
                    <select class="form-select @error('department_id') is-invalid @enderror" id="department_id" name="department_id" data-reporting-department-select>
                        <option value="">No department assigned</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id', $employee?->department_id) === (string) $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                    @error('department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="reports_to_id">Reports to</label>
                    <select class="form-select @error('reports_to_id') is-invalid @enderror"
                            id="reports_to_id"
                            name="reports_to_id"
                            data-reporting-manager-select>
                        <option value="">No manager assigned</option>
                        @foreach ($reportingEmployees as $reportingEmployee)
                            @continue($employee?->is($reportingEmployee))
                            <option value="{{ $reportingEmployee->id }}"
                                    data-department-id="{{ $reportingEmployee->department_id }}"
                                    @selected((string) old('reports_to_id', $employee?->reports_to_id) === (string) $reportingEmployee->id)>
                                {{ $reportingEmployee->name }} · {{ $reportingEmployee->department?->name ?: 'No department' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Managers must be active employees in the same department.</div>
                    @error('reports_to_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="phone">Telephone</label>
                    <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" value="{{ old('phone', $employee?->phone) }}" maxlength="40">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="joined_at">Start date</label>
                    <input class="form-control @error('joined_at') is-invalid @enderror" id="joined_at" name="joined_at" type="date" value="{{ old('joined_at', $employee?->joined_at?->format('Y-m-d')) }}">
                    @error('joined_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-field-wide">
                    <label class="form-label" for="bio">Short profile</label>
                    <textarea class="form-control @error('bio') is-invalid @enderror" id="bio" name="bio" rows="3" maxlength="1000">{{ old('bio', $employee?->bio) }}</textarea>
                    @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-field-wide">
                    <label class="form-label" for="photo">Profile photograph</label>
                    @if ($employee?->photo_path)
                        <div class="mb-2"><img class="form-photo-preview" src="{{ route('employees.photo', $employee) }}" alt="Current photo of {{ $employee->name }}"></div>
                    @endif
                    <input class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp">
                    <div class="form-text">JPG, PNG, or WebP, up to 2 MB. Photos are stored privately.</div>
                    @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @if (! $isEditing)
                    <div>
                        <label class="form-label" for="password">Initial password</label>
                        <div class="input-group">
                            <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                            <x-password-toggle for="password" />
                        </div>
                        <div class="form-text">At least 12 characters. Share this securely with the employee.</div>
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="password_confirmation">Confirm password</label>
                        <div class="input-group">
                            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                            <x-password-toggle for="password_confirmation" />
                        </div>
                    </div>
                @endif
                <div class="form-field-wide">
                    <div class="form-check">
                        <input class="form-check-input @error('is_active') is-invalid @enderror" id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $employee?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Account is active</label>
                    </div>
                    @error('is_active')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save employee' : 'Create employee' }}</button>
                <a class="btn btn-outline-secondary" href="{{ $isEditing ? route('employees.show', $employee) : route('employees.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</section>
