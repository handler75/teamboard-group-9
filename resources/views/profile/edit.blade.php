@extends('layouts.app')

@section('title', 'My profile')
@section('breadcrumb', 'My profile')
@section('eyebrow', 'Account')
@section('heading', 'My profile')
@section('description', 'Keep your contact details up to date for your colleagues.')

@section('content')
    <div class="profile-settings-grid">
        <div>
            <section class="surface-panel mb-4" aria-labelledby="profile-details-heading">
                <div class="surface-panel-header"><h2 id="profile-details-heading">Profile details</h2></div>
                <div class="surface-panel-body">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="profile-avatar profile-avatar-small">
                            @if ($user->photo_path)
                                <img src="{{ route('employees.photo', $user) }}" alt="">
                            @else
                                <span aria-hidden="true">{{ $user->initials() }}</span>
                            @endif
                        </span>
                        <div>
                            <strong>{{ $user->job_title ?: 'TeamBoard member' }}</strong>
                            <div class="text-secondary small">{{ $user->department?->name ?: 'No department assigned' }}</div>
                        </div>
                    </div>
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">Please review the highlighted fields and try again.</div>
                    @endif
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="form-grid">
                            <div class="form-field-wide">
                                <label class="form-label" for="name">Full name</label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-field-wide">
                                <label class="form-label" for="email">Work email</label>
                                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-field-wide">
                                <label class="form-label" for="phone">Telephone</label>
                                <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="40">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-field-wide">
                                <label class="form-label" for="bio">Short profile</label>
                                <textarea class="form-control @error('bio') is-invalid @enderror" id="bio" name="bio" rows="4" maxlength="1000">{{ old('bio', $user->bio) }}</textarea>
                                @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-field-wide">
                                <label class="form-label" for="photo">Profile photograph</label>
                                <input class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                <div class="form-text">JPG, PNG, or WebP up to 2 MB. Your photo is stored privately.</div>
                                @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="form-actions"><button class="btn btn-primary" type="submit">Save profile</button></div>
                    </form>
                </div>
            </section>

            <section class="surface-panel" aria-labelledby="password-heading">
                <div class="surface-panel-header"><h2 id="password-heading">Change password</h2></div>
                <div class="surface-panel-body">
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf
                        @method('PUT')
                        <div class="form-grid">
                            <div class="form-field-wide">
                                <label class="form-label" for="current_password">Current password</label>
                                <div class="input-group">
                                    <input class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                                    <x-password-toggle for="current_password" />
                                </div>
                                @error('current_password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div>
                                <label class="form-label" for="password">New password</label>
                                <div class="input-group">
                                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                                    <x-password-toggle for="password" />
                                </div>
                                @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div>
                                <label class="form-label" for="password_confirmation">Confirm new password</label>
                                <div class="input-group">
                                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                                    <x-password-toggle for="password_confirmation" />
                                </div>
                            </div>
                        </div>
                        <div class="form-actions"><button class="btn btn-primary" type="submit">Change password</button></div>
                    </form>
                </div>
            </section>
        </div>

        <aside class="surface-panel completeness-card" aria-labelledby="completeness-heading">
            <div class="surface-panel-header"><h2 id="completeness-heading">Profile completeness</h2></div>
            <div class="surface-panel-body">
                <strong class="completeness-value">{{ $user->profileCompleteness() }}%</strong>
                <div class="progress mt-2" role="progressbar" aria-label="Profile completeness" aria-valuenow="{{ $user->profileCompleteness() }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: {{ $user->profileCompleteness() }}%"></div>
                </div>
                <p class="text-secondary small mt-3 mb-0">Update your contact details and profile photograph here. Role and department assignments remain administrator-managed.</p>
            </div>
        </aside>
    </div>
@endsection
