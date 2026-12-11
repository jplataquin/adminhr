<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Report' }} - {{ config('app.name', 'AdminHR') }}</title>

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.scss', 'resources/js/app.js'])

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
            }
            .report-card {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
            .table-dark {
                --bs-table-bg: #212529 !important;
                --bs-table-color: #fff !important;
            }
        }
    </style>
</head>
<body class="font-sans antialiased min-vh-100 bg-body-tertiary">
    <!-- Non-printing Top Action Bar -->
    <div class="no-print bg-body border-bottom py-2 px-4 shadow-sm mb-4">
        <div class="container-fluid d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-bar-graph text-primary fs-5"></i>
                <span class="fw-semibold">{{ $title ?? 'Report View' }}</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.close()">
                    <i class="bi bi-x-lg me-1"></i>Close
                </button>
                @if(!empty($printUrl))
                    <a href="{{ $printUrl }}" target="_blank" class="btn btn-primary btn-sm" id="topPrintBtn">
                        <i class="bi bi-printer me-1"></i>Print
                    </a>
                @else
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i>Print
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Main Report Body -->
    <main class="container-fluid px-lg-5 pb-5">
        {{ $slot }}
    </main>
</body>
</html>
