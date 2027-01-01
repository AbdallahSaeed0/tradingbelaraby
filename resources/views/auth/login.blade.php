@extends('layouts.app')

@section('title', custom_trans('Login', 'front') . ' - ' . (\App\Models\MainContentSettings::getActive()?->site_name ?? 'Site Name'))

@section('content')
    <div class="container py-5 max-w-520">
        <h1 class="h2 text-center mb-4">{{ custom_trans('Login', 'front') }}</h1>

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('info'))
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                {{ session('info') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card border-primary mb-4 p-3 text-center shadow-sm">
            <div class="fw-bold mb-1">{{ custom_trans('New here?', 'front') }}</div>
            <div class="text-muted small mb-3">{{ custom_trans('Create a free account in less than a minute to start learning.', 'front') }}</div>
            <a href="{{ route('register') }}" class="btn btn-outline-primary w-100 fw-bold">
                <i class="fas fa-user-plus me-2"></i>{{ custom_trans('Create a free account', 'front') }}
            </a>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="card p-4 shadow-sm">
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label">{{ custom_trans('Email address', 'front') }}</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="{{ custom_trans('Email address', 'front') }}">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">{{ custom_trans('Password', 'front') }}</label>
                <input type="password" name="password" id="password" required
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="{{ custom_trans('Password', 'front') }}">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="form-check mb-0">
                    <input type="checkbox" name="remember" id="remember" value="1"
                        class="form-check-input @error('remember') is-invalid @enderror"
                        {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label" for="remember">{{ custom_trans('Keep me logged in', 'front') }}</label>
                </div>
                <a href="{{ route('password.forgot.form') }}">{{ custom_trans("I don't remember my password", 'front') }}</a>
            </div>

            <button type="submit" class="btn btn-orange w-100 fw-bold">{{ custom_trans('Sign in', 'front') }}</button>

            @if($googleLoginEnabled ?? false)
                <div class="mt-3">
                    @include('partials.auth.google-button', ['enrollCourseId' => session(\App\Services\EnrollmentFlowService::SESSION_KEY)])
                </div>
            @endif
            @if($twitterLoginEnabled ?? false)
                <div class="mt-2">
                    <a href="{{ route('auth.twitter') }}" class="btn btn-outline-dark w-100 d-flex align-items-center justify-content-center gap-2">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        {{ custom_trans('Continue with X', 'front') }}
                    </a>
                </div>
            @endif
        </form>

        <p class="text-center mt-3">{{ custom_trans("Don't have an account?", 'front') }} <a href="{{ route('register') }}">{{ custom_trans('Sign up', 'front') }}</a></p>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var key = 'user_keep_logged_in';
            var checkbox = document.getElementById('remember');
            if (!checkbox) return;

            if (localStorage.getItem(key) === '1') {
                checkbox.checked = true;
            }

            checkbox.addEventListener('change', function () {
                localStorage.setItem(key, checkbox.checked ? '1' : '0');
            });
        })();
    </script>
@endpush
