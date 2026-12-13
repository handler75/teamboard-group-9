<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · {{ config('app.name', 'TeamBoard') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('teamboard-mark.svg') }}">
    <meta name="theme-color" content="#14283f">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="auth-page">
        <section class="auth-card" aria-labelledby="login-heading">
            <a class="brand-lockup" href="{{ route('login') }}">
                <x-brand-mark />
                <span class="brand-name">{{ config('app.name', 'TeamBoard') }}</span>
            </a>

            <h1 class="auth-heading" id="login-heading">Sign in to your workspace</h1>
            <p class="auth-description">Use the account provided by your administrator.</p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}"
                  data-login-form
                  data-login-failed="{{ session('login_failed', false) ? 'true' : 'false' }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="email">Work email</label>
                    <input class="form-control @error('email') is-invalid @enderror"
                           id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           autocomplete="username"
                           required
                           autofocus>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input class="form-control @error('password') is-invalid @enderror"
                               id="password"
                               type="password"
                               name="password"
                               autocomplete="current-password"
                               required>
                        <x-password-toggle for="password" />
                    </div>
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" id="remember" type="checkbox" name="remember" value="1">
                    <label class="form-check-label" for="remember">Keep me signed in</label>
                </div>

                <button class="btn btn-primary w-100" type="submit">Sign in</button>
            </form>

            <p class="auth-footer">Access is managed by your TeamBoard administrator.</p>
        </section>
    </main>
</body>
</html>
