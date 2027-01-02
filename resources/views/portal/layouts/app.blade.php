<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Portal' }} - {{ config('app.name', 'AdminHR') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts and styles -->
    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <div class="min-vh-100 bg-body-tertiary">
        <nav class="navbar navbar-expand-lg border-bottom bg-body">
            <div class="container">
                <a class="navbar-brand fw-bold" href="{{ route('portal.dashboard') }}">
                    <i class="bi bi-person-badge me-2"></i>Employee Portal
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#portalNavbar" aria-controls="portalNavbar" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="portalNavbar">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('portal.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('portal.dashboard') }}">
                                <i class="bi bi-speedometer2 me-1"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('portal.leave.*') ? 'active fw-semibold' : '' }}" href="{{ route('portal.leave.index') }}">
                                <i class="bi bi-calendar-range me-1"></i> My Leaves
                            </a>
                        </li>
                        @if(Auth::guard('employee')->user()?->isSupervisor())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('supervisor.*') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('supervisor.dashboard') }}">
                                    <i class="bi bi-people-fill me-1"></i> Supervisor Mode
                                </a>
                            </li>
                        @endif
                    </ul>

                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1"></i>
                                {{ Auth::guard('employee')->user()->full_name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li>
                                    <form method="POST" action="{{ route('portal.logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-1"></i> Log Out
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        @isset($header)
            <header class="bg-body border-bottom mb-4">
                <div class="container py-3">
                    {{ $header }}
                </div>
            </header>
        @endisset

        <main class="py-4">
            <div class="container">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
