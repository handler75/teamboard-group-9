@php($isEditing = $user !== null)

<section class="surface-panel form-panel" aria-label="{{ $isEditing ? 'Edit account form' : 'New account form' }}">
    <div class="surface-panel-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                Please review the highlighted fields and try again.
            </div>
        @endif

        <form method="POST"
              action="{{ $isEditing ? route('admin.users.update', $user) : route('admin.users.store') }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <input type="hidden" name="is_active" value="0">
            <div class="form-grid">
                <div class="form-field-wide">
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control @error('name') is-invalid @enderror"
                           id="name"
                           name="name"
                           type="text"
                           value="{{ old('name', $user?->name) }}"
                           autocomplete="name"
                           maxlength="255"
                           required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-field-wide">
                    <label class="form-label" for="email">Work email</label>
                    <input class="form-control @error('email') is-invalid @enderror"
                           id="email"
                           name="email"
                           type="email"
                           value="{{ old('email', $user?->email) }}"
                           autocomplete="email"
                           maxlength="255"
                           required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <fieldset class="form-field-wide">
                    <legend class="form-label">Roles</legend>
                    <div class="role-assignment-grid">
                        @if ($user?->is(auth()->user()) && $user->hasRole('system-administrator'))
                            <input type="hidden" name="roles[]" value="system-administrator">
                        @endif
                        @foreach ($roles as $role)
                            @php($selectedRoles = old('roles', $user?->roles?->pluck('slug')->all() ?? [\App\Models\User::ROLE_EMPLOYEE]))
                            <label class="form-check">
                                <input class="form-check-input @error('roles') is-invalid @enderror"
                                       type="checkbox"
                                       name="roles[]"
                                       value="{{ $role->slug }}"
                                       @checked(in_array($role->slug, $selectedRoles, true))
                                       @disabled($user?->is(auth()->user()) && $role->slug === 'system-administrator')>
                                <span class="form-check-label">{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="form-text">Employees may have multiple responsibility roles. System Administrator is the only role that can assign roles or manage system accounts.</div>
                    @error('roles')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    @error('roles.*')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </fieldset>

                <div class="form-field-wide">
                    <div class="form-check">
                        <input class="form-check-input @error('is_active') is-invalid @enderror"
                               id="is_active"
                               name="is_active"
                               type="checkbox"
                               value="1"
                               @checked(old('is_active', $user?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Account is active</label>
                    </div>
                    @error('is_active')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="password">{{ $isEditing ? 'New password' : 'Password' }}</label>
                    <div class="input-group">
                        <input class="form-control @error('password') is-invalid @enderror"
                               id="password"
                               name="password"
                               type="password"
                               autocomplete="new-password"
                               minlength="12"
                               @required(! $isEditing)>
                        <x-password-toggle for="password" />
                    </div>
                    @if ($isEditing)
                        <div class="form-text">Leave blank to keep the current password.</div>
                    @else
                        <div class="form-text">Use at least 12 characters.</div>
                    @endif
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="password_confirmation">Confirm password</label>
                    <div class="input-group">
                        <input class="form-control"
                               id="password_confirmation"
                               name="password_confirmation"
                               type="password"
                               autocomplete="new-password"
                               minlength="12"
                               @required(! $isEditing)>
                        <x-password-toggle for="password_confirmation" />
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save changes' : 'Create account' }}</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</section>
