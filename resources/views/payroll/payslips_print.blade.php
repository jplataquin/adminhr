<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslips Print (2x2 Grid) - Payroll #{{ $record->id }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 8.5px;
            line-height: 1.25;
            color: #111827;
            background-color: #f3f4f6;
            margin: 0;
            padding: 20px;
        }

        .no-print {
            max-width: 200mm;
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

        /* A4 Page Container: 210mm x 297mm (printable ~200mm x 287mm) */
        .a4-sheet {
            width: 200mm;
            height: 287mm;
            max-height: 287mm;
            margin: 0 auto 20px auto;
            background-color: #ffffff;
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-template-rows: 1fr 1fr;
            gap: 4mm;
            box-sizing: border-box;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            page-break-after: always;
            break-after: page;
        }

        .a4-sheet:last-child {
            page-break-after: auto;
            break-after: auto;
            margin-bottom: 0;
        }

        /* 1/4 A4 Payslip Cell */
        .payslip-cell {
            border: 1px dashed #6b7280;
            padding: 4mm 5mm;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            background-color: #ffffff;
        }

        .payslip-cell.empty-slot {
            border: 1px dashed #e5e7eb;
            background-color: transparent;
        }

        .cell-header {
            text-align: center;
            margin-bottom: 4px;
            padding-bottom: 3px;
            border-bottom: 1.5px solid #111827;
        }

        .cell-header h1 {
            font-size: 11px;
            font-weight: 700;
            margin: 0 0 1px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .cell-header .period {
            font-size: 8px;
            font-weight: 600;
            color: #374151;
            margin: 0;
        }

        /* Simple Tables */
        table.simple-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        table.simple-table th,
        table.simple-table td {
            border: 1px solid #111827;
            padding: 2.5px 4px;
            font-size: 8px;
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
            font-size: 8px;
            letter-spacing: 0.3px;
            text-align: center;
        }

        table.simple-table .text-end {
            text-align: right;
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
            margin-top: 2px;
            margin-bottom: 4px;
        }

        .net-summary-table th {
            background-color: #e5e7eb;
            font-size: 9px;
            font-weight: 700;
        }

        .net-summary-table td {
            background-color: #f9fafb;
            font-size: 10.5px;
        }

        .ack-section {
            margin-top: 4px;
            padding-top: 3px;
            border-top: 1px solid #9ca3af;
            display: flex;
            justify-content: space-between;
            font-size: 7.5px;
            color: #374151;
        }

        @page {
            size: A4 portrait;
            margin: 5mm;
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

            .a4-sheet {
                box-shadow: none !important;
                margin: 0 !important;
                width: 200mm !important;
                height: 287mm !important;
                max-height: 287mm !important;
                page-break-after: always !important;
                break-after: page !important;
            }

            .a4-sheet:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }

            .payslip-cell {
                border: 1px dashed #666666 !important;
            }

            .payslip-cell.empty-slot {
                border: none !important;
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
                <strong>Batch Payslips Print Preview (A4 2x2 Grid)</strong>
                <span style="color: #6b7280; font-size: 11px; margin-left: 8px;">
                    Payroll #{{ $record->id }} &bull; {{ $entries->count() }} Employees &bull; {{ $pages->count() }} Page{{ $pages->count() === 1 ? '' : 's' }}
                </span>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="{{ route('payroll.display', $record->id) }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Payroll
                </a>
                <button type="button" onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer"></i> Print All Payslips
                </button>
            </div>
        </div>
    </div>

    @foreach($pages as $pageIndex => $pageEntries)
        <div class="a4-sheet">
            @foreach($pageEntries as $entry)
                @php
                    $emp = $entry->employee;
                @endphp
                <div class="payslip-cell">
                    <div>
                        <!-- Header -->
                        <div class="cell-header">
                            <h1>EMPLOYEE PAYSLIP</h1>
                            <div class="period">
                                Period: {{ $record->date_from ? ($record->date_from->format('M d, Y') . ' — ' . $record->date_to->format('M d, Y')) : 'N/A' }}
                            </div>
                        </div>

                        <!-- Essential Employee Info -->
                        <table class="simple-table">
                            <tbody>
                                <tr>
                                    <th style="width: 25%;">Employee</th>
                                    <td class="fw-bold" style="width: 75%;">{{ $emp->full_name }}</td>
                                </tr>
                                <tr>
                                    <th>Position</th>
                                    <td>{{ $emp->position?->name ?? '-' }} @if($emp->department) &bull; {{ $emp->department->name }} @endif</td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Earnings & Deductions Side-by-Side Simple Tables -->
                        <div style="display: flex; gap: 4px; margin-bottom: 2px;">
                            <!-- Earnings -->
                            <table class="simple-table" style="flex: 1; margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th colspan="2" class="section-title">Earnings</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Basic Pay</td>
                                        <td class="text-end font-mono">₱ {{ number_format($entry->net_basic, 2) }}</td>
                                    </tr>
                                    @if((float)$entry->net_allowance > 0)
                                        <tr>
                                            <td>Allowance</td>
                                            <td class="text-end font-mono">₱ {{ number_format($entry->net_allowance, 2) }}</td>
                                        </tr>
                                    @endif
                                    @if((float)$entry->net_overtime > 0)
                                        <tr>
                                            <td>Overtime</td>
                                            <td class="text-end font-mono">₱ {{ number_format($entry->net_overtime, 2) }}</td>
                                        </tr>
                                    @endif
                                    @if((float)$entry->days > 0)
                                        <tr>
                                            <td>Days</td>
                                            <td class="text-end font-mono">{{ number_format($entry->days, 1) }}</td>
                                        </tr>
                                    @endif
                                    <tr class="total-row">
                                        <td class="fw-bold">Gross Pay</td>
                                        <td class="text-end font-mono fw-bold">₱ {{ number_format($entry->gross_pay, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- Deductions -->
                            <table class="simple-table" style="flex: 1; margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th colspan="2" class="section-title">Deductions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($entry->deductions as $ded)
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
                                            <td colspan="2" class="text-center" style="color: #6b7280; padding: 4px;">None</td>
                                        </tr>
                                    @endforelse
                                    <tr class="total-row">
                                        <td class="fw-bold">Total Ded.</td>
                                        <td class="text-end font-mono fw-bold">₱ {{ number_format($entry->total_employee_deductions, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Net Pay Summary -->
                        <table class="simple-table net-summary-table">
                            <tbody>
                                <tr>
                                    <th style="width: 45%;">NET TAKE-HOME PAY</th>
                                    <td class="text-end font-mono fw-bold">₱ {{ number_format($entry->net_pay, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Acknowledgement Line -->
                    <div class="ack-section">
                        <span>Received by: _______________________</span>
                        <span>Date: ___________</span>
                    </div>
                </div>
            @endforeach

            <!-- Empty slots if page has less than 4 entries to keep 2x2 grid aligned -->
            @for($i = count($pageEntries); $i < 4; $i++)
                <div class="payslip-cell empty-slot"></div>
            @endfor
        </div>
    @endforeach

</body>
</html>
