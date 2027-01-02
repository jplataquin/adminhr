<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Sheet #{{ $record->id }} - {{ $record->pay_type }} ({{ $record->date_from->format('M d, Y') }} - {{ $record->date_to->format('M d, Y') }})</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 11px;
            line-height: 1.35;
            color: #000000;
            background-color: #ffffff;
            margin: 0;
            padding: 15px;
        }

        .no-print {
            margin-bottom: 15px;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 12px;
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
            border-bottom: 1px solid #dee2e6;
            border-left: none;
            border-right: none;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 500;
            color: #ffffff;
            background-color: #0d6efd;
            border: 1px solid #0d6efd;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-secondary {
            color: #333333;
            background-color: #e9ecef;
            border-color: #ced4da;
        }

        .header {
            margin-bottom: 10px;
            border-bottom: 2px solid #000000;
            padding-bottom: 6px;
        }

        .header h1 {
            font-size: 16px;
            font-weight: bold;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }

        .header-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            font-size: 11px;
            margin-bottom: 6px;
        }

        .header-meta span {
            display: inline-block;
        }

        /* Registry keys box */
        .registry-keys-box {
            background-color: #f8f9fa;
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
            border-left: none;
            border-right: none;
            padding: 5px 8px;
            margin-top: 4px;
            margin-bottom: 8px;
            font-size: 10.5px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .registry-keys-box .title {
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .registry-key-item {
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .registry-key-item code {
            font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            background-color: #e9ecef;
            padding: 1px 4px;
            border-radius: 2px;
            font-size: 10px;
        }

        .division-title {
            font-size: 12px;
            font-weight: bold;
            background-color: #f1f3f5;
            padding: 4px 8px;
            margin-top: 15px;
            margin-bottom: 6px;
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
            border-left: none;
            border-right: none;
            text-transform: uppercase;
        }

        .department-title {
            font-size: 11px;
            font-weight: bold;
            margin-top: 8px;
            margin-bottom: 4px;
            padding-left: 2px;
            text-transform: uppercase;
        }

        /* Simple tables with NO vertical lines */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 11px;
            border-top: 1.5px solid #000000;
            border-bottom: 1.5px solid #000000;
            border-left: none !important;
            border-right: none !important;
        }

        th, td {
            border-top: 1px solid #dee2e6;
            border-bottom: 1px solid #dee2e6;
            border-left: none !important;
            border-right: none !important;
            padding: 3.5px 5px;
            vertical-align: middle;
        }

        th:last-child, td:last-child {
            padding-right: 14px !important;
        }

        thead th {
            border-top: 1.5px solid #000000 !important;
            border-bottom: 1.5px solid #000000 !important;
            border-left: none !important;
            border-right: none !important;
            background-color: #f8f9fa;
            font-weight: 600;
            text-align: center;
        }

        tfoot tr td {
            border-top: 1.5px solid #000000 !important;
            border-bottom: 1.5px solid #000000 !important;
            border-left: none !important;
            border-right: none !important;
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .text-start { text-align: left; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .text-nowrap { white-space: nowrap; }
        .font-mono { font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; }

        .grand-total-card {
            margin-top: 18px;
            border-top: 2px solid #000000;
            border-bottom: 2px solid #000000;
            border-left: none;
            border-right: none;
            padding: 8px 0;
            page-break-inside: avoid;
        }

        .grand-total-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        @media print {
            @page {
                size: landscape;
                margin: 0.35in;
            }

            body {
                padding: 0 !important;
                margin: 0 !important;
                font-size: 10px;
            }

            .no-print {
                display: none !important;
            }

            .division-title {
                margin-top: 10px;
            }

            table {
                page-break-inside: auto;
                border-left: none !important;
                border-right: none !important;
            }

            th, td {
                border-left: none !important;
                border-right: none !important;
            }

            th:last-child, td:last-child {
                padding-right: 14px !important;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            thead {
                display: table-header-group;
            }

            tfoot {
                display: table-footer-group;
            }
        }
    </style>
</head>
<body>

    <div class="no-print toolbar">
        <div>
            <strong>Payroll Record #{{ $record->id }} Print Preview</strong>
            <span style="color: #6c757d; margin-left: 8px;">(A4 Landscape, 11px Font, Borderless Columns)</span>
            @if(!$hasEntries)
                <span style="color: #b02a37; font-weight: 600; margin-left: 8px;">[DRAFT PREVIEW]</span>
            @endif
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="javascript:window.close()" class="btn btn-secondary">
                <i class="bi bi-x-circle"></i> Close
            </a>
            <button onclick="window.print()" class="btn">
                <i class="bi bi-printer"></i> Print Now
            </button>
        </div>
    </div>

    @php
        $calcType = $record->calculation_type ?: \App\Models\PayrollRecord::CALC_PRO_RATA;
        $isBimonthly = $isMonthly && ($calcType === \App\Models\PayrollRecord::CALC_BIMONTHLY);
    @endphp

    <div class="header">
        <h1>Payroll Sheet - {{ $record->pay_type }} @if(!$hasEntries) (Draft Preview) @endif</h1>
        <div class="header-meta">
            <span><strong>Period:</strong> {{ $record->date_from->format('M d, Y') }} - {{ $record->date_to->format('M d, Y') }}</span>
            <span><strong>Employee Rate Type:</strong> {{ ucfirst($record->employee_rate_type) }}</span>
            @if(strtolower($record->employee_rate_type) === 'monthly' && $record->calculation_type)
                <span><strong>Calculation Type:</strong> {{ $record->calculation_type }}</span>
            @endif
            <span><strong>Status:</strong> {{ strtoupper($record->status) }}</span>
            <span><strong>Employment Status:</strong> {{ $record->employment_status ?? 'All Statuses' }}</span>
            <span><strong>Record ID:</strong> #{{ $record->id }}</span>
            @if($hasEntries)
                <span><strong>Total Entries:</strong> {{ $entries->count() }}</span>
            @endif
        </div>

        {{-- Requirement 2: Show all system registry keys used in the print view --}}
        <div class="registry-keys-box">
            <span class="title"><i class="bi bi-gear-wide-connected me-1"></i> Registry Keys Used:</span>
            <span class="registry-key-item">
                <code>WORKING_DAYS_PER_YEAR</code> = <strong>{{ $workingDaysPerYear }}</strong>
            </span>
            <span class="registry-key-item">
                <code>NON_WORKING_DAYS</code> = <strong>{{ is_array($nonWorkingDays) ? implode(', ', $nonWorkingDays) : $nonWorkingDays }}</strong>
            </span>
            <span class="registry-key-item">
                <code>LEAVES_PER_YEAR</code> = <strong>{{ $leavesPerYear }}</strong>
            </span>
            <span class="registry-key-item">
                <code>CALCULATED_REGULAR_DAYS</code> = <strong>{{ $calculatedRegularDays }} Days</strong>
            </span>
            @if(is_array($record->registry_snapshot))
                <span class="registry-key-item" style="color: #495057; font-style: italic;">
                    (Source: Payroll Snapshot)
                </span>
            @else
                <span class="registry-key-item" style="color: #495057; font-style: italic;">
                    (Source: Live System Registry)
                </span>
            @endif
        </div>
    </div>

    @if($hasEntries)
        {{-- ========================================================= --}}
        {{-- GENERATED ENTRIES TABLE (Pending / Generated State)        --}}
        {{-- ========================================================= --}}
        @php
            $calcType = $record->calculation_type ?: \App\Models\PayrollRecord::CALC_PRO_RATA;
            $isBimonthly = $isMonthly && ($calcType === \App\Models\PayrollRecord::CALC_BIMONTHLY);
            $entriesDivisionGroups = $entriesByDivision ?? [];
            if (empty($entriesDivisionGroups) && !empty($entriesByDepartment)) {
                $entriesDivisionGroups = ['All Divisions' => $entriesByDepartment];
            }
        @endphp

        <table>
                    <thead>
                        <tr>
                            <th style="width: 25px;">#</th>
                            <th class="text-start">Employee Name</th>
                            <th class="text-end">Gross Basic</th>
                            <th class="text-end">Gross Allowance</th>
                            @if($isBimonthly)
                                <th class="text-end">Half-Basic</th>
                                <th class="text-end">Half-Allowance</th>
                            @endif
                            <th class="text-center">{{ $daysColumnLabel }}</th>
                            <th class="text-end">Net Basic</th>
                            <th class="text-end">Net Overtime</th>
                            <th class="text-end">Net Allowance</th>
                            <th class="text-end">Gross Pay</th>
                            <th class="text-end">Taxable Income</th>
                            @foreach($activeDeductionTypes as $dt)
                                @if(!$dt->disable_employer_share)
                                    <th class="text-end">{{ $dt->name }} (EE)</th>
                                    <th class="text-end">{{ $dt->name }} (ER)</th>
                                @else
                                    <th class="text-end">{{ $dt->name }}</th>
                                @endif
                            @endforeach
                            <th class="text-end">Net Pay</th>
                        </tr>
                    </thead>
            @foreach($entriesDivisionGroups as $divisionName => $departments)
                <tbody>
                    <tr class="division-row">
                        <td colspan="100%" style="font-weight: bold; background-color: #f8f9fa;">
                            DIVISION: {{ strtoupper($divisionName) }}
                        </td>
                    </tr>
                </tbody>
                @foreach($departments as $deptName => $deptEntries)
                    <tbody>
                        <tr class="department-row">
                            <td colspan="100%" style="font-weight: bold; background-color: #f1f3f5; padding-left: 20px;">
                                DEPARTMENT: {{ strtoupper($deptName) }} ({{ count($deptEntries) }} {{ count($deptEntries) === 1 ? 'Entry' : 'Entries' }})
                            </td>
                        </tr>
                    </tbody>
                    <tbody>
                        @foreach($deptEntries as $index => $entry)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="text-nowrap text-start">{{ $entry->employee->full_name ?? 'Employee #' . $entry->employee_id }}</td>
                                <td class="text-end font-mono">{{ number_format((float) $entry->gross_basic, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format((float) $entry->gross_allowance, 2) }}</td>
                                @if($isBimonthly)
                                    <td class="text-end font-mono">{{ number_format((float) ($entry->half_basic ?? ($entry->gross_basic / 2)), 2) }}</td>
                                    <td class="text-end font-mono">{{ number_format((float) ($entry->half_allowance ?? ($entry->gross_allowance / 2)), 2) }}</td>
                                @endif
                                <td class="text-center font-mono">{{ $entry->days }}</td>
                                <td class="text-end font-mono">{{ number_format((float) $entry->net_basic, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format((float) ($entry->net_overtime ?? 0), 2) }}</td>
                                <td class="text-end font-mono">{{ number_format((float) $entry->net_allowance, 2) }}</td>
                                <td class="text-end font-mono fw-bold">{{ number_format((float) $entry->gross_pay, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format((float) $entry->taxable_income, 2) }}</td>
                                @foreach($activeDeductionTypes as $dt)
                                    @php
                                        $ded = $entry->deductions->first(fn($d) => $d->employeeDeduction?->deduction_type_id == $dt->id || $d->employeeDeduction?->type === $dt->name);
                                    @endphp
                                    @if(!$dt->disable_employer_share)
                                        <td class="text-end font-mono">
                                            {{ $ded && $ded->amount > 0 ? number_format((float) $ded->amount, 2) : '-' }}
                                        </td>
                                        <td class="text-end font-mono">
                                            @php
                                                $erAmt = $ded ? (float) ($ded->amount_employer ?? $ded->employeeDeduction?->amount_employer ?? 0) : 0;
                                            @endphp
                                            {{ $erAmt > 0 ? number_format($erAmt, 2) : '-' }}
                                        </td>
                                    @else
                                        <td class="text-end font-mono">
                                            {{ $ded && $ded->amount > 0 ? number_format((float) $ded->amount, 2) : '-' }}
                                        </td>
                                    @endif
                                @endforeach
                                <td class="text-end font-mono fw-bold">{{ number_format((float) $entry->net_pay, 2) }}</td>
                            </tr>
                        @endforeach
                    
                        @php
                            $deptGrossBasic = collect($deptEntries)->sum('gross_basic');
                            $deptGrossAllowance = collect($deptEntries)->sum('gross_allowance');
                            $deptNetBasic = collect($deptEntries)->sum('net_basic');
                            $deptNetOvertime = collect($deptEntries)->sum('net_overtime');
                            $deptNetAllowance = collect($deptEntries)->sum('net_allowance');
                            $deptGrossPay = collect($deptEntries)->sum(fn($e) => $e->gross_pay);
                            $deptTaxableIncome = collect($deptEntries)->sum('taxable_income');
                            $deptNetPay = collect($deptEntries)->sum(fn($e) => $e->net_pay);
                        @endphp

                        <tr>
                            <td colspan="2" class="text-start">SUB TOTAL</td>
                            <td class="text-end font-mono">{{ number_format($deptGrossBasic, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($deptGrossAllowance, 2) }}</td>
                            @if($isBimonthly)
                                @php
                                    $deptHalfBasic = collect($deptEntries)->sum(fn($e) => $e->half_basic ?? ($e->gross_basic / 2));
                                    $deptHalfAllowance = collect($deptEntries)->sum(fn($e) => $e->half_allowance ?? ($e->gross_allowance / 2));
                                @endphp
                                <td class="text-end font-mono">{{ number_format($deptHalfBasic, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format($deptHalfAllowance, 2) }}</td>
                            @endif
                            <td class="text-center">-</td>
                            <td class="text-end font-mono">{{ number_format($deptNetBasic, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($deptNetOvertime, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($deptNetAllowance, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($deptGrossPay, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($deptTaxableIncome, 2) }}</td>
                            @foreach($activeDeductionTypes as $dt)
                                @php
                                    $eeSum = 0;
                                    $erSum = 0;
                                    foreach ($deptEntries as $e) {
                                        $d = $e->deductions->first(fn($x) => $x->employeeDeduction?->deduction_type_id == $dt->id || $x->employeeDeduction?->type === $dt->name);
                                        if ($d) {
                                            $eeSum += (float) $d->amount;
                                            $erSum += (float) ($d->amount_employer ?? $d->employeeDeduction?->amount_employer ?? 0);
                                        }
                                    }
                                @endphp
                                @if(!$dt->disable_employer_share)
                                    <td class="text-end font-mono">{{ $eeSum > 0 ? number_format($eeSum, 2) : '-' }}</td>
                                    <td class="text-end font-mono">{{ $erSum > 0 ? number_format($erSum, 2) : '-' }}</td>
                                @else
                                    <td class="text-end font-mono">{{ $eeSum > 0 ? number_format($eeSum, 2) : '-' }}</td>
                                @endif
                            @endforeach
                            <td class="text-end font-mono">{{ number_format($deptNetPay, 2) }}</td>
                        </tr>
                    
                    </tbody>
                @endforeach
            @endforeach
                </table>

        {{-- Grand Total Summary Card --}}
        @php
            $overallGrossBasic = (float) $entries->sum('gross_basic');
            $overallGrossAllowance = (float) $entries->sum('gross_allowance');
            $overallNetBasic = (float) $entries->sum('net_basic');
            $overallNetOvertime = (float) $entries->sum('net_overtime');
            $overallNetAllowance = (float) $entries->sum('net_allowance');
            $overallGrossPay = (float) $entries->sum(fn($e) => $e->gross_pay);
            $overallTaxableIncome = (float) $entries->sum('taxable_income');
            $overallNetPay = (float) $entries->sum(fn($e) => $e->net_pay);
        @endphp

        <div class="grand-total-card">
            <div class="grand-total-title">Overall Grand Total Summary</div>
            <table>
                <thead>
                    <tr>
                        <th class="text-end">Total Gross Basic</th>
                        <th class="text-end">Total Gross Allowance</th>
                        @if($isBimonthly)
                            <th class="text-end">Total Half-Basic</th>
                            <th class="text-end">Total Half-Allowance</th>
                        @endif
                        <th class="text-end">Total Net Basic</th>
                        <th class="text-end">Total Net Overtime</th>
                        <th class="text-end">Total Net Allowance</th>
                        <th class="text-end">Total Gross Pay</th>
                        <th class="text-end">Total Taxable Income</th>
                        @foreach($activeDeductionTypes as $dt)
                            @if(!$dt->disable_employer_share)
                                <th class="text-end">{{ $dt->name }} (EE)</th>
                                <th class="text-end">{{ $dt->name }} (ER)</th>
                            @else
                                <th class="text-end">{{ $dt->name }}</th>
                            @endif
                        @endforeach
                        <th class="text-end">Total Net Pay</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="fw-bold">
                        <td class="text-end font-mono">{{ number_format($overallGrossBasic, 2) }}</td>
                        <td class="text-end font-mono">{{ number_format($overallGrossAllowance, 2) }}</td>
                        @if($isBimonthly)
                            @php
                                $overallHalfBasic = collect($entries)->sum(fn($e) => $e->half_basic ?? ($e->gross_basic / 2));
                                $overallHalfAllowance = collect($entries)->sum(fn($e) => $e->half_allowance ?? ($e->gross_allowance / 2));
                            @endphp
                            <td class="text-end font-mono">{{ number_format($overallHalfBasic, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($overallHalfAllowance, 2) }}</td>
                        @endif
                        <td class="text-end font-mono">{{ number_format($overallNetBasic, 2) }}</td>
                        <td class="text-end font-mono">{{ number_format($overallNetOvertime, 2) }}</td>
                        <td class="text-end font-mono">{{ number_format($overallNetAllowance, 2) }}</td>
                        <td class="text-end font-mono">{{ number_format($overallGrossPay, 2) }}</td>
                        <td class="text-end font-mono">{{ number_format($overallTaxableIncome, 2) }}</td>
                        @foreach($activeDeductionTypes as $dt)
                            @php
                                $totalEe = 0;
                                $totalEr = 0;
                                foreach ($entries as $e) {
                                    $d = $e->deductions->first(fn($x) => $x->employeeDeduction?->deduction_type_id == $dt->id || $x->employeeDeduction?->type === $dt->name);
                                    if ($d) {
                                        $totalEe += (float) $d->amount;
                                        $totalEr += (float) ($d->amount_employer ?? $d->employeeDeduction?->amount_employer ?? 0);
                                    }
                                }
                            @endphp
                            @if(!$dt->disable_employer_share)
                                <td class="text-end font-mono">{{ $totalEe > 0 ? number_format($totalEe, 2) : '-' }}</td>
                                <td class="text-end font-mono">{{ $totalEr > 0 ? number_format($totalEr, 2) : '-' }}</td>
                            @else
                                <td class="text-end font-mono">{{ $totalEe > 0 ? number_format($totalEe, 2) : '-' }}</td>
                            @endif
                        @endforeach
                        <td class="text-end font-mono">{{ number_format($overallNetPay, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

    @else
        {{-- ========================================================= --}}
        {{-- DRAFT PREVIEW TABLE (Eligible Employees State)             --}}
        {{-- ========================================================= --}}
        @php
            $divisionGroups = $employeesByDivision ?? [];
            if (empty($divisionGroups) && !empty($employeesByDepartment)) {
                $divisionGroups = ['All Divisions' => $employeesByDepartment];
            }
            $totalDraftBasic = 0.0;
            $totalDraftAllowance = 0.0;
            $totalDraftHalfBasic = 0.0;
            $totalDraftHalfAllowance = 0.0;
            $totalDraftNetBasic = 0.0;
            $totalDraftNetOvertime = 0.0;
            $totalDraftNetAllowance = 0.0;
            $totalDraftGrossPay = 0.0;
            $totalDraftTaxableIncome = 0.0;
            $totalDraftNetPay = 0.0;
            $totalDraftDeductions = [];
            foreach ($activeDeductionTypes as $dt) {
                $totalDraftDeductions[$dt->id] = ['ee' => 0.0, 'er' => 0.0];
            }
        @endphp

        @if(empty($divisionGroups))
            <div style="text-align: center; padding: 40px; color: #6c757d;">
                <h3>No Eligible Employees Found</h3>
                <p>There are no active eligible employees matching this payroll's filters.</p>
            </div>
        @else
            <table>
                    <thead>
                            <tr>
                                <th style="width: 25px;">#</th>
                                <th class="text-start">Employee Name</th>
                                <th class="text-start">Position</th>
                                <th class="text-center">Employment Status</th>
                                <th class="text-end">Basic Pay</th>
                                <th class="text-end">Allowance</th>
                                @if($isBimonthly)
                                    <th class="text-end">Half-Basic</th>
                                    <th class="text-end">Half-Allowance</th>
                                @endif
                                @if(!$isMonthly || $calcType === \App\Models\PayrollRecord::CALC_PRO_RATA)
                                    <th class="text-center">Regular Days</th>
                                @endif
                                <th class="text-center">Overtime Days</th>
                                <th class="text-center">{{ $daysColumnLabel }}</th>
                                <th class="text-end">Net Basic</th>
                                <th class="text-end">Net Overtime</th>
                                <th class="text-end">Net Allowance</th>
                                <th class="text-end">Gross Pay</th>
                                <th class="text-end">Taxable Income</th>
                                @foreach($activeDeductionTypes as $dt)
                                    @if(!$dt->disable_employer_share)
                                        <th class="text-end">{{ $dt->name }} (EE)</th>
                                        <th class="text-end">{{ $dt->name }} (ER)</th>
                                    @else
                                        <th class="text-end">{{ $dt->name }}</th>
                                    @endif
                                @endforeach
                                <th class="text-end">Net Pay</th>
                            </tr>
                        </thead>
            @foreach($divisionGroups as $divisionName => $departments)
                <tbody>
                    <tr class="division-row">
                        <td colspan="100%" style="font-weight: bold; background-color: #f8f9fa;">
                            DIVISION: {{ strtoupper($divisionName) }}
                        </td>
                    </tr>
                </tbody>
                @foreach($departments as $deptName => $deptEmployees)
                    <tbody>
                        <tr class="department-row">
                            <td colspan="100%" style="font-weight: bold; background-color: #f1f3f5; padding-left: 20px;">
                                DEPARTMENT: {{ strtoupper($deptName) }} ({{ count($deptEmployees) }} {{ count($deptEmployees) === 1 ? 'Employee' : 'Employees' }})
                            </td>
                        </tr>
                    </tbody>
                    <tbody>
                        @php
                            $deptDraftBasic = 0.0;
                            $deptDraftAllowance = 0.0;
                            $deptDraftHalfBasic = 0.0;
                            $deptDraftHalfAllowance = 0.0;
                            $deptDraftNetBasic = 0.0;
                            $deptDraftNetOvertime = 0.0;
                            $deptDraftNetAllowance = 0.0;
                            $deptDraftGrossPay = 0.0;
                            $deptDraftTaxableIncome = 0.0;
                            $deptDraftNetPay = 0.0;
                            $deptDraftDeductions = [];
                            foreach ($activeDeductionTypes as $dt) {
                                $deptDraftDeductions[$dt->id] = ['ee' => 0.0, 'er' => 0.0];
                            }
                        @endphp
@foreach($deptEmployees as $index => $emp)
                                @php
                                    $basic = (float) ($emp->activeCompensation?->basic ?? 0);
                                    $allowance = (float) ($emp->activeCompensation?->allowance ?? 0);
                                    $hb = round($basic / 2, 2);
                                    $ha = round($allowance / 2, 2);

                                    if ($isMonthly) {
                                        $dailyBasic = $workingDaysPerYear > 0 ? (($basic * 12) / $workingDaysPerYear) : $basic;
                                        $dailyAllowance = $workingDaysPerYear > 0 ? (($allowance * 12) / $workingDaysPerYear) : $allowance;
                                        if ($calcType === \App\Models\PayrollRecord::CALC_BIMONTHLY) {
                                            $netBasic = $hb;
                                            $netAllowance = $ha;
                                        } elseif ($calcType === \App\Models\PayrollRecord::CALC_MONTHLY) {
                                            $netBasic = $basic;
                                            $netAllowance = $allowance;
                                        } else {
                                            $basisDays = max(0, (float) $calculatedRegularDays);
                                            $netBasic = round($dailyBasic * $basisDays, 2);
                                            $netAllowance = round($dailyAllowance * $basisDays, 2);
                                        }
                                    } else {
                                        $dailyBasic = $basic;
                                        $dailyAllowance = $allowance;
                                        $basisDays = max(0, (float) $calculatedRegularDays);
                                        $netBasic = round($dailyBasic * $basisDays, 2);
                                        $netAllowance = round($dailyAllowance * $basisDays, 2);
                                    }
                                    $grossPay = round($netBasic + $netAllowance, 2);

                                    $totalPreTaxDeductions = 0.00;
                                    $sortedActiveDeductions = $emp->activeDeductions->sortBy(fn($d) => $d->deductionType?->priority ?? 999);
                                    foreach($sortedActiveDeductions as $empDed) {
                                        $dt = $empDed->deductionType;
                                        if ($dt && $dt->type === \App\Models\DeductionType::TYPE_STATUTORY && stripos($dt->name, 'Tax') === false) {
                                            if ($empDed->auto_calculate_employee_share) {
                                                $eeAmt = clone $dt;
                                                $currentTaxable = max(0, $grossPay - $totalPreTaxDeductions);
                                                $totalPreTaxDeductions += $dt->evaluateEmployeeFormula($basic, $allowance, $emp->activeCompensation?->type ?? 'Monthly', null, $netBasic, $netAllowance, $calcType, $currentTaxable);
                                            } else {
                                                $totalPreTaxDeductions += (float) $empDed->amount_employee;
                                            }
                                        }
                                    }
                                    $taxableIncome = max(0, $grossPay - $totalPreTaxDeductions);

                                    $empEeDeductions = 0.0;
                                    $deptDraftBasic += $basic;
                                    $deptDraftAllowance += $allowance;
                                    $deptDraftHalfBasic += $hb;
                                    $deptDraftHalfAllowance += $ha;
                                    $deptDraftNetBasic += $netBasic;
                                    $deptDraftNetAllowance += $netAllowance;
                                    $deptDraftGrossPay += $grossPay;
                                    $deptDraftTaxableIncome += $taxableIncome;

                                    $totalDraftBasic += $basic;
                                    $totalDraftAllowance += $allowance;
                                    $totalDraftHalfBasic += $hb;
                                    $totalDraftHalfAllowance += $ha;
                                    $totalDraftNetBasic += $netBasic;
                                    $totalDraftNetOvertime += 0.0;
                                    $totalDraftNetAllowance += $netAllowance;
                                    $totalDraftGrossPay += $grossPay;
                                    $totalDraftTaxableIncome += $taxableIncome;
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td class="text-nowrap text-start">{{ $emp->full_name }}</td>
                                    <td class="text-start">{{ $emp->position?->name ?? '-' }}</td>
                                    <td class="text-center">{{ $emp->employment_status }}</td>
                                    <td class="text-end font-mono">{{ number_format($basic, 2) }}</td>
                                    <td class="text-end font-mono">{{ number_format($allowance, 2) }}</td>
                                    @if($isBimonthly)
                                        <td class="text-end font-mono">{{ number_format($hb, 2) }}</td>
                                        <td class="text-end font-mono">{{ number_format($ha, 2) }}</td>
                                    @endif
                                    @if(!$isMonthly || $calcType === \App\Models\PayrollRecord::CALC_PRO_RATA)
                                        <td class="text-center font-mono">{{ $calculatedRegularDays }}</td>
                                    @endif
                                    <td class="text-center font-mono">0</td>
                                    <td class="text-center font-mono">0</td>
                                    <td class="text-end font-mono">{{ number_format($netBasic, 2) }}</td>
                                    <td class="text-end font-mono">{{ number_format(0, 2) }}</td>
                                    <td class="text-end font-mono">{{ number_format($netAllowance, 2) }}</td>
                                    <td class="text-end font-mono fw-bold">{{ number_format($grossPay, 2) }}</td>
                                    <td class="text-end font-mono">{{ number_format($taxableIncome, 2) }}</td>
                                    @foreach($activeDeductionTypes as $dt)
                                        @php
                                            $empDed = $emp->activeDeductions->first(fn($d) => $d->deduction_type_id == $dt->id || $d->type === $dt->name);
                                            $eeAmt = 0.0;
                                            $erAmt = 0.0;
                                            if ($empDed) {
                                                if ($empDed->auto_calculate_employee_share && $empDed->deductionType) {
                                                    $eeAmt = (float) $empDed->deductionType->evaluateEmployeeFormula($basic, $allowance, $emp->activeCompensation?->type ?? 'Monthly', null, $netBasic, $netAllowance, $calcType, $taxableIncome);
                                                } else {
                                                    $eeAmt = (float) ($empDed->amount_employee ?? $empDed->amount ?? 0);
                                                }

                                                if (!$dt->disable_employer_share) {
                                                    if ($empDed->auto_calculate_employer_share && $empDed->deductionType) {
                                                        $erAmt = (float) $empDed->deductionType->evaluateEmployerFormula($basic, $allowance, $emp->activeCompensation?->type ?? 'Monthly', null, $netBasic, $netAllowance, $calcType, $taxableIncome);
                                                    } else {
                                                        $erAmt = (float) $empDed->amount_employer;
                                                    }
                                                }
                                            }
                                            $empEeDeductions += $eeAmt;
                                            $deptDraftDeductions[$dt->id]['ee'] += $eeAmt;
                                            $deptDraftDeductions[$dt->id]['er'] += $erAmt;
                                            $totalDraftDeductions[$dt->id]['ee'] += $eeAmt;
                                            $totalDraftDeductions[$dt->id]['er'] += $erAmt;
                                        @endphp
                                        @if(!$dt->disable_employer_share)
                                            <td class="text-end font-mono">{{ $eeAmt > 0 ? number_format($eeAmt, 2) : '-' }}</td>
                                            <td class="text-end font-mono">{{ $erAmt > 0 ? number_format($erAmt, 2) : '-' }}</td>
                                        @else
                                            <td class="text-end font-mono">{{ $eeAmt > 0 ? number_format($eeAmt, 2) : '-' }}</td>
                                        @endif
                                    @endforeach
                                    @php
                                        $estNetPay = max(0, $grossPay - $empEeDeductions);
                                        $deptDraftNetPay += $estNetPay;
                                        $totalDraftNetPay += $estNetPay;
                                    @endphp
                                    <td class="text-end font-mono fw-bold">{{ number_format($estNetPay, 2) }}</td>
                                </tr>
                            @endforeach
                        

                            <tr>
                                <td colspan="4" class="text-start">SUB TOTAL</td>
                                <td class="text-end font-mono">{{ number_format($deptDraftBasic, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format($deptDraftAllowance, 2) }}</td>
                                @if($isBimonthly)
                                    <td class="text-end font-mono">{{ number_format($deptDraftHalfBasic, 2) }}</td>
                                    <td class="text-end font-mono">{{ number_format($deptDraftHalfAllowance, 2) }}</td>
                                @endif
                                @if(!$isMonthly || $calcType === \App\Models\PayrollRecord::CALC_PRO_RATA)
                                    <td class="text-center font-mono">-</td>
                                @endif
                                <td class="text-center font-mono">-</td>
                                <td class="text-center font-mono">-</td>
                                <td class="text-end font-mono">{{ number_format($deptDraftNetBasic, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format($deptDraftNetOvertime, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format($deptDraftNetAllowance, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format($deptDraftGrossPay, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format($deptDraftTaxableIncome, 2) }}</td>
                                @foreach($activeDeductionTypes as $dt)
                                    @php
                                        $eeSum = $deptDraftDeductions[$dt->id]['ee'];
                                        $erSum = $deptDraftDeductions[$dt->id]['er'];
                                    @endphp
                                    @if(!$dt->disable_employer_share)
                                        <td class="text-end font-mono">{{ $eeSum > 0 ? number_format($eeSum, 2) : '-' }}</td>
                                        <td class="text-end font-mono">{{ $erSum > 0 ? number_format($erSum, 2) : '-' }}</td>
                                    @else
                                        <td class="text-end font-mono">{{ $eeSum > 0 ? number_format($eeSum, 2) : '-' }}</td>
                                    @endif
                                @endforeach
                                <td class="text-end font-mono">{{ number_format($deptDraftNetPay, 2) }}</td>
                            </tr>
                        
                    </tbody>
                @endforeach
            @endforeach
                </table>

            {{-- Draft Grand Total Summary Card --}}
            <div class="grand-total-card">
                <div class="grand-total-title">Overall Grand Total Summary (Draft Estimates)</div>
                <table>
                    <thead>
                        <tr>
                            <th class="text-end">Total Basic</th>
                            <th class="text-end">Total Allowance</th>
                            @if($isBimonthly)
                                <th class="text-end">Total Half-Basic</th>
                                <th class="text-end">Total Half-Allowance</th>
                            @endif
                            <th class="text-end">Total Net Basic</th>
                            <th class="text-end">Total Net Overtime</th>
                            <th class="text-end">Total Net Allowance</th>
                            <th class="text-end">Total Gross Pay</th>
                            <th class="text-end">Total Taxable Income</th>
                            @foreach($activeDeductionTypes as $dt)
                                @if(!$dt->disable_employer_share)
                                    <th class="text-end">{{ $dt->name }} (EE)</th>
                                    <th class="text-end">{{ $dt->name }} (ER)</th>
                                @else
                                    <th class="text-end">{{ $dt->name }}</th>
                                @endif
                            @endforeach
                            <th class="text-end">Total Net Pay</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fw-bold">
                            <td class="text-end font-mono">{{ number_format($totalDraftBasic, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($totalDraftAllowance, 2) }}</td>
                            @if($isBimonthly)
                                <td class="text-end font-mono">{{ number_format($totalDraftHalfBasic, 2) }}</td>
                                <td class="text-end font-mono">{{ number_format($totalDraftHalfAllowance, 2) }}</td>
                            @endif
                            <td class="text-end font-mono">{{ number_format($totalDraftNetBasic, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($totalDraftNetOvertime, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($totalDraftNetAllowance, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($totalDraftGrossPay, 2) }}</td>
                            <td class="text-end font-mono">{{ number_format($totalDraftTaxableIncome, 2) }}</td>
                            @foreach($activeDeductionTypes as $dt)
                                @php
                                    $totalEe = $totalDraftDeductions[$dt->id]['ee'];
                                    $totalEr = $totalDraftDeductions[$dt->id]['er'];
                                @endphp
                                @if(!$dt->disable_employer_share)
                                    <td class="text-end font-mono">{{ $totalEe > 0 ? number_format($totalEe, 2) : '-' }}</td>
                                    <td class="text-end font-mono">{{ $totalEr > 0 ? number_format($totalEr, 2) : '-' }}</td>
                                @else
                                    <td class="text-end font-mono">{{ $totalEe > 0 ? number_format($totalEe, 2) : '-' }}</td>
                                @endif
                            @endforeach
                            <td class="text-end font-mono">{{ number_format($totalDraftNetPay, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    @endif

</body>
</html>
