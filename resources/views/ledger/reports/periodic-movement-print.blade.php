<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print - Periodic Movement Report - {{ $selectedLedgerType->text }}</title>

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #111827;
            background-color: #f3f4f6;
            margin: 0;
            padding: 20px;
        }

        .no-print {
            margin-bottom: 20px;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1000px;
            margin: 0 auto 16px auto;
            padding: 10px 18px;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 500;
            border-radius: 4px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease-in-out;
        }

        .btn-primary {
            background-color: #0d6efd;
            color: #ffffff;
            border-color: #0d6efd;
        }

        .btn-primary:hover {
            background-color: #0b5ed7;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: #ffffff;
            border-color: #6c757d;
        }

        .btn-secondary:hover {
            background-color: #5c636a;
        }

        .print-container {
            max-width: 1000px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 36px 40px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
        }

        .report-header {
            border-bottom: 2px solid #111827;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }

        .header-title-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }

        .report-title {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 0;
            color: #111827;
        }

        .report-subtitle {
            font-size: 11px;
            color: #4b5563;
            margin: 4px 0 0 0;
        }

        .report-meta {
            text-align: right;
            font-size: 10.5px;
            color: #4b5563;
            line-height: 1.5;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            padding: 10px 14px;
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 11px;
        }

        .meta-item strong {
            display: block;
            font-size: 10px;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 2px;
        }

        .meta-item span {
            font-weight: 600;
            color: #111827;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: 600;
            border-radius: 3px;
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            margin-left: 6px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        th, td {
            padding: 7px 10px;
            border: 1px solid #d1d5db;
            vertical-align: middle;
        }

        th {
            background-color: #1f2937;
            color: #ffffff;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.3px;
        }

        tr:nth-child(even) td {
            background-color: #f9fafb;
        }

        .text-end {
            text-align: right;
        }

        .font-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .fw-bold {
            font-weight: 700;
        }

        .text-success {
            color: #059669;
        }

        .text-danger {
            color: #dc2626;
        }

        tfoot tr td {
            background-color: #f3f4f6 !important;
            font-weight: 700;
            border-top: 2px solid #111827;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #ffffff !important;
                padding: 0 !important;
                color: #000000 !important;
            }

            .print-container {
                max-width: 100% !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }

            th {
                background-color: #111827 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            tr:nth-child(even) td {
                background-color: #f9fafb !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            tfoot tr td {
                background-color: #f3f4f6 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            @page {
                size: A4 portrait;
                margin: 12mm 15mm;
            }
        }
    </style>
</head>
<body>
    <!-- Top Action Toolbar (Non-printing) -->
    <div class="toolbar no-print">
        <div style="display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-printer text-primary" style="font-size: 18px;"></i>
            <span style="font-weight: 600; font-size: 13px;">Print Preview: Periodic Movement Report</span>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-secondary" onclick="window.close()">
                <i class="bi bi-x-lg"></i> Close
            </button>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer"></i> Print
            </button>
        </div>
    </div>

    <!-- Printable Report Container -->
    <div class="print-container">
        <!-- Header -->
        <div class="report-header">
            <div class="header-title-row">
                <div>
                    <h1 class="report-title">Periodic Movement Report</h1>
                    <p class="report-subtitle">
                        Financial movement statement for selected ledger type and period.
                        @if(!empty($onlyWithEmployee))
                            <span class="badge">Mapped Employees Only</span>
                        @endif
                        @if(!empty($hideZero))
                            <span class="badge">Zero Balances Excluded</span>
                        @endif
                    </p>
                </div>
                <div class="report-meta">
                    <div><strong>Generated:</strong> {{ now()->format('M d, Y h:i A') }}</div>
                    <div><strong>Printed By:</strong> {{ auth()->user()->name }}</div>
                </div>
            </div>
        </div>

        <!-- Meta Grid -->
        <div class="meta-grid">
            <div class="meta-item">
                <strong>Ledger Type</strong>
                <span>{{ $selectedLedgerType->text }}</span>
            </div>
            <div class="meta-item">
                <strong>Period Range</strong>
                <span>{{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} &mdash; {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</span>
            </div>
            <div class="meta-item">
                <strong>Total Accounts</strong>
                <span>{{ number_format($reportData->count()) }}</span>
            </div>
        </div>

        <!-- Report Table -->
        @if($reportData && $reportData->count() > 0)
            <table>
                <thead>
                    <tr>
                        <th style="width: 36%;">Ledger Account Name</th>
                        <th class="text-end" style="width: 16%;">Previous Balance</th>
                        <th class="text-end" style="width: 16%;">Increased this Period</th>
                        <th class="text-end" style="width: 16%;">Decreased this Period</th>
                        <th class="text-end" style="width: 16%;">Total Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $sumPrev = 0;
                        $sumCredit = 0;
                        $sumDebit = 0;
                        $sumTotal = 0;
                    @endphp
                    @foreach($reportData as $row)
                        @php
                            $sumPrev += $row['prev_balance'];
                            $sumCredit += $row['credit'];
                            $sumDebit += $row['debit'];
                            $sumTotal += $row['total'];
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $row['account_name'] }}</td>
                            <td class="text-end font-mono">{{ number_format($row['prev_balance'], 2) }}</td>
                            <td class="text-end font-mono text-success">+{{ number_format($row['credit'], 2) }}</td>
                            <td class="text-end font-mono text-danger">-{{ number_format($row['debit'], 2) }}</td>
                            <td class="text-end font-mono fw-bold">{{ number_format($row['total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="text-end font-mono">{{ number_format($sumPrev, 2) }}</td>
                        <td class="text-end font-mono text-success">+{{ number_format($sumCredit, 2) }}</td>
                        <td class="text-end font-mono text-danger">-{{ number_format($sumDebit, 2) }}</td>
                        <td class="text-end font-mono">{{ number_format($sumTotal, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        @else
            <div style="text-align: center; padding: 40px; color: #6b7280;">
                <p>No records found for the selected criteria.</p>
            </div>
        @endif
    </div>

    <script>
        window.addEventListener('load', () => {
            window.print();
        });
    </script>
</body>
</html>
