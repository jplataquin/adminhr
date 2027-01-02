<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name') === 'Laravel' ? 'AdminHR' : config('app.name', 'AdminHR') }} — Enterprise Portal</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.scss', 'resources/js/app.js'])

        <style>
            :root {
                --bg-canvas: #070a12;
                --card-bg: rgba(13, 19, 33, 0.65);
                --card-border: rgba(255, 255, 255, 0.09);
                --glow-primary: #3b82f6;
                --glow-accent: #6366f1;
                --glow-cyan: #06b6d4;
            }

            body {
                background-color: var(--bg-canvas);
                color: #f1f5f9;
                font-family: 'Plus Jakarta Sans', 'Figtree', system-ui, -apple-system, sans-serif;
                overflow-x: hidden;
                min-height: 100vh;
            }

            /* Animated ambient background */
            .ambient-wrapper {
                position: fixed;
                inset: 0;
                overflow: hidden;
                z-index: 0;
                pointer-events: none;
                background: radial-gradient(circle at 50% 50%, #0d1527 0%, #060911 100%);
            }

            .ambient-orb {
                position: absolute;
                border-radius: 50%;
                filter: blur(100px);
                will-change: transform;
                opacity: 0.42;
            }

            .orb-1 {
                top: 10%;
                left: 15%;
                width: 520px;
                height: 520px;
                background: radial-gradient(circle, var(--glow-primary) 0%, rgba(59, 130, 246, 0) 70%);
                animation: floatOrb1 20s ease-in-out infinite alternate;
            }

            .orb-2 {
                bottom: 12%;
                right: 15%;
                width: 580px;
                height: 580px;
                background: radial-gradient(circle, var(--glow-accent) 0%, rgba(99, 102, 241, 0) 70%);
                animation: floatOrb2 24s ease-in-out infinite alternate;
            }

            .orb-3 {
                top: 45%;
                left: 55%;
                width: 440px;
                height: 440px;
                background: radial-gradient(circle, var(--glow-cyan) 0%, rgba(6, 182, 212, 0) 70%);
                animation: floatOrb3 28s ease-in-out infinite alternate;
            }

            .ambient-grid {
                position: absolute;
                inset: 0;
                background-image: 
                    linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
                background-size: 56px 56px;
                mask-image: radial-gradient(ellipse 75% 65% at 50% 50%, #000 25%, transparent 80%);
                -webkit-mask-image: radial-gradient(ellipse 75% 65% at 50% 50%, #000 25%, transparent 80%);
                animation: gridDrift 25s linear infinite;
            }

            @keyframes floatOrb1 {
                0% { transform: translate(0, 0) scale(1); }
                50% { transform: translate(140px, 90px) scale(1.12); }
                100% { transform: translate(-70px, 150px) scale(0.96); }
            }

            @keyframes floatOrb2 {
                0% { transform: translate(0, 0) scale(1); }
                50% { transform: translate(-150px, -70px) scale(1.08); }
                100% { transform: translate(90px, -110px) scale(0.92); }
            }

            @keyframes floatOrb3 {
                0% { transform: translate(0, 0) scale(0.95); }
                50% { transform: translate(-90px, 120px) scale(1.15); }
                100% { transform: translate(110px, -60px) scale(1.02); }
            }

            @keyframes gridDrift {
                0% { transform: translateY(0); }
                100% { transform: translateY(56px); }
            }

            /* Content Layer */
            .page-layout {
                position: relative;
                z-index: 1;
                min-height: 100vh;
                display: flex;
                flex-direction: column;
            }

            /* Header */
            .corporate-header {
                backdrop-filter: blur(12px);
                border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            }

            .brand-lockup {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                text-decoration: none;
                color: #ffffff;
            }

            .brand-name {
                font-size: 1.25rem;
                font-weight: 700;
                letter-spacing: -0.02em;
            }

            .brand-name span {
                color: #38bdf8;
                font-weight: 800;
            }

            /* Portal Cards */
            .portal-card {
                background: var(--card-bg);
                backdrop-filter: blur(28px) saturate(180%);
                -webkit-backdrop-filter: blur(28px) saturate(180%);
                border: 1px solid var(--card-border);
                border-radius: 20px;
                padding: 2.5rem 2rem;
                box-shadow: 
                    0 20px 60px -15px rgba(0, 0, 0, 0.65),
                    0 0 40px -15px rgba(59, 130, 246, 0.12);
                transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
                display: flex;
                flex-direction: column;
                height: 100%;
            }

            .portal-card:hover {
                transform: translateY(-4px);
                border-color: rgba(56, 189, 248, 0.35);
                box-shadow: 
                    0 30px 70px -15px rgba(0, 0, 0, 0.75),
                    0 0 50px -10px rgba(56, 189, 248, 0.22);
            }

            .portal-icon-box {
                width: 58px;
                height: 58px;
                border-radius: 16px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: rgba(255, 255, 255, 0.04);
                border: 1px solid rgba(255, 255, 255, 0.08);
            }

            .status-pill {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                padding: 0.4rem 0.95rem;
                border-radius: 9999px;
                font-size: 0.78rem;
                font-weight: 600;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                background: rgba(14, 165, 233, 0.08);
                color: #38bdf8;
                border: 1px solid rgba(56, 189, 248, 0.22);
            }

            .status-pulse {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background-color: #38bdf8;
                box-shadow: 0 0 10px #38bdf8;
                animation: pulseGlow 2s infinite ease-in-out;
            }

            @keyframes pulseGlow {
                0%, 100% { opacity: 1; transform: scale(1); }
                50% { opacity: 0.4; transform: scale(0.85); }
            }

            .hero-heading {
                font-size: clamp(2.25rem, 4.5vw, 3.25rem);
                font-weight: 800;
                letter-spacing: -0.03em;
                line-height: 1.15;
                color: #ffffff;
            }

            .hero-heading .text-gradient {
                background: linear-gradient(135deg, #60a5fa 0%, #38bdf8 50%, #818cf8 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }

            .hero-tagline {
                font-size: 1.05rem;
                color: #94a3b8;
                letter-spacing: -0.01em;
            }

            /* Buttons */
            .btn-corporate-primary {
                background: linear-gradient(135deg, #2563eb, #1d4ed8);
                color: #ffffff;
                font-weight: 600;
                padding: 0.75rem 1.75rem;
                border-radius: 12px;
                border: 1px solid rgba(255, 255, 255, 0.15);
                box-shadow: 0 4px 18px rgba(37, 99, 235, 0.35);
                transition: all 0.2s ease;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
                text-decoration: none;
            }

            .btn-corporate-primary:hover {
                background: linear-gradient(135deg, #1d4ed8, #1e40af);
                color: #ffffff;
                transform: translateY(-1px);
                box-shadow: 0 8px 24px rgba(37, 99, 235, 0.48);
            }

            .btn-corporate-ghost {
                background: rgba(255, 255, 255, 0.04);
                color: #e2e8f0;
                font-weight: 600;
                padding: 0.75rem 1.75rem;
                border-radius: 12px;
                border: 1px solid rgba(255, 255, 255, 0.12);
                transition: all 0.2s ease;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
                text-decoration: none;
            }

            .btn-corporate-ghost:hover {
                background: rgba(255, 255, 255, 0.08);
                color: #ffffff;
                border-color: rgba(255, 255, 255, 0.22);
                transform: translateY(-1px);
            }

            /* Footer */
            .corporate-footer {
                border-top: 1px solid rgba(255, 255, 255, 0.04);
                color: #64748b;
                font-size: 0.8rem;
                letter-spacing: 0.02em;
            }
        </style>
    </head>
    <body class="antialiased">
        <!-- Ambient animated backdrop -->
        <div class="ambient-wrapper" aria-hidden="true">
            <div class="ambient-orb orb-1"></div>
            <div class="ambient-orb orb-2"></div>
            <div class="ambient-orb orb-3"></div>
            <div class="ambient-grid"></div>
        </div>

        <!-- Foreground layout -->
        <div class="page-layout">
            <!-- Navigation Header -->
            <header class="corporate-header py-3">
                <div class="container d-flex justify-content-between align-items-center">
                    <a href="{{ url('/') }}" class="brand-lockup">
                        <svg width="34" height="34" viewBox="0 0 38 38" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect width="38" height="38" rx="10" fill="url(#adminhrGrad)" />
                            <path d="M19 8L28 12.5V19.5C28 24.8 24.2 29.7 19 31C13.8 29.7 10 24.8 10 19.5V12.5L19 8Z" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                            <path d="M15 19.5L18 22.5L23 16.5" stroke="#38bdf8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            <defs>
                                <linearGradient id="adminhrGrad" x1="0" y1="0" x2="38" y2="38" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#0f172a"/>
                                    <stop offset="0.6" stop-color="#1e293b"/>
                                    <stop offset="1" stop-color="#1e3a8a"/>
                                </linearGradient>
                            </defs>
                        </svg>
                        <span class="brand-name">Admin<span>HR</span></span>
                    </a>

                    @if (Route::has('login'))
                        <nav class="d-flex align-items-center gap-2">
                            <a href="{{ Auth::guard('employee')->check() ? route('portal.dashboard') : route('portal.login') }}" class="btn-corporate-ghost btn-sm px-3 py-2">
                                <i class="bi bi-person-badge me-1"></i>
                                <span>Employee Portal</span>
                            </a>
                            @auth
                                <a href="{{ url('/dashboard') }}" class="btn-corporate-primary btn-sm px-3 py-2">
                                    <span>Dashboard</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="btn-corporate-primary btn-sm px-3 py-2">
                                    Admin Sign In
                                </a>
                            @endauth
                        </nav>
                    @endif
                </div>
            </header>

            <!-- Hero Section with Dual Portal Cards -->
            <main class="flex-grow-1 d-flex flex-column justify-content-center py-5">
                <div class="container py-4">
                    <!-- Heading -->
                    <div class="text-center mb-5">
                        <div class="mb-3">
                            <div class="status-pill">
                                <span class="status-pulse"></span>
                                Enterprise Workspace
                            </div>
                        </div>

                        <h1 class="hero-heading mb-3">
                            Welcome to Admin<span class="text-gradient">HR</span>
                        </h1>

                        <p class="hero-tagline mx-auto" style="max-width: 620px;">
                            Workforce Management, Financial Ledger Operations &amp; Employee Self-Service
                        </p>
                    </div>

                    <!-- Dual Portal Cards Section -->
                    <div class="row g-4 justify-content-center">
                        <!-- Employee Portal Card -->
                        <div class="col-lg-5 col-md-6">
                            <div class="portal-card h-100">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="portal-icon-box">
                                        <i class="bi bi-person-badge fs-3 text-info"></i>
                                    </div>
                                    <span class="badge bg-info-subtle text-info border border-info border-opacity-25 px-3 py-2 rounded-pill">
                                        Self-Service
                                    </span>
                                </div>

                                <h3 class="h4 fw-bold text-white mb-2">Employee Portal</h3>
                                <p class="text-secondary small mb-4 flex-grow-1">
                                    Submit leave applications, track real-time approval status, download payroll payslips, and manage subordinate requests.
                                </p>

                                <ul class="list-unstyled mb-4 small text-secondary">
                                    <li class="d-flex align-items-center gap-2 mb-2">
                                        <i class="bi bi-calendar-check text-info"></i>
                                        <span>File &amp; Track Leave Applications</span>
                                    </li>
                                    <li class="d-flex align-items-center gap-2 mb-2">
                                        <i class="bi bi-receipt text-info"></i>
                                        <span>Digital Salary Payslips</span>
                                    </li>
                                    <li class="d-flex align-items-center gap-2">
                                        <i class="bi bi-people text-info"></i>
                                        <span>Supervisor Approvals &amp; Actualization</span>
                                    </li>
                                </ul>

                                <a href="{{ Auth::guard('employee')->check() ? route('portal.dashboard') : route('portal.login') }}" class="btn-corporate-primary w-100 py-3 justify-content-center">
                                    <i class="bi bi-box-arrow-in-right me-1"></i>
                                    <span>{{ Auth::guard('employee')->check() ? 'Enter Employee Portal' : 'Access Employee Portal' }}</span>
                                </a>
                            </div>
                        </div>

                        <!-- Admin System Card -->
                        <div class="col-lg-5 col-md-6">
                            <div class="portal-card h-100">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="portal-icon-box">
                                        <i class="bi bi-shield-lock fs-3 text-primary"></i>
                                    </div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill">
                                        Administrative
                                    </span>
                                </div>

                                <h3 class="h4 fw-bold text-white mb-2">Admin System</h3>
                                <p class="text-secondary small mb-4 flex-grow-1">
                                    Comprehensive enterprise management for HR administrators, accountants, and executives with multi-tier review controls.
                                </p>

                                <ul class="list-unstyled mb-4 small text-secondary">
                                    <li class="d-flex align-items-center gap-2 mb-2">
                                        <i class="bi bi-person-lines-fill text-primary"></i>
                                        <span>Personnel Records &amp; Compensation</span>
                                    </li>
                                    <li class="d-flex align-items-center gap-2 mb-2">
                                        <i class="bi bi-journal-bookmark text-primary"></i>
                                        <span>Organizational Ledgers &amp; Accounts</span>
                                    </li>
                                    <li class="d-flex align-items-center gap-2">
                                        <i class="bi bi-check2-circle text-primary"></i>
                                        <span>Review &amp; Authorization Workflow</span>
                                    </li>
                                </ul>

                                @auth
                                    <a href="{{ url('/dashboard') }}" class="btn-corporate-ghost w-100 py-3 justify-content-center">
                                        <span>Go to Admin Dashboard</span>
                                        <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="btn-corporate-ghost w-100 py-3 justify-content-center">
                                        <i class="bi bi-lock me-1"></i>
                                        <span>Admin Sign In</span>
                                    </a>
                                @endauth
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            <!-- Footer -->
            <footer class="corporate-footer py-3 text-center">
                <div class="container">
                    &copy; {{ date('Y') }} AdminHR Operations. All rights reserved.
                </div>
            </footer>
        </div>
    </body>
</html>
