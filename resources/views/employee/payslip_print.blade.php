<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip - {{ $employee->full_name }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 9.5px;
            line-height: 1.3;
            color: #111827;
            background-color: #f3f4f6;
            margin: 0;
            padding: 16px;
        }

        .no-print {
            max-width: 105mm;
            margin: 0 auto 12px auto;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .toolbar .btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
        }

        .toolbar .btn-primary {
            background-color: #0d6efd;
            color: #ffffff;
            border-color: #0d6efd;
        }

        .toolbar .btn-primary:hover {
            background-color: #0b5ed7;
        }

        .toolbar .btn-secondary {
            background-color: #ffffff;
            color: #374151;
            border-color: #d1d5db;
        }

        .toolbar .btn-secondary:hover {
            background-color: #f9fafb;
        }

        /* 1/4 A4 Sheet (105mm x 148.5mm) */
        .payslip-sheet {
            width: 105mm;
            max-width: 105mm;
            min-height: 140mm;
            margin: 0 auto;
            background-color: #ffffff;
            border: 1px dashed #6b7280;
            padding: 7mm 6mm;
            box-sizing: border-box;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .sheet-header {
            text-align: center;
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 1.5px solid #111827;
        }

        .sheet-header h1 {
            font-size: 13px;
            font-weight: 700;
            margin: 0 0 2px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sheet-header .period {
            font-size: 9px;
            font-weight: 600;
            color: #374151;
            margin: 0;
        }

        /* Simple Tables */
        table.simple-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        table.simple-table th,
        table.simple-table td {
            border: 1px solid #111827;
            padding: 3.5px 5px;
            font-size: 9px;
            vertical-align: middle;
        }

        table.simple-table th {
            background-color: #f3f4f6;
            font-weight: 600;
            color: #111827;
            text-align: left;
        }

        table.simple-table .section-title {
            background-color: #e5e7eb;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.3px;
            text-align: center;
        }

        table.simple-table .text-end {
            text-align: right;
        }

        table.simple-table .text-center {
            text-align: center;
        }

        table.simple-table .font-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        table.simple-table .fw-bold {
            font-weight: 700;
        }

        .total-row {
            background-color: #f9fafb;
            font-weight: 700;
        }

        .net-summary-table {
            margin-top: 4px;
            margin-bottom: 8px;
        }

        .net-summary-table th {
            background-color: #e5e7eb;
            font-size: 10px;
            font-weight: 700;
        }

        .net-summary-table td {
            background-color: #f9fafb;
            font-size: 11.5px;
        }

        .ack-section {
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px solid #9ca3af;
            display: flex;
            justify-content: space-between;
            font-size: 8px;
            color: #374151;
        }

        @page {
            size: 105mm 148.5mm;
            margin: 4mm;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            .payslip-sheet {
                border: none !important;
                box-shadow: none !important;
                padding: 2mm 3mm !important;
                max-width: 100% !important;
                width: 100% !important;
                min-height: auto !important;
            }

            table.simple-table th,
            table.simple-table td {
                border: 1px solid #000000 !important;
            }

            table.simple-table th,
            table.simple-table .section-title,
            .net-summary-table th,
            .net-summary-table td {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <div class="toolbar">
            <div>
                <strong>Payslip Print Preview</strong>
                <span style="color: #6b7280; font-size: 10px; margin-left: 4px;">(1/4 A4 Size)</span>
            </div>
            <div style="display: flex; gap: 6px;">
                <a href="{{ route('employee.payslip', [$employee->id, $payslip->id]) }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
                <button type="button" onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
    </div>

    <!-- 1/4 A4 Printable Sheet -->
    <div class="payslip-sheet">
        <div class="sheet-header">
            <h1>EMPLOYEE PAYSLIP</h1>
            <div class="period">
                Period: {{ $record ? ($record->date_from->format('M d, Y') . ' — ' . $record->date_to->format('M d, Y')) : 'N/A' }}
            </div>
        </div>

        <!-- Essential Employee Info -->
        <table class="simple-table">
            <tbody>
                <tr>
                    <th style="width: 25%;">Employee</th>
                    <td class="fw-bold" style="width: 75%;">{{ $employee->full_name }}</td>
                </tr>
                <tr>
                    <th>Position</th>
                    <td>{{ $employee->position?->name ?? '-' }} @if($employee->department) &bull; {{ $employee->department->name }} @endif</td>
                </tr>
            </tbody>
        </table>

        <!-- Essential Earnings & Deductions Side-by-Side Simple Tables -->
        <div style="display: flex; gap: 4px; margin-bottom: 4px;">
            <!-- Earnings Table -->
            <table class="simple-table" style="flex: 1; margin-bottom: 0;">
                <thead>
                    <tr>
                        <th colspan="2" class="section-title">Earnings</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Basic Pay</td>
                        <td class="text-end font-mono">₱ {{ number_format($payslip->net_basic, 2) }}</td>
                    </tr>
                    @if((float)$payslip->net_allowance > 0)
                        <tr>
                            <td>Allowance</td>
                            <td class="text-end font-mono">₱ {{ number_format($payslip->net_allowance, 2) }}</td>
                        </tr>
                    @endif
                    @if((float)$payslip->net_overtime > 0)
                        <tr>
                            <td>Overtime</td>
                            <td class="text-end font-mono">₱ {{ number_format($payslip->net_overtime, 2) }}</td>
                        </tr>
                    @endif
                    @if((float)$payslip->days > 0)
                        <tr>
                            <td>Days</td>
                            <td class="text-end font-mono">{{ number_format($payslip->days, 1) }}</td>
                        </tr>
                    @endif
                    <tr class="total-row">
                        <td class="fw-bold">Gross Pay</td>
                        <td class="text-end font-mono fw-bold">₱ {{ number_format($payslip->gross_pay, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Deductions Table -->
            <table class="simple-table" style="flex: 1; margin-bottom: 0;">
                <thead>
                    <tr>
                        <th colspan="2" class="section-title">Deductions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payslip->deductions as $ded)
                        @php
                            $dType = $ded->employeeDeduction?->deductionType;
                            $dName = $dType?->name ?? 'Deduction';
                        @endphp
                        <tr>
                            <td>{{ $dName }}</td>
                            <td class="text-end font-mono">₱ {{ number_format($ded->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="text-center" style="color: #6b7280; padding: 6px;">No deductions</td>
                        </tr>
                    @endforelse
                    <tr class="total-row">
                        <td class="fw-bold">Total Ded.</td>
                        <td class="text-end font-mono fw-bold">₱ {{ number_format($payslip->total_employee_deductions, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Essential Net Take-Home Pay Summary -->
        <table class="simple-table net-summary-table">
            <tbody>
                <tr>
                    <th style="width: 45%;">NET TAKE-HOME PAY</th>
                    <td class="text-end font-mono fw-bold">₱ {{ number_format($payslip->net_pay, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Minimal Acknowledgement Line -->
        <div class="ack-section">
            <span>Received by: ________________________</span>
            <span>Date: ____________</span>
        </div>
    </div>

</body>
</html>
