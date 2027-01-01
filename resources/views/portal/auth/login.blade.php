<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Employee Portal Login - {{ config('app.name', 'AdminHR') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts and styles -->
    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    @php
        $activeTab = (old('employee_id') || session('active_tab') === 'pin' || $errors->has('employee_id') || $errors->has('pin')) ? 'pin' : 'email';
    @endphp

    <div class="min-vh-100 d-flex flex-column justify-content-center align-items-center bg-body-tertiary p-3">
        <div class="card border shadow-sm w-100" style="max-width: 440px;">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <h1 class="h4 fw-bold mb-1">Employee Portal</h1>
                    <p class="text-secondary small">Sign in using your Employee ID or company email</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success d-flex align-items-center mb-3" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <div>{{ session('status') }}</div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger mb-3" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Navigation Tabs -->
                <ul class="nav nav-pills nav-fill mb-3" id="loginTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-2 {{ $activeTab === 'pin' ? 'active' : '' }}" id="pin-tab" data-bs-toggle="pill" data-bs-target="#pin-login" type="button" role="tab" aria-controls="pin-login" aria-selected="{{ $activeTab === 'pin' ? 'true' : 'false' }}">
                            <i class="bi bi-person-badge me-1"></i> ID & PIN
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-2 {{ $activeTab === 'email' ? 'active' : '' }}" id="email-tab" data-bs-toggle="pill" data-bs-target="#email-login" type="button" role="tab" aria-controls="email-login" aria-selected="{{ $activeTab === 'email' ? 'true' : 'false' }}">
                            <i class="bi bi-envelope me-1"></i> Email Link
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="loginTabsContent">
                    <!-- Tab 1: Employee ID & PIN -->
                    <div class="tab-pane fade {{ $activeTab === 'pin' ? 'show active' : '' }}" id="pin-login" role="tabpanel" aria-labelledby="pin-tab">
                        <form method="POST" action="{{ route('portal.login.pin') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="employee_id" class="form-label">Employee ID</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="number" name="employee_id" id="employee_id" class="form-control @error('employee_id') is-invalid @enderror" value="{{ old('employee_id') }}" required placeholder="e.g. 1042">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="pin" class="form-label">Portal PIN</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                                    <input type="password" name="pin" id="pin" class="form-control @error('pin') is-invalid @enderror" required placeholder="6-digit PIN" maxlength="6" minlength="6" pattern="[0-9]{6}" inputmode="numeric">
                                </div>
                                <div class="form-text small text-secondary">Mandatory 6-digit PIN assigned by HR.</div>
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Log In
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Magic Link (Email) -->
                    <div class="tab-pane fade {{ $activeTab === 'email' ? 'show active' : '' }}" id="email-login" role="tabpanel" aria-labelledby="email-tab">
                        <form method="POST" action="{{ route('portal.login.send') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="name@company.com">
                                </div>
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i> Send Magic Link
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top text-center text-secondary small">
                    Forgot your PIN or need help? Contact HR.
                </div>
            </div>
        </div>
    </div>
</body>
</html>
