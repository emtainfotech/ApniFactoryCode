<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Apni Factory — India's Direct Factory-to-Buyer B2B Manufacturing Network</title>
    <meta name="description" content="Apni Factory connects verified Indian manufacturers directly with B2B buyers. Explore our Mobile App and Seller Portal with GST verification, shade-pack matrix pricing, LR dispatch tracking, and 21-day bank payouts.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --brand-red: #c62828;
            --brand-red-dark: #991b1b;
            --brand-navy: #0f172a;
            --brand-slate: #334155;
            --muted: #64748b;
            --surface: #ffffff;
            --bg-soft: #f8fafc;
            --border: #e2e8f0;
            --accent-emerald: #16a34a;
            --accent-amber: #d97706;
            --accent-indigo: #4f46e5;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--brand-navy);
            background: var(--surface);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 22px;
        }

        /* Navbar */
        .af-nav {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
        }
        .af-nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 74px;
            gap: 16px;
        }
        .af-logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .af-logo img {
            height: 44px;
            width: auto;
            object-fit: contain;
        }
        .af-logo-tag {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--brand-red);
            background: #fef2f2;
            padding: 3px 9px;
            border-radius: 999px;
            border: 1px solid #fecaca;
        }
        .af-nav-links {
            display: flex;
            align-items: center;
            gap: 26px;
            font-size: 14px;
            font-weight: 600;
            color: var(--brand-slate);
        }
        .af-nav-links a:hover { color: var(--brand-red); }
        .af-nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 700;
            font-size: 14px;
            padding: 10px 18px;
            border-radius: 10px;
            transition: all 0.2s ease;
            cursor: pointer;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .btn-outline {
            border-color: #cbd5e1;
            color: var(--brand-navy);
            background: #fff;
        }
        .btn-outline:hover {
            border-color: var(--brand-navy);
            background: var(--bg-soft);
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--brand-red), var(--brand-red-dark));
            color: #fff;
            box-shadow: 0 6px 18px rgba(198, 40, 40, 0.25);
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(198, 40, 40, 0.32);
        }
        .btn-dark {
            background: var(--brand-navy);
            color: #fff;
        }
        .btn-dark:hover { background: #1e293b; }
        .btn-lg {
            padding: 13px 24px;
            font-size: 15px;
            border-radius: 12px;
        }

        /* Hero */
        .af-hero {
            background:
                radial-gradient(circle at 88% 15%, rgba(198, 40, 40, 0.08), transparent 40%),
                radial-gradient(circle at 10% 80%, rgba(79, 70, 229, 0.07), transparent 45%),
                linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            padding: 64px 0 74px;
            border-bottom: 1px solid var(--border);
        }
        .af-hero-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 44px;
            align-items: center;
        }
        .af-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #fef2f2;
            color: var(--brand-red);
            border: 1px solid #fecaca;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 6px 14px;
            border-radius: 999px;
            margin-bottom: 18px;
        }
        .af-hero h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(32px, 4.3vw, 50px);
            line-height: 1.12;
            color: var(--brand-navy);
            margin-bottom: 18px;
            letter-spacing: -0.02em;
        }
        .af-hero h1 span { color: var(--brand-red); }
        .af-hero-lead {
            font-size: 17px;
            color: var(--brand-slate);
            margin-bottom: 28px;
            max-width: 600px;
        }
        .af-hero-ctas {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 30px;
        }
        .af-trust-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .af-trust-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 13px;
            font-weight: 600;
            color: var(--brand-navy);
        }
        .af-trust-pill i {
            color: var(--accent-emerald);
            font-size: 15px;
        }

        /* Hero Showcase Card */
        .af-showcase-card {
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 100%);
            color: #fff;
            border-radius: 22px;
            padding: 26px;
            box-shadow: 0 24px 50px rgba(15, 23, 42, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .af-showcase-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }
        .af-showcase-badge {
            background: rgba(22, 163, 74, 0.2);
            color: #86efac;
            border: 1px solid rgba(134, 239, 172, 0.3);
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .af-mini-panels {
            display: grid;
            gap: 12px;
        }
        .af-mini-box {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            padding: 14px 16px;
        }
        .af-mini-box-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 6px;
        }
        .af-mini-box p {
            font-size: 12.5px;
            color: #cbd5e1;
            line-height: 1.5;
        }
        .af-step-bar {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            margin-top: 10px;
        }
        .af-step-chip {
            text-align: center;
            font-size: 10.5px;
            font-weight: 700;
            padding: 6px 4px;
            border-radius: 8px;
            background: rgba(22, 163, 74, 0.18);
            color: #bbf7d0;
            border: 1px solid rgba(134, 239, 172, 0.25);
        }

        /* Sections */
        .af-section { padding: 76px 0; }
        .af-section-alt {
            background: var(--bg-soft);
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }
        .af-section-head {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 48px;
        }
        .af-section-tag {
            display: inline-block;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--brand-red);
            margin-bottom: 10px;
        }
        .af-section-head h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(26px, 3vw, 36px);
            line-height: 1.2;
            margin-bottom: 12px;
            color: var(--brand-navy);
        }
        .af-section-head p {
            font-size: 15.5px;
            color: var(--muted);
        }

        /* Feature Cards */
        .af-cards-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }
        .af-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 26px 24px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .af-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(15, 23, 42, 0.08);
        }
        .af-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 16px;
        }
        .af-card h3 {
            font-size: 17.5px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--brand-navy);
        }
        .af-card p {
            font-size: 14px;
            color: var(--muted);
            line-height: 1.6;
        }

        /* Split App & Portal Highlight */
        .af-split {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 28px;
            align-items: stretch;
        }
        .af-panel-feature {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.04);
        }
        .af-check-list {
            list-style: none;
            margin: 20px 0 26px;
            display: grid;
            gap: 12px;
        }
        .af-check-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 14.5px;
            color: var(--brand-slate);
        }
        .af-check-list li i {
            color: var(--accent-emerald);
            margin-top: 4px;
            flex-shrink: 0;
        }

        /* Workflow Steps */
        .af-steps-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }
        .af-step-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px 20px;
            position: relative;
        }
        .af-step-num {
            display: inline-flex;
            width: 34px;
            height: 34px;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #fef2f2;
            color: var(--brand-red);
            font-weight: 800;
            font-size: 15px;
            margin-bottom: 14px;
        }
        .af-step-card h4 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .af-step-card p {
            font-size: 13.5px;
            color: var(--muted);
        }

        /* CTA Band */
        .af-cta-band {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 65%, #7f1d1d 100%);
            color: #fff;
            border-radius: 22px;
            padding: 46px 38px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }
        .af-cta-band h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(24px, 2.8vw, 32px);
            margin-bottom: 8px;
        }
        .af-cta-band p {
            color: #cbd5e1;
            max-width: 560px;
            font-size: 15px;
        }

        /* Footer */
        .af-footer {
            background: #0f172a;
            color: #cbd5e1;
            padding: 44px 0 28px;
        }
        .af-footer-top {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 28px;
            padding-bottom: 28px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .af-footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 22px;
            font-size: 14px;
        }
        .af-footer-links a:hover { color: #fff; }
        .af-footer-bottom {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-top: 20px;
            font-size: 13px;
            color: #94a3b8;
        }

        @media (max-width: 992px) {
            .af-hero-grid, .af-split { grid-template-columns: 1fr; }
            .af-cards-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .af-steps-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .af-nav-links { display: none; }
        }
        @media (max-width: 640px) {
            .af-cards-3, .af-steps-4, .af-trust-grid { grid-template-columns: 1fr; }
            .af-logo-tag { display: none; }
            .af-cta-band { padding: 32px 22px; }
        }
    </style>
</head>
<body>

    <!-- Top Navigation -->
    <header class="af-nav">
        <div class="container af-nav-inner">
            <a href="{{ url('/') }}" class="af-logo">
                <img src="{{ asset('img/Apni-Factory-3.png') }}"
                     onerror="this.onerror=null;this.src='{{ asset('public/img/Apni-Factory-3.png') }}';"
                     alt="Apni Factory">
                <span class="af-logo-tag">Bharat Jodo Network</span>
            </a>

            <nav class="af-nav-links">
                <a href="#usp">Why Apni Factory</a>
                <a href="#platforms">App &amp; Seller Panel</a>
                <a href="#seller-panel">Seller Features</a>
                <a href="#how-it-works">How It Works</a>
            </nav>

            <div class="af-nav-actions">
                <a href="{{ url('/app') }}" class="btn btn-outline">
                    <i class="fa-solid fa-mobile-screen-button"></i> Web App
                </a>
                @auth
                    @if(method_exists(Auth::user(), 'isAdmin') && Auth::user()->isAdmin())
                        <a href="{{ url('/admin') }}" class="btn btn-dark">Admin Panel</a>
                    @endif
                    <a href="{{ url('seller/dashboard') }}" class="btn btn-primary">Seller Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline">Seller Login</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn btn-primary">Register Factory</a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero Banner -->
    <section class="af-hero">
        <div class="container af-hero-grid">
            <div>
                <div class="af-kicker">
                    <i class="fa-solid fa-industry"></i> Factory-Direct B2B Trade Ecosystem
                </div>
                <h1>Connecting Verified <span>Indian Factories</span> Directly with Business Buyers</h1>
                <p class="af-hero-lead">
                    Apni Factory is a specialized B2B marketplace built for manufacturers, paints &amp; coatings brands, industrial suppliers, dealers, and contractors — combining a fast Buyer Mobile App with a complete GST-verified Seller Control Panel.
                </p>

                <div class="af-hero-ctas">
                    @auth
                        <a href="{{ url('seller/dashboard') }}" class="btn btn-primary btn-lg">
                            <i class="fa-solid fa-gauge-high"></i> Open Seller Dashboard
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                            <i class="fa-solid fa-rocket"></i> Register Your Factory
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-outline btn-lg">
                            <i class="fa-solid fa-right-to-bracket"></i> Seller Portal Login
                        </a>
                    @endauth
                    <a href="{{ url('/app') }}" class="btn btn-dark btn-lg">
                        <i class="fa-solid fa-bag-shopping"></i> Launch Buyer App
                    </a>
                </div>

                <div class="af-trust-grid">
                    <div class="af-trust-pill"><i class="fa-solid fa-circle-check"></i> GSTIN-Verified Manufacturers</div>
                    <div class="af-trust-pill"><i class="fa-solid fa-circle-check"></i> Shade &amp; Pack Matrix Ordering</div>
                    <div class="af-trust-pill"><i class="fa-solid fa-circle-check"></i> 21-Day Assured Bank Payouts</div>
                    <div class="af-trust-pill"><i class="fa-solid fa-circle-check"></i> Tax Invoice &amp; LR Tracking</div>
                </div>
            </div>

            <div class="af-showcase-card">
                <div class="af-showcase-top">
                    <div>
                        <div style="font-size: 12px; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Unified Ecosystem</div>
                        <div style="font-size: 18px; font-weight: 800;">Buyer App + Seller Portal</div>
                    </div>
                    <span class="af-showcase-badge"><i class="fa-solid fa-shield-halved me-1"></i> B2B Verified</span>
                </div>

                <div class="af-mini-panels">
                    <div class="af-mini-box">
                        <div class="af-mini-box-title"><i class="fa-solid fa-mobile-screen text-danger"></i> Apni Factory Buyer App (Android &amp; iOS Web)</div>
                        <p>Factory-direct catalogues with live shade color swatches, box/pack counts, MOV validation, seller coupons, PayU checkout, and WhatsApp order alerts.</p>
                    </div>
                    <div class="af-mini-box">
                        <div class="af-mini-box-title"><i class="fa-solid fa-chart-line text-info"></i> Manufacturer Seller Panel</div>
                        <p>Real-time revenue dashboard, bulk Excel SKU uploader, group-wise paint pricing, staff role accounts, city restrictions, and 21-day settlement statements.</p>
                    </div>
                    <div class="af-mini-box">
                        <div class="af-mini-box-title"><i class="fa-solid fa-truck-fast text-success"></i> Live Order &amp; Logistics Tracker</div>
                        <p>Transparent consignment progress with transporter contact, LR / Bilty document, Seller Tax Invoice &amp; optional E-Way Bill.</p>
                        <div class="af-step-bar">
                            <div class="af-step-chip">1. Received</div>
                            <div class="af-step-chip">2. Processing</div>
                            <div class="af-step-chip">3. Dispatch / LR</div>
                            <div class="af-step-chip">4. Delivered</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Core USPs -->
    <section class="af-section" id="usp">
        <div class="container">
            <div class="af-section-head">
                <span class="af-section-tag">Core Application USP</span>
                <h2>Built Specifically for Real Factory Distribution Workflows</h2>
                <p>Unlike generic e-commerce tools, Apni Factory solves multi-shade pricing, pack-quantity conversions, GST compliance, transporter dispatch, and B2B settlements out of the box.</p>
            </div>

            <div class="af-cards-3">
                <div class="af-card">
                    <div class="af-icon-box" style="background: #fef2f2; color: #c62828;">
                        <i class="fa-solid fa-palette"></i>
                    </div>
                    <h3>Shade Group &amp; Pack Matrix</h3>
                    <p>Configure product pricing by shade groups (Gr-0, Gr-1, Accent) and multi-pack sizes (Liters, KG, Pcs/Box) cleanly — built for industrial, paint, and chemical catalogues.</p>
                </div>

                <div class="af-card">
                    <div class="af-icon-box" style="background: #ecfdf5; color: #16a34a;">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                    <h3>GSTIN Verification &amp; Tax Invoices</h3>
                    <p>Automatic GSTIN lookup on registration, HSN-wise CGST/SGST/IGST calculation, optional GST-inclusive factory pricing, and compliant Seller Tax Invoices + E-Way Bills.</p>
                </div>

                <div class="af-card">
                    <div class="af-icon-box" style="background: #eff6ff; color: #2563eb;">
                        <i class="fa-solid fa-money-bill-transfer"></i>
                    </div>
                    <h3>21-Day Dispatch-to-Payout Cycle</h3>
                    <p>Every paid order is tracked transparently from dispatch date to bank settlement, complete with bank UTR references and downloadable Settlement Statements.</p>
                </div>

                <div class="af-card">
                    <div class="af-icon-box" style="background: #fefce8; color: #ca8a04;">
                        <i class="fa-solid fa-truck-ramp-box"></i>
                    </div>
                    <h3>Transporter, LR &amp; Bilty Workflow</h3>
                    <p>Capture transporter name, driver contact, LR number, Bilty PDF, and Tax Invoice before shipping — giving buyers verified dispatch proof on mobile.</p>
                </div>

                <div class="af-card">
                    <div class="af-icon-box" style="background: #f5f3ff; color: #7c3aed;">
                        <i class="fa-solid fa-users-gear"></i>
                    </div>
                    <h3>Factory Team &amp; Staff Accounts</h3>
                    <p>Invite operations managers, billing teams, or dispatch staff under your verified company with role-based access to orders, catalogue, and invoices.</p>
                </div>

                <div class="af-card">
                    <div class="af-icon-box" style="background: #fff1f2; color: #e11d48;">
                        <i class="fa-solid fa-shield-check"></i>
                    </div>
                    <h3>Protected Buyer &amp; Seller Policies</h3>
                    <p>Extended buyer cancellation safety prior to invoice upload, 72-hour seller confirmation SLA, and structured Return &amp; Exchange (RMA) resolution.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Buyer App vs Seller Portal Split -->
    <section class="af-section af-section-alt" id="platforms">
        <div class="container">
            <div class="af-section-head">
                <span class="af-section-tag">Two Powerful Platforms</span>
                <h2>One Connected Experience for Buyers &amp; Manufacturers</h2>
                <p>Explore what buyers experience on the Apni Factory App and what factories control inside the Seller Panel.</p>
            </div>

            <div class="af-split">
                <!-- Buyer Mobile App -->
                <div class="af-panel-feature">
                    <div>
                        <div class="af-icon-box" style="background: #eff6ff; color: #2563eb;">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                        </div>
                        <h3 style="font-size: 22px; font-weight: 800; margin-bottom: 8px;">Apni Factory Buyer Application</h3>
                        <p style="color: var(--muted); font-size: 14.5px;">Fast wholesale ordering on Android phones and our full-featured iOS / Browser Progressive Web App.</p>

                        <ul class="af-check-list">
                            <li><i class="fa-solid fa-circle-check"></i><span><strong>Verified Factory Directory:</strong> Browse companies, trademarks, and live category showcases with auto-generated product collages.</span></li>
                            <li><i class="fa-solid fa-circle-check"></i><span><strong>Visual Shade &amp; Size Popups:</strong> Pick exact colors and pack counts (pcs/box) with transparent per-pack and tax pricing.</span></li>
                            <li><i class="fa-solid fa-circle-check"></i><span><strong>Flipkart-Style Order Tracker:</strong> Follow Order Received → Processing → Out For Delivery → Delivered milestones with LR &amp; invoice downloads.</span></li>
                            <li><i class="fa-solid fa-circle-check"></i><span><strong>PayU Checkout, Coupons &amp; WhatsApp:</strong> Secure online payments, GST billing support, seller offers, and instant WhatsApp/Email updates.</span></li>
                        </ul>
                    </div>

                    <div class="d-flex flex-wrap gap-2" style="display: flex; flex-wrap: wrap; gap: 10px;">
                        <a href="{{ url('/app') }}" class="btn btn-dark">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Open Buyer Web App
                        </a>
                        <a href="{{ route('customer.app-preview') }}" class="btn btn-outline">
                            App Feature Preview
                        </a>
                    </div>
                </div>

                <!-- Seller Panel -->
                <div class="af-panel-feature" id="seller-panel">
                    <div>
                        <div class="af-icon-box" style="background: #fef2f2; color: #c62828;">
                            <i class="fa-solid fa-industry"></i>
                        </div>
                        <h3 style="font-size: 22px; font-weight: 800; margin-bottom: 8px;">Manufacturer &amp; Seller Control Panel</h3>
                        <p style="color: var(--muted); font-size: 14.5px;">Manage your entire factory digital storefront, pricing matrix, order fulfilment, and payouts from one portal.</p>

                        <ul class="af-check-list">
                            <li><i class="fa-solid fa-circle-check"></i><span><strong>Executive Seller Dashboard:</strong> Track paid revenue, monthly sales, pipeline stages, top products, and dispatch document alerts.</span></li>
                            <li><i class="fa-solid fa-circle-check"></i><span><strong>Catalogue &amp; Bulk Excel Tools:</strong> Upload single or bulk products with embedded Excel images, automated 500×500 framing, and offer managers.</span></li>
                            <li><i class="fa-solid fa-circle-check"></i><span><strong>Streamlined Order &amp; Invoice Hub:</strong> Accept orders, upload Seller Invoice + LR/Bilty + E-Way Bill, and access all Settlement Statements.</span></li>
                            <li><i class="fa-solid fa-circle-check"></i><span><strong>Brand, Color, Coupons &amp; City Rules:</strong> Register brands, set Minimum Order Values, restrict non-serviceable cities, and add team staff.</span></li>
                        </ul>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                        @auth
                            <a href="{{ url('seller/dashboard') }}" class="btn btn-primary">
                                <i class="fa-solid fa-gauge-high"></i> Go to Seller Dashboard
                            </a>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-primary">
                                <i class="fa-solid fa-user-plus"></i> Register as Seller
                            </a>
                            <a href="{{ route('login') }}" class="btn btn-outline">
                                Seller Portal Login
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="af-section" id="how-it-works">
        <div class="container">
            <div class="af-section-head">
                <span class="af-section-tag">Simple Onboarding</span>
                <h2>Start Selling Factory-Direct in 4 Clear Steps</h2>
                <p>Designed for verified Indian manufacturers and brand owners ready to scale B2B distribution nationwide.</p>
            </div>

            <div class="af-steps-4">
                <div class="af-step-card">
                    <div class="af-step-num">01</div>
                    <h4>Verify Factory &amp; GSTIN</h4>
                    <p>Sign up with your verified GSTIN, Email &amp; Mobile OTP. Legal name and registered address sync automatically.</p>
                </div>
                <div class="af-step-card">
                    <div class="af-step-num">02</div>
                    <h4>Add Brands &amp; Matrix SKUs</h4>
                    <p>Submit your brand trademarks and publish products with pack sizes, shade groups, and factory pricing.</p>
                </div>
                <div class="af-step-card">
                    <div class="af-step-num">03</div>
                    <h4>Process &amp; Dispatch Orders</h4>
                    <p>Confirm paid orders, generate your Tax Invoice, and upload transporter LR / Bilty &amp; optional E-Way Bill.</p>
                </div>
                <div class="af-step-card">
                    <div class="af-step-num">04</div>
                    <h4>Track 21-Day Bank Payouts</h4>
                    <p>Monitor maturity countdowns, download Admin-issued Settlement Statements, and receive verified UTR transfers.</p>
                </div>
            </div>

            <div style="margin-top: 56px;">
                <div class="af-cta-band">
                    <div>
                        <h2>Take Your Manufacturing Business Digital with Apni Factory</h2>
                        <p>Join verified factories selling directly to B2B buyers with structured pricing, GST compliance, and guaranteed settlement tracking.</p>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                        @auth
                            <a href="{{ url('seller/dashboard') }}" class="btn btn-primary btn-lg">Open Dashboard</a>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Register Factory</a>
                            <a href="{{ route('login') }}" class="btn btn-outline btn-lg" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.28);">Seller Login</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="af-footer">
        <div class="container">
            <div class="af-footer-top">
                <div>
                    <div style="font-size: 18px; font-weight: 800; color: #fff; margin-bottom: 6px;">Apni Factory</div>
                    <div style="font-size: 13.5px; color: #94a3b8;">Bharat Jodo Manufacturing Network &bull; Factory-to-Buyer B2B Commerce</div>
                </div>

                <div class="af-footer-links">
                    <a href="{{ route('login') }}">Seller Login</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}">Seller Registration</a>
                    @endif
                    <a href="{{ url('/app') }}">Buyer Web App</a>
                    <a href="{{ url('/TermsAndCondition') }}">Terms &amp; Conditions</a>
                    <a href="mailto:support@apnifactory.com">support@apnifactory.com</a>
                </div>
            </div>

            <div class="af-footer-bottom">
                <span>&copy; {{ date('Y') }} Apni Factory. All rights reserved.</span>
                <span>Seller &amp; Factory Operations Portal</span>
            </div>
        </div>
    </footer>

</body>
</html>
