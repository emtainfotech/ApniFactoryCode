<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Seller Portal — Apni Factory')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">

    <style>
        :root {
            --af-brand: #C81E1E;
            --af-brand-dark: #991B1B;
            --af-brand-soft: rgba(200, 30, 30, 0.08);
            --af-ink: #0F172A;
            --af-muted: #64748B;
            --af-border: #E2E8F0;
            --af-surface: #FFFFFF;
            --af-bg: #F1F5F9;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--af-bg);
            color: var(--af-ink);
            -webkit-font-smoothing: antialiased;
        }

        .af-auth-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr;
        }

        @media (min-width: 992px) {
            .af-auth-shell {
                grid-template-columns: 440px 1fr;
            }
        }

        @media (min-width: 1200px) {
            .af-auth-shell {
                grid-template-columns: 480px 1fr;
            }
        }

        /* Left Showcase Panel */
        .af-brand-panel {
            display: none;
            position: relative;
            overflow: hidden;
            background: linear-gradient(155deg, #0F172A 0%, #1E293B 55%, #3B0D0C 100%);
            color: #F8FAFC;
            padding: 44px 40px;
            flex-direction: column;
            justify-content: space-between;
        }

        @media (min-width: 992px) {
            .af-brand-panel {
                display: flex;
            }
        }

        .af-brand-panel::before {
            content: "";
            position: absolute;
            top: -120px;
            right: -120px;
            width: 340px;
            height: 340px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(220, 38, 38, 0.28) 0%, rgba(220, 38, 38, 0) 70%);
            pointer-events: none;
        }

        .af-brand-logo-box {
            display: inline-flex;
            align-items: center;
            background: #FFFFFF;
            padding: 10px 18px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.22);
        }

        .af-brand-logo-box img {
            height: 38px;
            width: auto;
            display: block;
            object-fit: contain;
        }

        .af-portal-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 28px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.03em;
            color: #FCA5A5;
        }

        .af-hero-title {
            margin-top: 16px;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.24;
            color: #FFFFFF;
            letter-spacing: -0.02em;
        }

        .af-hero-subtitle {
            margin-top: 12px;
            font-size: 14px;
            line-height: 1.65;
            color: #CBD5E1;
        }

        .af-feature-list {
            margin-top: 28px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .af-feature-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 13px 14px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.09);
        }

        .af-feature-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: rgba(220, 38, 38, 0.22);
            color: #FCA5A5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .af-feature-item h6 {
            margin: 0 0 2px 0;
            font-size: 13.5px;
            font-weight: 700;
            color: #FFFFFF;
        }

        .af-feature-item p {
            margin: 0;
            font-size: 12px;
            line-height: 1.45;
            color: #94A3B8;
        }

        .af-panel-footer {
            font-size: 12px;
            color: #94A3B8;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 16px;
        }

        /* Right Form Workspace */
        .af-form-workspace {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px 36px;
        }

        @media (min-width: 768px) {
            .af-form-workspace {
                padding: 36px 32px;
            }
        }

        .af-mobile-brandbar {
            width: 100%;
            max-width: 680px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .af-mobile-brandbar img {
            height: 34px;
            width: auto;
        }

        .af-auth-card {
            width: 100%;
            max-width: @yield('card_max_width', '500px');
            background: var(--af-surface);
            border: 1px solid var(--af-border);
            border-radius: 18px;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }

        .af-auth-card-inner {
            padding: 24px 20px 26px;
        }

        @media (min-width: 576px) {
            .af-auth-card-inner {
                padding: 32px 34px 34px;
            }
        }

        /* Segmented Login / Register Switcher */
        .af-mode-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            padding: 5px;
            background: #F1F5F9;
            border-radius: 11px;
            margin-bottom: 24px;
        }

        .af-mode-tab {
            text-align: center;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--af-muted);
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .af-mode-tab:hover {
            color: var(--af-ink);
        }

        .af-mode-tab.active {
            background: #FFFFFF;
            color: var(--af-brand);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        }

        .af-heading {
            font-size: 22px;
            font-weight: 800;
            color: var(--af-ink);
            letter-spacing: -0.02em;
            margin: 0 0 4px;
        }

        .af-subheading {
            font-size: 13.5px;
            color: var(--af-muted);
            margin: 0 0 22px;
        }

        .af-section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--af-brand);
            margin: 6px 0 12px;
            padding-bottom: 6px;
            border-bottom: 1px dashed #E2E8F0;
        }

        .af-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .af-optional-tag {
            font-size: 11px;
            font-weight: 500;
            color: #94A3B8;
        }

        .af-input,
        .af-select {
            height: 44px;
            border-radius: 10px;
            border: 1.5px solid #CBD5E1;
            font-size: 14px;
            color: var(--af-ink);
            background-color: #FFFFFF;
            padding-left: 13px;
            padding-right: 13px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .af-input:focus,
        .af-select:focus {
            border-color: var(--af-brand);
            box-shadow: 0 0 0 3.5px rgba(200, 30, 30, 0.12);
            outline: none;
        }

        .af-input[readonly] {
            background-color: #F8FAFC;
            color: #334155;
        }

        /* Input group with action or password eye toggle */
        .af-input-group {
            position: relative;
            display: flex;
            align-items: stretch;
            border: 1.5px solid #CBD5E1;
            border-radius: 10px;
            background: #FFFFFF;
            overflow: hidden;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .af-input-group:focus-within {
            border-color: var(--af-brand);
            box-shadow: 0 0 0 3.5px rgba(200, 30, 30, 0.12);
        }

        .af-input-group.is-invalid {
            border-color: #DC2626;
        }

        .af-input-group .form-control {
            flex: 1 1 auto;
            min-width: 0;
            width: 1%;
            border: 0 !important;
            box-shadow: none !important;
            height: 42px;
            font-size: 14px;
            padding-left: 13px;
            background: transparent;
        }

        .af-eye-btn {
            flex-shrink: 0;
            border: 0;
            background: transparent;
            color: #64748B;
            padding: 0 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .af-eye-btn:hover {
            color: var(--af-ink);
            background-color: #F8FAFC;
        }

        .af-inline-action-btn {
            flex-shrink: 0;
            border: 0;
            border-left: 1px solid #E2E8F0;
            background: #F8FAFC;
            color: var(--af-ink);
            font-size: 12.5px;
            font-weight: 700;
            padding: 0 15px;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .af-inline-action-btn:hover:not(:disabled) {
            background: var(--af-brand);
            color: #FFFFFF;
        }

        .af-inline-action-btn.is-verified,
        .af-inline-action-btn.btn-success {
            background: #16A34A !important;
            color: #FFFFFF !important;
            border-left-color: #16A34A;
        }

        .af-btn-primary {
            width: 100%;
            height: 46px;
            border: 0;
            border-radius: 11px;
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
            letter-spacing: 0.01em;
            box-shadow: 0 6px 18px rgba(185, 28, 28, 0.25);
            cursor: pointer;
            transition: transform 0.12s ease, box-shadow 0.15s ease;
        }

        .af-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(185, 28, 28, 0.3);
            color: #FFFFFF;
        }

        .af-btn-primary:active {
            transform: translateY(0);
        }

        .af-status-hint {
            display: block;
            margin-top: 5px;
            font-size: 12px;
            font-weight: 600;
            min-height: 16px;
        }

        .af-otp-box {
            margin-top: 8px;
            padding: 8px;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .af-otp-box .form-control {
            height: 36px;
            font-size: 13.5px;
            border-radius: 8px;
        }

        .af-otp-box .btn {
            height: 36px;
            font-size: 12.5px;
            font-weight: 700;
            border-radius: 8px;
            white-space: nowrap;
        }

        .af-link {
            color: var(--af-brand);
            font-weight: 600;
            text-decoration: none;
        }

        .af-link:hover {
            color: var(--af-brand-dark);
            text-decoration: underline;
        }
    </style>
    @stack('head')
</head>
<body>
    <div class="af-auth-shell">
        <aside class="af-brand-panel">
            <div>
                <div class="af-brand-logo-box">
                    <img src="{{ asset('img/Apni-Factory-3.png') }}" alt="Apni Factory">
                </div>

                <div class="af-portal-pill">
                    <span>SELLER &amp; FACTORY PORTAL</span>
                </div>

                <h1 class="af-hero-title">
                    @yield('hero_title', 'Grow your factory distribution across India.')
                </h1>
                <p class="af-hero-subtitle">
                    @yield('hero_subtitle', 'Connect directly with paint & hardware retailers, manage product SKUs with custom shades, and track transparent factory payouts.')
                </p>

                <div class="af-feature-list">
                    <div class="af-feature-item">
                        <div class="af-feature-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                        </div>
                        <div>
                            <h6>Instant GST &amp; OTP Verification</h6>
                            <p>Auto-fill company details via GSTIN with verified email &amp; WhatsApp OTP.</p>
                        </div>
                    </div>

                    <div class="af-feature-item">
                        <div class="af-feature-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                        </div>
                        <div>
                            <h6>Smart Catalogue &amp; Box Packings</h6>
                            <p>Manage brands, shades, pack sizes &amp; piece counts from one dashboard.</p>
                        </div>
                    </div>

                    <div class="af-feature-item">
                        <div class="af-feature-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 5c-1.5 0-2.8 1.4-3 2-3.5-1.5-11-.3-11 5 0 1.8 0 3 2 4.5V20h4v-2h3v2h4v-4c1-.5 1.7-1 2-2h2v-4h-2c0-1-.5-1.5-1-2V5z"/><path d="M2 9v1c0 1.1.9 2 2 2h1"/></svg>
                        </div>
                        <div>
                            <h6>Direct Orders &amp; 21-Day Settlements</h6>
                            <p>Real-time order notifications, invoices, credit notes &amp; bank payouts.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="af-panel-footer">
                &copy; {{ date('Y') }} Apni Factory &bull; Bharat Jodo Manufacturing Network
            </div>
        </aside>

        <main class="af-form-workspace">
            <div class="af-mobile-brandbar d-lg-none">
                <a href="{{ url('/') }}" class="d-inline-flex align-items-center bg-white px-3 py-2 rounded-3 border">
                    <img src="{{ asset('img/Apni-Factory-3.png') }}" alt="Apni Factory">
                </a>
                <span class="badge bg-light text-danger border border-danger-subtle fw-semibold px-2 py-2">
                    Seller Portal
                </span>
            </div>

            <div class="af-auth-card">
                <div class="af-auth-card-inner">
                    <div class="af-mode-tabs">
                        <a href="{{ route('login') }}"
                           class="af-mode-tab {{ request()->routeIs('login') || request()->is('seller/login') ? 'active' : '' }}">
                            Seller Login
                        </a>
                        <a href="{{ route('register') }}"
                           class="af-mode-tab {{ request()->routeIs('register') ? 'active' : '' }}">
                            Register Factory
                        </a>
                    </div>

                    @yield('content')
                </div>
            </div>
        </main>
    </div>

    <script src="{{ asset('js/jquery.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    <script>
        (function () {
            const eyeOpenSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
            const eyeOffSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>';

            document.addEventListener('click', function (e) {
                const btn = e.target.closest('[data-password-toggle]');
                if (!btn) return;
                e.preventDefault();
                const targetSelector = btn.getAttribute('data-password-toggle');
                const input = document.querySelector(targetSelector);
                if (!input) return;

                const isHidden = input.getAttribute('type') === 'password';
                input.setAttribute('type', isHidden ? 'text' : 'password');
                btn.innerHTML = isHidden ? eyeOffSvg : eyeOpenSvg;
                btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
