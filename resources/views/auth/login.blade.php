@extends('layouts.auth')

@section('title', 'Seller Login — Apni Factory')
@section('card_max_width', '480px')
@section('hero_title', 'Welcome back to your Factory Dashboard.')
@section('hero_subtitle', 'Sign in to manage brands, catalogue pricing, shade variants, incoming retailer orders, and payouts.')

@section('content')
    <h2 class="af-heading">Seller Sign In</h2>
    <p class="af-subheading">Access your factory catalogue, orders, and 21-day payouts.</p>

    @if (session('status'))
        <div class="alert alert-success py-2 px-3 small rounded-3 mb-3" role="alert">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="af-label">Email Address</label>
            <input id="email"
                   type="email"
                   class="form-control af-input @error('email') is-invalid @enderror"
                   name="email"
                   value="{{ old('email') }}"
                   placeholder="factory@company.com"
                   required
                   autocomplete="email"
                   autofocus>
            @error('email')
                <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="af-label">Password</label>
            <div class="af-input-group @error('password') is-invalid @enderror">
                <input id="password"
                       type="password"
                       class="form-control"
                       name="password"
                       placeholder="Enter your password"
                       required
                       autocomplete="current-password">
                <button type="button"
                        class="af-eye-btn"
                        data-password-toggle="#password"
                        aria-label="Show password"
                        aria-pressed="false"
                        title="Show / Hide Password">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            @error('password')
                <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="form-check form-switch m-0">
                <input class="form-check-input"
                       type="checkbox"
                       name="remember"
                       id="remember"
                       {{ old('remember', true) ? 'checked' : '' }}>
                <label class="form-check-label small text-secondary fw-medium" for="remember">
                    Remember me
                </label>
            </div>

            @if (Route::has('password.request'))
                <a class="af-link small" href="{{ route('password.request') }}">
                    Forgot Password?
                </a>
            @endif
        </div>

        <button type="submit" class="af-btn-primary">
            Sign In to Seller Dashboard
        </button>

        <div class="text-center mt-4 pt-3 border-top">
            <span class="small text-secondary">New manufacturer or factory partner?</span>
            <a href="{{ route('register') }}" class="af-link small ms-1">Register your factory &rarr;</a>
        </div>
    </form>
@endsection
