<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip #{{ $payslip->id }} - {{ $employee->full_name }}</title>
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
            max-width: 800px;
            margin: 0 auto 16px auto;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .toolbar .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            font-size: 12px;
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

        /* Printable Sheet */
        .payslip-sheet {
            max-width: 800px;
            margin: 0 auto;
            background-color: #ffffff;
            border: 1px solid #9ca3af;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .sheet-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #111827;
        }

        .sheet-header h1 {
            font-size: 18px;
            margin: 0 0 4px 0;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .sheet-header .subtitle {
            font-size: 12px;
            color: #4b5563;
            margin: 0;
        }

        /* Simple Table Rules */
        table.simple-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        table.simple-table th,
        table.simple-table td {
            border: 1px solid #9ca3af;
            padding: 6px 10px;
            font-size: 11px;
            vertical-align: middle;
        }

        table.simple-table th {
            background-color: #f3f4f6;
            font-weight: 600;
            color: #111827;
        }

        table.simple-table .section-title {
            background-color: #e5e7eb;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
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

        .net-pay-row {
            background-color: #ecfdf5;
            font-weight: 700;
            font-size: 12px;
        }

        /* Signatures Table */
        .signatures-table {
            margin-top: 24px;
        }

        .signatures-table td {
            height: 60px;
            vertical-align: bottom;
            text-align: center;
        }

        .signatures-table .signature-line {
            border-top: 1px solid #111827;
            margin-top: 36px;
            padding-top: 4px;
            font-weight: 600;
            font-size: 10px;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            .payslip-sheet {
                border: 1px solid #000000 !important;
                box-shadow: none !important;
                padding: 16px !important;
                max-width: 100% !important;
                width: 100% !important;
            }

            table.simple-table th,
            table.simple-table td {
                border: 1px solid #000000 !important;
            }

            table.simple-table th {
                background-color: #eeeeee !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            table.simple-table .section-title {
                background-color: #dddddd !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .net-pay-row {
                background-color: #f0f0f0 !important;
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
                <span style="color: #6b7280; margin-left: 8px;">(Simple Table Format &mdash; {{ $employee->full_name }})</span>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="{{ route('employee.payslip', [$employee->id, $payslip->id]) }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Payslip
                </a>
                <button type="button" onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer"></i> Print Now
                </button>
            </div>
        </div>
    </div>

    <div class="payslip-sheet">
        <div class="sheet-header">
            <h1>Employee Payslip</h1>
            <div class="subtitle">
                Period: {{ $record ? ($record->date_from->format('F d, Y') . ' — ' . $record->date_to->format('F d, Y')) : 'N/A' }}
                &nbsp;|&nbsp; Pay Type: <strong>{{ $record->pay_type ?? 'Regular' }}</strong>
                &nbsp;|&nbsp; Payroll Record #{{ $record->id ?? '-' }}
            </div>
        </div>

        <!-- 1. Employee Information (Simple Table) -->
        <table class="simple-table">
            <thead>
                <tr>
                    <th colspan="4" class="section-title">1. Employee Information</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th style="width: 20%;">Employee ID</th>
                    <td style="width: 30%;">#{{ $employee->id }}</td>
                    <th style="width: 20%;">Employee Name</th>
                    <td style="width: 30%;" class="fw-bold">{{ $employee->full_name }}</td>
                </tr>
                <tr>
                    <th>Department</th>
                    <td>{{ $employee->department?->name ?? '-' }}</td>
                    <th>Division</th>
                    <td>{{ $employee->division?->name ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Position</th>
                    <td>{{ $employee->position?->name ?? '-' }}</td>
                    <th>Employment Status</th>
                    <td>{{ $employee->employment_status }}</td>
                </tr>
                <tr>
                    <th>Rate Type</th>
                    <td style="text-transform: capitalize;">{{ $record ? ($record->employee_rate_type ?: $record->rate_type) : '-' }}</td>
                    <th>Calculation Mode</th>
                    <td>{{ $record->calculation_type ?: 'Standard' }}</td>
                </tr>
            </tbody>
        </table>

        <!-- 2. Earnings and Compensation (Simple Table) -->
        <table class="simple-table">
            <thead>
                <tr>
                    <th colspan="2" class="section-title">2. Earnings &amp; Compensation</th>
                </tr>
                <tr>
                    <th>Description</th>
                    <th class="text-end" style="width: 35%;">Amount (PHP)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Rate / Basic Salary</td>
                    <td class="text-end font-mono">₱ {{ number_format($payslip->gross_basic, 2) }}</td>
                </tr>
                @if($payslip->half_basic !== null)
                    <tr>
                        <td>Half Basic Pay (Cutoff Period)</td>
                        <td class="text-end font-mono">₱ {{ number_format($payslip->half_basic, 2) }}</td>
                    </tr>
                @endif
                <tr>
                    <td>Allowance</td>
                    <td class="text-end font-mono">₱ {{ number_format($payslip->gross_allowance, 2) }}</td>
                </tr>
                @if($payslip->half_allowance !== null)
                    <tr>
                        <td>Half Allowance (Cutoff Period)</td>
                        <td class="text-end font-mono">₱ {{ number_format($payslip->half_allowance, 2) }}</td>
                    </tr>
                @endif
                <tr>
                    <td>{{ ($record && strtolower($record->employee_rate_type ?: $record->rate_type) === 'monthly') ? 'Days Absent' : 'Days Worked' }}</td>
                    <td class="text-end font-mono">{{ number_format($payslip->days, 1) }}</td>
                </tr>
                <tr>
                    <td>Net Basic Pay</td>
                    <td class="text-end font-mono fw-bold">₱ {{ number_format($payslip->net_basic, 2) }}</td>
                </tr>
                <tr>
                    <td>Overtime Pay</td>
                    <td class="text-end font-mono">₱ {{ number_format($payslip->net_overtime, 2) }}</td>
                </tr>
                <tr>
                    <td>Net Allowance</td>
                    <td class="text-end font-mono">₱ {{ number_format($payslip->net_allowance, 2) }}</td>
                </tr>
                @if($payslip->taxable_income !== null)
                    <tr>
                        <td>Taxable Income (Basis)</td>
                        <td class="text-end font-mono">₱ {{ number_format($payslip->taxable_income, 2) }}</td>
                    </tr>
                @endif
                <tr class="total-row">
                    <td class="fw-bold">TOTAL GROSS PAY</td>
                    <td class="text-end font-mono fw-bold">₱ {{ number_format($payslip->gross_pay, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- 3. Deductions Breakdown (Simple Table) -->
        <table class="simple-table">
            <thead>
                <tr>
                    <th colspan="3" class="section-title">3. Itemized Deductions</th>
                </tr>
                <tr>
                    <th>Deduction Item</th>
                    <th class="text-end" style="width: 30%;">Employee Share (PHP)</th>
                    <th class="text-end" style="width: 30%;">Employer Share (PHP)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payslip->deductions as $ded)
                    @php
                        $dType = $ded->employeeDeduction?->deductionType;
                        $dName = $dType?->name ?? 'Deduction #' . $ded->id;
                    @endphp
                    <tr>
                        <td>{{ $dName }}</td>
                        <td class="text-end font-mono">₱ {{ number_format($ded->amount, 2) }}</td>
                        <td class="text-end font-mono">
                            {{ (float)$ded->amount_employer > 0 ? ('₱ ' . number_format($ded->amount_employer, 2)) : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center" style="color: #6b7280; padding: 12px;">No deductions applied for this cutoff.</td>
                    </tr>
                @endforelse
                <tr class="total-row">
                    <td class="fw-bold">TOTAL DEDUCTIONS</td>
                    <td class="text-end font-mono fw-bold">₱ {{ number_format($payslip->total_employee_deductions, 2) }}</td>
                    <td class="text-end font-mono">
                        @php
                            $totalEr = (float) $payslip->deductions->sum('amount_employer');
                        @endphp
                        {{ $totalEr > 0 ? ('₱ ' . number_format($totalEr, 2)) : '-' }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- 4. Net Take-Home Pay Summary (Simple Table) -->
        <table class="simple-table">
            <thead>
                <tr>
                    <th colspan="2" class="section-title">4. Net Pay Summary</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="width: 50%;">Total Gross Pay</td>
                    <td class="text-end font-mono">₱ {{ number_format($payslip->gross_pay, 2) }}</td>
                </tr>
                <tr>
                    <td>Total Deductions (Employee Share)</td>
                    <td class="text-end font-mono">(-) ₱ {{ number_format($payslip->total_employee_deductions, 2) }}</td>
                </tr>
                <tr class="net-pay-row">
                    <td class="fw-bold" style="font-size: 13px;">NET TAKE-HOME PAY</td>
                    <td class="text-end font-mono fw-bold" style="font-size: 14px;">₱ {{ number_format($payslip->net_pay, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- 5. Signatures Table -->
        <table class="simple-table signatures-table">
            <thead>
                <tr>
                    <th style="width: 33.33%; text-align: center;">Prepared By</th>
                    <th style="width: 33.33%; text-align: center;">Approved By</th>
                    <th style="width: 33.33%; text-align: center;">Received By / Employee</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="signature-line">{{ $record->createdBy->name ?? 'HR / Payroll' }}</div>
                    </td>
                    <td>
                        <div class="signature-line">{{ $record->approvedBy->name ?? 'Authorized Signatory' }}</div>
                    </td>
                    <td>
                        <div class="signature-line">{{ $employee->full_name }}</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

</body>
</html>
