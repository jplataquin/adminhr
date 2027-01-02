@php
    $workingDaysPerYear = (float) \App\Models\SystemRegistry::get('WORKING_DAYS_PER_YEAR', 313);
    if ($workingDaysPerYear <= 0) {
        $workingDaysPerYear = 313;
    }
    $isMonthly = strtolower($record->employee_rate_type ?? $record->rate_type) === 'monthly';
    $calcType = $record->calculation_type ?: \App\Models\PayrollRecord::CALC_PRO_RATA;
    $isBimonthly = $isMonthly && ($calcType === \App\Models\PayrollRecord::CALC_BIMONTHLY);
    $daysColumnLabel = 'Days Absent';
    $calculatedRegularDays = $record->calculateRegularDays();
    $activeDeductionTypes = $activeDeductionTypes ?? \App\Models\DeductionType::active()->ordered()->get();
@endphp

<style>
    /* Prevent laptop two-finger horizontal swipe navigation on payroll tables */
    .table-responsive {
        overscroll-behavior-x: contain;
    }

    /* Sticky frozen columns for ungenerated payroll table */
    .sticky-col-action {
        position: sticky !important;
        left: 0 !important;
        z-index: 2;
        background-color: #ffffff !important;
        opacity: 1 !important;
    }
    .sticky-col-num {
        position: sticky !important;
        left: 60px !important;
        z-index: 2;
        background-color: #ffffff !important;
        opacity: 1 !important;
    }
    .sticky-col-name {
        position: sticky !important;
        left: 110px !important;
        z-index: 2;
        background-color: #ffffff !important;
        opacity: 1 !important;
        border-right: 2px solid var(--bs-border-color, #dee2e6) !important;
    }
    thead .sticky-col-action,
    thead .sticky-col-num,
    thead .sticky-col-name {
        z-index: 3 !important;
        background-color: #f8f9fa !important;
        opacity: 1 !important;
    }
    tfoot .sticky-col-action,
    tfoot .sticky-col-num,
    tfoot .sticky-col-name {
        z-index: 2 !important;
        background-color: #f8f9fa !important;
        opacity: 1 !important;
    }
    .table-hover tbody tr:hover .sticky-col-action,
    .table-hover tbody tr:hover .sticky-col-num,
    .table-hover tbody tr:hover .sticky-col-name {
        background-color: #f2f2f2 !important;
        opacity: 1 !important;
    }

    /* Sticky frozen columns for Generated Entries table */
    .sticky-entries-num {
        position: sticky !important;
        left: 0 !important;
        z-index: 2;
        background-color: #ffffff !important;
        opacity: 1 !important;
    }
    .sticky-entries-name {
        position: sticky !important;
        left: 50px !important;
        z-index: 2;
        background-color: #ffffff !important;
        opacity: 1 !important;
        border-right: 2px solid var(--bs-border-color, #dee2e6) !important;
    }
    thead .sticky-entries-num,
    thead .sticky-entries-name {
        z-index: 3 !important;
        background-color: #f8f9fa !important;
        opacity: 1 !important;
    }
    tfoot .sticky-entries-num,
    tfoot .sticky-entries-name {
        z-index: 2 !important;
        background-color: #f8f9fa !important;
        opacity: 1 !important;
    }
    .table-hover tbody tr:hover .sticky-entries-num,
    .table-hover tbody tr:hover .sticky-entries-name {
        background-color: #f2f2f2 !important;
        opacity: 1 !important;
    }

    /* Dark theme support for solid non-transparent background */
    [data-bs-theme="dark"] .sticky-col-action,
    [data-bs-theme="dark"] .sticky-col-num,
    [data-bs-theme="dark"] .sticky-col-name,
    [data-bs-theme="dark"] .sticky-entries-num,
    [data-bs-theme="dark"] .sticky-entries-name {
        background-color: #212529 !important;
    }
    [data-bs-theme="dark"] thead .sticky-col-action,
    [data-bs-theme="dark"] thead .sticky-col-num,
    [data-bs-theme="dark"] thead .sticky-col-name,
    [data-bs-theme="dark"] thead .sticky-entries-num,
    [data-bs-theme="dark"] thead .sticky-entries-name {
        background-color: #2b3035 !important;
    }
    [data-bs-theme="dark"] tfoot .sticky-col-action,
    [data-bs-theme="dark"] tfoot .sticky-col-num,
    [data-bs-theme="dark"] tfoot .sticky-col-name,
    [data-bs-theme="dark"] tfoot .sticky-entries-num,
    [data-bs-theme="dark"] tfoot .sticky-entries-name {
        background-color: #2b3035 !important;
    }
    [data-bs-theme="dark"] .table-hover tbody tr:hover .sticky-col-action,
    [data-bs-theme="dark"] .table-hover tbody tr:hover .sticky-col-num,
    [data-bs-theme="dark"] .table-hover tbody tr:hover .sticky-col-name,
    [data-bs-theme="dark"] .table-hover tbody tr:hover .sticky-entries-num,
    [data-bs-theme="dark"] .table-hover tbody tr:hover .sticky-entries-name {
        background-color: #32383e !important;
    }
</style>

@if($hasEntries)
    @php
        $entriesDivisionGroups = $entriesByDivision ?? [];
        if (empty($entriesDivisionGroups) && !empty($entriesByDepartment)) {
            $entriesDivisionGroups = ['All Divisions' => $entriesByDepartment];
        }
        if (empty($entriesDivisionGroups) && $entries->isNotEmpty()) {
            $entriesDivisionGroups = [];
            foreach ($entries as $entry) {
                $emp = $entry->employee;
                $divName  = $emp?->division?->name ?? $emp?->department?->division?->name ?? 'No Division';
                $deptName = $emp?->department?->name ?? 'No Department';
                $entriesDivisionGroups[$divName][$deptName][] = $entry;
            }
            ksort($entriesDivisionGroups);
            foreach ($entriesDivisionGroups as $dName => &$dGroups) {
                ksort($dGroups);
                foreach ($dGroups as $dpName => &$dpEntries) {
                    usort($dpEntries, function ($a, $b) {
                        $nameA = $a->employee?->full_name ?? "Employee #{$a->employee_id}";
                        $nameB = $b->employee?->full_name ?? "Employee #{$b->employee_id}";
                        $cmp = strcasecmp($nameA, $nameB);
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                        return $a->id <=> $b->id;
                    });
                }
                unset($dpEntries);
            }
            unset($dGroups);
        }
    @endphp

    {{-- Payroll Entries Grouped by Division > Department --}}
    <div class="m-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-0 fw-semibold d-inline-block align-middle me-2">
                    <i class="bi bi-list-check me-2"></i>Payroll Entries
                </h5>
                <span class="badge bg-primary text-capitalize align-middle">{{ $record->employee_rate_type }} Rate</span>
                @if($record->employment_status)
                    <span class="badge bg-secondary align-middle ms-1">{{ $record->employment_status }} Only</span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary">{{ $entries->count() }} {{ Str::plural('Entry', $entries->count()) }}</span>
            </div>
        </div>

        @if(empty($entriesDivisionGroups) || count($entriesDivisionGroups) === 0)
            <div class="card shadow-sm border-0 text-center p-5 text-muted">
                <i class="bi bi-inbox display-4 mb-3 d-block text-secondary"></i>
                <h5 class="fw-semibold">No Payroll Entries Found</h5>
            </div>
        @else
            <div class="card shadow-sm border-0 mb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                                            <tr>
                                                <th class="ps-3 sticky-entries-num" style="width: 50px; min-width: 50px;">#</th>
                                                <th class="sticky-entries-name" style="min-width: 240px; white-space: nowrap;">Employee</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Gross Basic</th>
                                                <th class="text-end" style="min-width: 130px; white-space: nowrap;">Gross Allowance</th>
                                                @if($isBimonthly)
                                                    <th class="text-end" style="min-width: 120px; white-space: nowrap;">Half-Basic</th>
                                                    <th class="text-end" style="min-width: 130px; white-space: nowrap;">Half-Allowance</th>
                                                @endif
                                                <th class="text-center" style="min-width: 100px; white-space: nowrap;">{{ $daysColumnLabel }}</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Net Basic</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Net Overtime</th>
                                                <th class="text-end" style="min-width: 130px; white-space: nowrap;">Net Allowance</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Gross Pay</th>
                                                <th class="text-end text-secondary" style="min-width: 130px; white-space: nowrap;">Taxable Income</th>
                                                @foreach($activeDeductionTypes as $dt)
                                                    @if(!$dt->disable_employer_share)
                                                        <th class="text-end pe-2 text-deduction" style="white-space: nowrap;">{{ $dt->name }} (Employee)</th>
                                                        <th class="text-end pe-2 text-info" style="white-space: nowrap;">{{ $dt->name }} (Employer)</th>
                                                    @else
                                                        <th class="text-end pe-2 text-deduction" style="white-space: nowrap;">{{ $dt->name }}</th>
                                                    @endif
                                                @endforeach
                                                <th class="text-end pe-3 text-primary fw-bold" style="white-space: nowrap;">Net Pay</th>
                                            </tr>
                                        </thead>
            @foreach($entriesDivisionGroups as $divisionName => $departments)
                @php
                    $divEntryCount = 0;
                    foreach ($departments as $deptEntries) {
                        $divEntryCount += count($deptEntries);
                    }
                @endphp
                <tbody class="border-top-0">
                    <tr class="border-top border-bottom">
                        <td colspan="100%" class="p-3 bg-body-secondary">
                            <div style="position: sticky; left: 1rem; display: inline-block; z-index: 2;">
                                <span class="fw-bold fs-5 text-primary">
                                    <i class="bi bi-diagram-3-fill me-2"></i> {{ $divisionName }}
                                </span>
                                <span class="badge bg-primary ms-2">{{ $divEntryCount }} {{ Str::plural('entry', $divEntryCount) }}</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
                @foreach($departments as $deptName => $deptEntries)
                    <tbody class="border-top-0">
                        <tr>
                            <td colspan="100%" class="p-2 bg-body-tertiary">
                                <div style="position: sticky; left: 1rem; display: inline-block; z-index: 2;">
                                    <span class="fw-semibold text-secondary">
                                        <i class="bi bi-building me-2"></i> {{ $deptName }}
                                    </span>
                                    <span class="badge bg-secondary ms-2">{{ count($deptEntries) }} {{ Str::plural('entry', count($deptEntries)) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody data-department="{{ $deptName }}" data-division="{{ $divisionName }}">
@foreach($deptEntries as $index => $entry)
                                                <tr>
                                                    <td class="ps-3 text-muted sticky-entries-num">{{ $index + 1 }}</td>
                                                    <td class="fw-semibold text-nowrap sticky-entries-name">{{ $entry->employee->full_name ?? 'Employee #' . $entry->employee_id }}</td>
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
                                                    <td class="text-end font-mono fw-bold text-success">{{ number_format((float) $entry->gross_pay, 2) }}</td>
                                                    <td class="text-end font-mono text-secondary">{{ number_format((float) $entry->taxable_income, 2) }}</td>
                                                    @foreach($activeDeductionTypes as $dt)
                                                        @php
                                                            $ded = $entry->deductions->first(fn($d) => $d->employeeDeduction?->deduction_type_id == $dt->id || $d->employeeDeduction?->type === $dt->name);
                                                        @endphp
                                                        @if(!$dt->disable_employer_share)
                                                            <td class="text-end font-mono text-deduction pe-2">
                                                                {{ $ded && $ded->amount > 0 ? number_format((float) $ded->amount, 2) : '' }}
                                                            </td>
                                                            <td class="text-end font-mono text-info pe-2">
                                                                @php
                                                                    $erAmt = $ded ? (float) ($ded->amount_employer ?? $ded->employeeDeduction?->amount_employer ?? 0) : 0;
                                                                @endphp
                                                                {{ $erAmt > 0 ? number_format($erAmt, 2) : '' }}
                                                            </td>
                                                        @else
                                                            <td class="text-end font-mono text-deduction pe-2">
                                                                {{ $ded && $ded->amount > 0 ? number_format((float) $ded->amount, 2) : '' }}
                                                            </td>
                                                        @endif
                                                    @endforeach
                                                    <td class="text-end font-mono fw-bold text-primary pe-3">{{ number_format((float) $entry->net_pay, 2) }}</td>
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

                                            <tr class="fw-bold bg-body-tertiary department-subtotal">
                                                <td class="sticky-entries-num"></td>
                                                <td class="ps-3 text-uppercase small text-muted sticky-entries-name">Grand Total</td>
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
                                                <td class="text-center font-mono text-muted">-</td>
                                                <td class="text-end font-mono">{{ number_format($deptNetBasic, 2) }}</td>
                                                <td class="text-end font-mono">{{ number_format($deptNetOvertime, 2) }}</td>
                                                <td class="text-end font-mono">{{ number_format($deptNetAllowance, 2) }}</td>
                                                <td class="text-end font-mono text-success">{{ number_format($deptGrossPay, 2) }}</td>
                                                <td class="text-end font-mono text-secondary">{{ number_format($deptTaxableIncome, 2) }}</td>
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
                                                        <td class="text-end font-mono text-deduction pe-2">
                                                            {{ $eeSum > 0 ? number_format($eeSum, 2) : '-' }}
                                                        </td>
                                                        <td class="text-end font-mono text-info pe-2">
                                                            {{ $erSum > 0 ? number_format($erSum, 2) : '-' }}
                                                        </td>
                                                    @else
                                                        <td class="text-end font-mono text-deduction pe-2">
                                                            {{ $eeSum > 0 ? number_format($eeSum, 2) : '-' }}
                                                        </td>
                                                    @endif
                                                @endforeach
                                                <td class="text-end font-mono text-primary pe-3">{{ number_format($deptNetPay, 2) }}</td>
                                            </tr>
                                        
                    </tbody>
                @endforeach
            @endforeach
                </table>
            </div>
        </div>
        @endif
    </div>
@else
    @php
        $divisionGroups = $employeesByDivision ?? [];
        if (empty($divisionGroups) && !empty($employeesByDepartment)) {
            $divisionGroups = ['All Divisions' => $employeesByDepartment];
        }
    @endphp
    {{-- Eligible Employees Grouped by Division > Department --}}
    <div class="m-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-0 fw-semibold d-inline-block align-middle me-2">
                    <i class="bi bi-people me-1"></i> Eligible Employees
                </h5>
                <span class="badge bg-primary text-capitalize align-middle">{{ $record->employee_rate_type }} Rate</span>
                @if($record->employment_status)
                    <span class="badge bg-secondary align-middle ms-1">{{ $record->employment_status }} Only</span>
                @endif
                @if($isMonthly)
                    <span class="badge bg-info text-dark align-middle ms-1" title="Yearly working days divisor">
                        {{ $workingDaysPerYear }} Working Days / Year
                    </span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-muted small text-end d-none d-md-block">
                    Employees with approved and active compensation
                    @if($record->employment_status)
                        ({{ $record->employment_status }} only),
                    @endif
                    grouped by division and department
                </div>
                @if(!empty($divisionGroups) && count($divisionGroups) > 0)
                    <button class="btn btn-success btn-sm text-nowrap" id="btn_generate_payroll" onclick="generatePayrollEntries({{ $record->id }})">
                        <i class="bi bi-gear-fill me-1"></i> Generate Payroll
                    </button>
                @endif
            </div>
        </div>

        {{-- Overlap Conflict Warning Banner --}}
        @php
            $conflictCount = count($conflictingEmployees ?? []);
        @endphp
        @if($conflictCount > 0)
            <div class="alert alert-warning d-flex align-items-center justify-content-between py-2 px-3 mb-3 border-warning shadow-sm" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-warning fs-5"></i>
                    <div>
                        <strong>Period Overlap Detected:</strong>
                        <span>{{ $conflictCount }} {{ Str::plural('employee', $conflictCount) }} in this list already {{ $conflictCount === 1 ? 'has' : 'have' }} generated entries in another payroll record overlapping this period ({{ $record->date_from->format('M d, Y') }} &ndash; {{ $record->date_to->format('M d, Y') }}).</span>
                        <div class="small text-muted mt-1">Please exclude conflicting employee(s) using the red trash icon, or modify the payroll dates before generating.</div>
                    </div>
                </div>
                <span class="badge bg-warning text-dark px-2 py-1">{{ $conflictCount }} {{ Str::plural('Conflict', $conflictCount) }}</span>
            </div>
        @endif

        {{-- Global Deduction Types Toggle --}}
        @if(isset($activeDeductionTypes) && $activeDeductionTypes->count() > 0)
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-body py-2 px-3 d-flex align-items-center justify-content-between border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-sliders text-primary"></i>
                        <span class="fw-semibold small">Active Deduction Types for this Payroll</span>
                        <span class="text-muted small d-none d-md-inline">&mdash; Uncheck to remove column globally and omit from calculation & saving</span>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary small">{{ $activeDeductionTypes->count() }} {{ Str::plural('Type', $activeDeductionTypes->count()) }}</span>
                </div>
                <div class="card-body py-2 px-3">
                    <div class="d-flex flex-wrap gap-4 align-items-center">
                        @foreach($activeDeductionTypes as $dt)
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input deduction-type-toggle" 
                                       type="checkbox" 
                                       role="switch" 
                                       id="deduction_toggle_{{ $dt->id }}" 
                                       value="{{ $dt->id }}" 
                                       checked 
                                       autocomplete="off"
                                       onchange="toggleDeductionType({{ $dt->id }}, this.checked)">
                                <label class="form-check-label small fw-medium user-select-none" for="deduction_toggle_{{ $dt->id }}">
                                    {{ $dt->name }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        @if(empty($divisionGroups) || count($divisionGroups) === 0)
            <div class="card shadow-sm border-0 text-center p-5 text-muted">
                <i class="bi bi-people display-4 mb-3 d-block text-secondary"></i>
                <h5 class="fw-semibold">No Eligible Employees Found</h5>
                <p class="small mb-0">There are no employees with an approved and active <strong>{{ ucfirst($record->employee_rate_type) }}</strong> compensation package
                    @if($record->employment_status)
                        with <strong>{{ $record->employment_status }}</strong> employment status.
                    @else
                        .
                    @endif
                </p>
            </div>
        @else
            <div class="card shadow-sm border-0 mb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                                            <tr>
                                                <th class="ps-3 text-center sticky-col-action" style="width: 60px; min-width: 60px;">Action</th>
                                                <th class="text-center sticky-col-num" style="width: 50px; min-width: 50px;">#</th>
                                                <th class="sticky-col-name" style="min-width: 250px; white-space: nowrap;">Employee Name</th>
                                                <th>Position</th>
                                                <th class="text-center" style="min-width: 140px; white-space: nowrap;">Employment Status</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Basic Pay</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Allowance</th>
                                                @if($isBimonthly)
                                                    <th class="text-end" style="min-width: 120px; white-space: nowrap;">Half-Basic</th>
                                                    <th class="text-end" style="min-width: 120px; white-space: nowrap;">Half-Allowance</th>
                                                @endif
                                                @if(!$isMonthly || $calcType === \App\Models\PayrollRecord::CALC_PRO_RATA)
                                                    <th class="text-center" style="min-width: 120px; white-space: nowrap;">Regular Days</th>
                                                @endif
                                                <th class="text-center" style="min-width: 120px; white-space: nowrap;">Overtime Days</th>
                                                <th class="text-center" style="min-width: 120px; white-space: nowrap;">{{ $daysColumnLabel }}</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Net Basic</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Net Overtime</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Net Allowance</th>
                                                <th class="text-end" style="min-width: 120px; white-space: nowrap;">Gross Pay</th>
                                                <th class="text-end text-secondary" style="min-width: 130px; white-space: nowrap;">Taxable Income</th>
                                                @foreach($activeDeductionTypes as $dt)
                                                    @if(!$dt->disable_employer_share)
                                                        <th class="text-end pe-2 text-deduction deduction-col-{{ $dt->id }}" style="white-space: nowrap;">{{ $dt->name }} (Employee)</th>
                                                        <th class="text-end pe-2 text-info deduction-col-{{ $dt->id }}" style="white-space: nowrap;">{{ $dt->name }} (Employer)</th>
                                                    @else
                                                        <th class="text-end pe-2 text-deduction deduction-col-{{ $dt->id }}" style="white-space: nowrap;">{{ $dt->name }}</th>
                                                    @endif
                                                @endforeach
                                                <th class="text-end pe-3 text-primary fw-bold" style="white-space: nowrap;">Net Pay</th>
                                            </tr>
                                        </thead>
            @foreach($divisionGroups as $divisionName => $departments)
                @php
                    $divEmployeeCount = 0;
                    foreach ($departments as $deptEmps) {
                        $divEmployeeCount += count($deptEmps);
                    }
                @endphp
                <tbody class="border-top-0">
                    <tr class="border-top border-bottom">
                        <td colspan="100%" class="p-3 bg-body-secondary">
                            <div style="position: sticky; left: 1rem; display: inline-block; z-index: 2;">
                                <span class="fw-bold fs-5 text-primary">
                                    <i class="bi bi-diagram-3-fill me-2"></i> {{ $divisionName }}
                                </span>
                                <span class="badge bg-primary ms-2">{{ $divEmployeeCount }} {{ Str::plural('employee', $divEmployeeCount) }}</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
                @foreach($departments as $deptName => $deptEmployees)
                    <tbody class="border-top-0">
                        <tr>
                            <td colspan="100%" class="p-2 bg-body-tertiary">
                                <div style="position: sticky; left: 1rem; display: inline-block; z-index: 2;">
                                    <span class="fw-semibold text-secondary">
                                        <i class="bi bi-building me-2"></i> {{ $deptName }}
                                    </span>
                                    <span class="badge bg-secondary ms-2">{{ count($deptEmployees) }} {{ Str::plural('employee', count($deptEmployees)) }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody data-department="{{ $deptName }}" data-division="{{ $divisionName }}">
@foreach($deptEmployees as $index => $emp)
                                                @include('payroll.display.partials.employee-row', ['emp' => $emp, 'index' => $index])
                                            @endforeach
                                        
                                        @php
                                            $deptTotalBasic = 0;
                                            $deptTotalAllowance = 0;
                                            $deptTotalHalfBasic = 0;
                                            $deptTotalHalfAllowance = 0;
                                            $deptTotalNetBasic = 0;
                                            $deptTotalNetOvertime = 0;
                                            $deptTotalNetAllowance = 0;
                                            $deptTotalGrossPay = 0;
                                            $deptTotalNetPay = 0;
                                            $deptDeductionTotals = [];

                                            foreach ($deptEmployees as $emp) {
                                                $b = (float) ($emp->activeCompensation?->basic ?? 0);
                                                $a = (float) ($emp->activeCompensation?->allowance ?? 0);
                                                $hb = round($b / 2, 2);
                                                $ha = round($a / 2, 2);
                                                $deptTotalBasic += $b;
                                                $deptTotalAllowance += $a;
                                                $deptTotalHalfBasic += $hb;
                                                $deptTotalHalfAllowance += $ha;

                                                if ($isMonthly) {
                                                    $dailyBasic = $workingDaysPerYear > 0 ? (($b * 12) / $workingDaysPerYear) : $b;
                                                    $dailyAllowance = $workingDaysPerYear > 0 ? (($a * 12) / $workingDaysPerYear) : $a;
                                                    if ($calcType === \App\Models\PayrollRecord::CALC_BIMONTHLY) {
                                                        $nb = $hb;
                                                        $no = 0.0;
                                                        $na = $ha;
                                                    } elseif ($calcType === \App\Models\PayrollRecord::CALC_MONTHLY) {
                                                        $nb = $b;
                                                        $no = 0.0;
                                                        $na = $a;
                                                    } else {
                                                        $basisDays = max(0, (float) $calculatedRegularDays);
                                                        $nb = round($dailyBasic * $basisDays, 2);
                                                        $no = 0.0;
                                                        $na = round($dailyAllowance * $basisDays, 2);
                                                    }
                                                } else {
                                                    $basisDays = max(0, (float) $calculatedRegularDays);
                                                    $nb = round($b * $basisDays, 2);
                                                    $no = 0.0;
                                                    $na = round($a * $basisDays, 2);
                                                }

                                                $gp = round($nb + $no + $na, 2);
                                                $deptTotalNetBasic += $nb;
                                                $deptTotalNetOvertime += $no;
                                                $deptTotalNetAllowance += $na;
                                                $deptTotalGrossPay += $gp;

                                                $empTotalEeDed = 0;
                                                foreach ($activeDeductionTypes as $dt) {
                                                    $empDed = $emp->activeDeductions
                                                        ->where('status', \App\Models\EmployeeDeduction::STATUS_ACTIVE)
                                                        ->sortByDesc('id')
                                                        ->sortByDesc('approved_at')
                                                        ->first(fn($d) => $d->deduction_type_id == $dt->id || $d->type === $dt->name);
                                                    $eeAmt = 0;
                                                    $erAmt = 0;
                                                    if ($empDed) {
                                                        if ($empDed->auto_calculate_employee_share && $empDed->deductionType) {
                                                            $eeAmt = $empDed->deductionType->evaluateEmployeeFormula($b, $a, $emp->activeCompensation?->type ?? 'Monthly', null, $nb, $na);
                                                        } else {
                                                            $eeAmt = (float) $empDed->amount_employee;
                                                        }

                                                        if (!$dt->disable_employer_share) {
                                                            if ($empDed->auto_calculate_employer_share && $empDed->deductionType) {
                                                                $erAmt = $empDed->deductionType->evaluateEmployerFormula($b, $a, $emp->activeCompensation?->type ?? 'Monthly', null, $nb, $na);
                                                            } else {
                                                                $erAmt = (float) $empDed->amount_employer;
                                                            }
                                                        }
                                                    }

                                                    $empTotalEeDed += $eeAmt;
                                                    $deptDeductionTotals[$dt->id]['ee'] = ($deptDeductionTotals[$dt->id]['ee'] ?? 0) + $eeAmt;
                                                    $deptDeductionTotals[$dt->id]['er'] = ($deptDeductionTotals[$dt->id]['er'] ?? 0) + $erAmt;
                                                }

                                                $deptTotalNetPay += max(0, $gp - $empTotalEeDed);
                                            }
                                        @endphp

                                            <tr class="fw-bold bg-body-tertiary department-subtotal">
                                                <td class="sticky-col-action"></td>
                                                <td class="sticky-col-num"></td>
                                                <td class="ps-3 text-uppercase small text-muted sticky-col-name">Grand Total</td>
                                                <td></td>
                                                <td></td>
                                                <td class="text-end font-mono">{{ number_format($deptTotalBasic, 2) }}</td>
                                                <td class="text-end font-mono">{{ number_format($deptTotalAllowance, 2) }}</td>
                                                @if($isBimonthly)
                                                    <td class="text-end font-mono">{{ number_format($deptTotalHalfBasic, 2) }}</td>
                                                    <td class="text-end font-mono">{{ number_format($deptTotalHalfAllowance, 2) }}</td>
                                                @endif
                                                @if(!$isMonthly || $calcType === \App\Models\PayrollRecord::CALC_PRO_RATA)
                                                    <td class="text-center font-mono text-muted">-</td>
                                                @endif
                                                <td class="text-center font-mono text-muted">-</td>
                                                <td class="text-center font-mono text-muted">-</td>
                                                <td class="text-end font-mono dept-total-net-basic">{{ number_format($deptTotalNetBasic, 2) }}</td>
                                                <td class="text-end font-mono dept-total-net-overtime">{{ number_format($deptTotalNetOvertime, 2) }}</td>
                                                <td class="text-end font-mono dept-total-net-allowance">{{ number_format($deptTotalNetAllowance, 2) }}</td>
                                                <td class="text-end font-mono text-success dept-total-gross-pay">{{ number_format($deptTotalGrossPay, 2) }}</td>
                                                @foreach($activeDeductionTypes as $dt)
                                                    @if(!$dt->disable_employer_share)
                                                        <td class="text-end font-mono text-deduction pe-2 deduction-col-{{ $dt->id }}">
                                                            {{ ($deptDeductionTotals[$dt->id]['ee'] ?? 0) > 0 ? number_format($deptDeductionTotals[$dt->id]['ee'], 2) : '-' }}
                                                        </td>
                                                        <td class="text-end font-mono text-info pe-2 deduction-col-{{ $dt->id }}">
                                                            {{ ($deptDeductionTotals[$dt->id]['er'] ?? 0) > 0 ? number_format($deptDeductionTotals[$dt->id]['er'], 2) : '-' }}
                                                        </td>
                                                    @else
                                                        <td class="text-end font-mono text-deduction pe-2 deduction-col-{{ $dt->id }}">
                                                            {{ ($deptDeductionTotals[$dt->id]['ee'] ?? 0) > 0 ? number_format($deptDeductionTotals[$dt->id]['ee'], 2) : '-' }}
                                                        </td>
                                                    @endif
                                                @endforeach
                                                <td class="text-end font-mono text-primary pe-3 dept-total-net-pay">{{ number_format($deptTotalNetPay, 2) }}</td>
                                            </tr>
                                        
                    </tbody>
                @endforeach
            @endforeach
                </table>
            </div>
        </div>
        @endif
    </div>

    <script>
        function calculateRowPayroll(input) {
            const row = input.closest('tr');
            if (!row) return;

            const daysInput = row.querySelector('.days-input');
            const regularDaysInput = row.querySelector('.regular-days-input');
            const overtimeDaysInput = row.querySelector('.overtime-days-input');

            const isMonthly = daysInput ? daysInput.dataset.isMonthly === 'true' : false;
            const dailyBasic = parseFloat(daysInput?.dataset.dailyBasic) || 0;
            const dailyAllowance = parseFloat(daysInput?.dataset.dailyAllowance) || 0;

            let netBasic = 0;
            let netOvertime = 0;
            let netAllowance = 0;

            if (isMonthly) {
                const calcType = daysInput?.dataset.calcType || 'Pro Rata';
                const overtimeDays = parseFloat(overtimeDaysInput?.value) || 0;
                const absentDays = parseFloat(daysInput?.value) || 0;

                if (calcType === 'Bimonthly') {
                    const halfBasic = parseFloat(daysInput?.dataset.halfBasic) || ((parseFloat(daysInput?.dataset.basic) || 0) / 2);
                    const halfAllowance = parseFloat(daysInput?.dataset.halfAllowance) || ((parseFloat(daysInput?.dataset.allowance) || 0) / 2);
                    netBasic = Math.max(0, Math.round((halfBasic - (dailyBasic * absentDays)) * 100) / 100);
                    netOvertime = Math.round((dailyBasic * overtimeDays) * 100) / 100;
                    netAllowance = Math.max(0, Math.round((halfAllowance - (dailyAllowance * absentDays)) * 100) / 100);
                } else if (calcType === 'Monthly') {
                    const basic = parseFloat(daysInput?.dataset.basic) || 0;
                    const allowance = parseFloat(daysInput?.dataset.allowance) || 0;
                    netBasic = Math.max(0, Math.round((basic - (dailyBasic * absentDays)) * 100) / 100);
                    netOvertime = Math.round((dailyBasic * overtimeDays) * 100) / 100;
                    netAllowance = Math.max(0, Math.round((allowance - (dailyAllowance * absentDays)) * 100) / 100);
                } else {
                    const regularDays = parseFloat(regularDaysInput?.value) || 0;
                    const effectiveDays = Math.max(0, regularDays - absentDays);
                    netBasic = Math.round((dailyBasic * effectiveDays) * 100) / 100;
                    netOvertime = Math.round((dailyBasic * overtimeDays) * 100) / 100;
                    netAllowance = Math.round((dailyAllowance * effectiveDays) * 100) / 100;
                }
            } else {
                // Daily pro-rata: Daily Rate * (Regular Days - Absent Days)
                const regularDays = parseFloat(regularDaysInput?.value) || 0;
                const absentDays = parseFloat(daysInput?.value) || 0;
                const overtimeDays = parseFloat(overtimeDaysInput?.value) || 0;
                const effectiveDays = Math.max(0, regularDays - absentDays);
                netBasic = Math.round((dailyBasic * effectiveDays) * 100) / 100;
                netOvertime = Math.round((dailyBasic * overtimeDays) * 100) / 100;
                netAllowance = Math.round((dailyAllowance * effectiveDays) * 100) / 100;
            }

            const grossPay = Math.round((netBasic + netOvertime + netAllowance) * 100) / 100;

            // Sum all employee share deductions in this row (excluding employer share and hidden columns)
            let totalEmployeeDeductions = 0;
            row.querySelectorAll('td.employee-deduction-cell').forEach(cell => {
                if (cell.style.display === 'none') {
                    return;
                }
                const val = parseFloat(cell.dataset.amount) || 0;
                totalEmployeeDeductions += val;
            });

            const netPay = Math.max(0, Math.round((grossPay - totalEmployeeDeductions) * 100) / 100);

            const netBasicEl = row.querySelector('.net-basic-val');
            const netOvertimeEl = row.querySelector('.net-overtime-val');
            const netAllowanceEl = row.querySelector('.net-allowance-val');
            const grossPayEl = row.querySelector('.gross-pay-val');
            const netPayEl = row.querySelector('.net-pay-val');

            if (netBasicEl) netBasicEl.textContent = formatCurrency(netBasic);
            if (netOvertimeEl) netOvertimeEl.textContent = formatCurrency(netOvertime);
            if (netAllowanceEl) netAllowanceEl.textContent = formatCurrency(netAllowance);
            if (grossPayEl) grossPayEl.textContent = formatCurrency(grossPay);
            if (netPayEl) netPayEl.textContent = formatCurrency(netPay);

            // Update table footer totals
            const tbody = row.closest('tbody');
            if (tbody) {
                let sumNetBasic = 0;
                let sumNetOvertime = 0;
                let sumNetAllowance = 0;
                let sumGrossPay = 0;
                let sumNetPay = 0;

                tbody.querySelectorAll('tr.employee-row').forEach(r => {
                    const nb = r.querySelector('.net-basic-val');
                    const no = r.querySelector('.net-overtime-val');
                    const na = r.querySelector('.net-allowance-val');
                    const gp = r.querySelector('.gross-pay-val');
                    const np = r.querySelector('.net-pay-val');

                    if (nb) sumNetBasic += parseNumeric(nb.textContent);
                    if (no) sumNetOvertime += parseNumeric(no.textContent);
                    if (na) sumNetAllowance += parseNumeric(na.textContent);
                    if (gp) sumGrossPay += parseNumeric(gp.textContent);
                    if (np) sumNetPay += parseNumeric(np.textContent);
                });

                const tfoot = tbody.querySelector('.department-subtotal');
                if (tfoot) {
                    const fNb = tfoot.querySelector('.dept-total-net-basic');
                    const fNo = tfoot.querySelector('.dept-total-net-overtime');
                    const fNa = tfoot.querySelector('.dept-total-net-allowance');
                    const fGp = tfoot.querySelector('.dept-total-gross-pay');
                    const fNp = tfoot.querySelector('.dept-total-net-pay');

                    if (fNb) fNb.textContent = formatCurrency(sumNetBasic);
                    if (fNo) fNo.textContent = formatCurrency(sumNetOvertime);
                    if (fNa) fNa.textContent = formatCurrency(sumNetAllowance);
                    if (fGp) fGp.textContent = formatCurrency(sumGrossPay);
                    if (fNp) fNp.textContent = formatCurrency(sumNetPay);
                }
            }

            updateOverallGrandTotal();
        }

        function updateOverallGrandTotal() {
            let totalEmployees = 0;
            let sumGrossBasic = 0;
            let sumGrossAllowance = 0;
            let sumNetBasic = 0;
            let sumNetOvertime = 0;
            let sumNetAllowance = 0;
            let sumGrossPay = 0;
            let sumNetPay = 0;
            const deductionEeTotals = {};
            const deductionErTotals = {};

            document.querySelectorAll('tbody tr').forEach(row => {
                const daysInput = row.querySelector('.days-input');
                if (!daysInput) return;

                totalEmployees++;
                const basic = parseFloat(daysInput.dataset.basic) || 0;
                const allowance = parseFloat(daysInput.dataset.allowance) || 0;
                sumGrossBasic += basic;
                sumGrossAllowance += allowance;

                const nbEl = row.querySelector('.net-basic-val');
                const noEl = row.querySelector('.net-overtime-val');
                const naEl = row.querySelector('.net-allowance-val');
                const gpEl = row.querySelector('.gross-pay-val');
                const npEl = row.querySelector('.net-pay-val');

                if (nbEl) sumNetBasic += parseNumeric(nbEl.textContent);
                if (noEl) sumNetOvertime += parseNumeric(noEl.textContent);
                if (naEl) sumNetAllowance += parseNumeric(naEl.textContent);
                if (gpEl) sumGrossPay += parseNumeric(gpEl.textContent);
                if (npEl) sumNetPay += parseNumeric(npEl.textContent);

                row.querySelectorAll('td.employee-deduction-cell').forEach(cell => {
                    const dtId = cell.dataset.deductionId;
                    if (!dtId) return;
                    if (cell.style.display === 'none') return;
                    const amt = parseFloat(cell.dataset.amount) || 0;
                    deductionEeTotals[dtId] = (deductionEeTotals[dtId] || 0) + amt;
                });

                row.querySelectorAll('td[data-share="employer"]').forEach(cell => {
                    const dtId = cell.dataset.deductionId;
                    if (!dtId) return;
                    if (cell.style.display === 'none') return;
                    const amt = parseFloat(cell.dataset.amount) || 0;
                    deductionErTotals[dtId] = (deductionErTotals[dtId] || 0) + amt;
                });
            });

            if (totalEmployees === 0) return;

            let totalEeDeductions = 0;
            let totalErContributions = 0;

            for (const dtId in deductionEeTotals) {
                totalEeDeductions += deductionEeTotals[dtId];
                const el = document.getElementById(`overall-ded-ee-${dtId}`);
                if (el) el.textContent = deductionEeTotals[dtId] > 0 ? formatCurrency(deductionEeTotals[dtId]) : '-';
            }

            for (const dtId in deductionErTotals) {
                totalErContributions += deductionErTotals[dtId];
                const el = document.getElementById(`overall-ded-er-${dtId}`);
                if (el) el.textContent = deductionErTotals[dtId] > 0 ? formatCurrency(deductionErTotals[dtId]) : '-';
            }

            document.querySelectorAll('.deduction-type-toggle').forEach(cb => {
                const dtId = cb.value;
                const row = document.querySelector(`.deduction-summary-row-${dtId}`);
                if (row) {
                    row.style.display = cb.checked ? '' : 'none';
                }
            });

            const sumTotalGrossAmount = sumGrossBasic + sumGrossAllowance;
            sumGrossPay = Math.round((sumNetBasic + sumNetOvertime + sumNetAllowance) * 100) / 100;
            sumNetPay = Math.max(0, Math.round((sumGrossPay - totalEeDeductions) * 100) / 100);

            const elEmpCount = document.getElementById('overall-total-employees');
            const elNetBasic = document.getElementById('overall-net-basic');
            const elNetOvertime = document.getElementById('overall-net-overtime');
            const elNetAllowance = document.getElementById('overall-net-allowance');
            const elGrossPayRow = document.getElementById('overall-gross-pay-row');
            const elTotalEeRow = document.getElementById('overall-total-ee-deductions-row');
            const elTotalErRow = document.getElementById('overall-total-er-contributions-row');
            const elNetPayRow = document.getElementById('overall-net-pay-row');

            if (elEmpCount) elEmpCount.textContent = totalEmployees;
            if (elNetBasic) elNetBasic.textContent = formatCurrency(sumNetBasic);
            if (elNetOvertime) elNetOvertime.textContent = formatCurrency(sumNetOvertime);
            if (elNetAllowance) elNetAllowance.textContent = formatCurrency(sumNetAllowance);
            if (elGrossPayRow) elGrossPayRow.textContent = formatCurrency(sumGrossPay);
            if (elTotalEeRow) elTotalEeRow.textContent = formatCurrency(totalEeDeductions);
            if (elTotalErRow) elTotalErRow.textContent = formatCurrency(totalErContributions);
            if (elNetPayRow) elNetPayRow.textContent = formatCurrency(sumNetPay);
        }

        function updateCustomDeduction(input) {
            const minVal = parseFloat(input.min) || parseFloat(input.dataset.originalAmount) || 0;
            let currentVal = parseFloat(input.value);

            if (isNaN(currentVal) || currentVal < minVal) {
                currentVal = minVal;
            }

            const td = input.closest('td');
            if (td) {
                td.dataset.amount = currentVal;
            }

            calculateRowPayroll(input);
        }

        function parseNumeric(str) {
            if (!str) return 0;
            const clean = str.replace(/[^0-9.-]/g, '');
            return parseFloat(clean) || 0;
        }

        function formatCurrency(amount) {
            return amount.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function saveFormState() {
            const state = {
                regular: {},
                overtime: {},
                days: {},
                customDeductions: {},
                deductionToggles: {}
            };
            document.querySelectorAll('.regular-days-input').forEach(i => {
                if (i.dataset.employeeId) state.regular[i.dataset.employeeId] = i.value;
            });
            document.querySelectorAll('.overtime-days-input').forEach(i => {
                if (i.dataset.employeeId) state.overtime[i.dataset.employeeId] = i.value;
            });
            document.querySelectorAll('.days-input').forEach(i => {
                if (i.dataset.employeeId) state.days[i.dataset.employeeId] = i.value;
            });
            document.querySelectorAll('.custom-deduction-input').forEach(i => {
                if (i.dataset.employeeId && i.dataset.deductionId && i.dataset.share) {
                    const key = i.dataset.employeeId + '_' + i.dataset.deductionId + '_' + i.dataset.share;
                    state.customDeductions[key] = i.value;
                }
            });
            document.querySelectorAll('.deduction-type-toggle').forEach(cb => {
                state.deductionToggles[cb.value] = cb.checked;
            });
            try {
                sessionStorage.setItem('payroll_state_{{ $record->id }}', JSON.stringify(state));
            } catch (e) {}
        }

        function restoreFormState() {
            try {
                const raw = sessionStorage.getItem('payroll_state_{{ $record->id }}');
                if (!raw) return;
                const state = JSON.parse(raw);
                if (state.regular) {
                    for (const id in state.regular) {
                        const el = document.querySelector(`.regular-days-input[data-employee-id="${id}"]`);
                        if (el) el.value = state.regular[id];
                    }
                }
                if (state.overtime) {
                    for (const id in state.overtime) {
                        const el = document.querySelector(`.overtime-days-input[data-employee-id="${id}"]`);
                        if (el) el.value = state.overtime[id];
                    }
                }
                if (state.days) {
                    for (const id in state.days) {
                        const el = document.querySelector(`.days-input[data-employee-id="${id}"]`);
                        if (el) el.value = state.days[id];
                    }
                }
                if (state.customDeductions) {
                    for (const key in state.customDeductions) {
                        const [empId, dtId, share] = key.split('_');
                        const el = document.querySelector(`.custom-deduction-input[data-employee-id="${empId}"][data-deduction-id="${dtId}"][data-share="${share}"]`);
                        if (el) {
                            el.value = state.customDeductions[key];
                            const td = el.closest('td');
                            if (td) td.dataset.amount = parseFloat(el.value) || 0;
                        }
                    }
                }
                if (state.deductionToggles) {
                    for (const id in state.deductionToggles) {
                        const cb = document.getElementById('deduction_toggle_' + id);
                        if (cb) cb.checked = state.deductionToggles[id];
                    }
                }
            } catch (e) {}
        }

        function recalculateAllRows() {
            // Sync all deduction column visibility to actual checkbox states
            document.querySelectorAll('.deduction-type-toggle').forEach(cb => {
                const dtId = cb.value;
                document.querySelectorAll(`.deduction-col-${dtId}`).forEach(el => {
                    el.style.display = cb.checked ? '' : 'none';
                });
                const summaryRow = document.querySelector(`.deduction-summary-row-${dtId}`);
                if (summaryRow) {
                    summaryRow.style.display = cb.checked ? '' : 'none';
                }
            });

            // Unconditionally recalculate every single employee row based on current input values
            document.querySelectorAll('tbody tr.employee-row').forEach(row => {
                const daysInput = row.querySelector('.days-input');
                if (daysInput) {
                    calculateRowPayroll(daysInput);
                }
            });

            updateOverallGrandTotal();
        }

        function initPage() {
            restoreFormState();
            recalculateAllRows();
        }

        document.addEventListener('DOMContentLoaded', initPage);
        window.addEventListener('pageshow', initPage);

        document.addEventListener('input', function (e) {
            if (e.target.matches('.days-input, .regular-days-input, .overtime-days-input, .custom-deduction-input')) {
                if (e.target.matches('.custom-deduction-input')) {
                    updateCustomDeduction(e.target);
                } else {
                    calculateRowPayroll(e.target);
                }
                saveFormState();
            }
        });

        document.addEventListener('change', function (e) {
            if (e.target.matches('.days-input, .regular-days-input, .overtime-days-input, .custom-deduction-input')) {
                if (e.target.matches('.custom-deduction-input')) {
                    updateCustomDeduction(e.target);
                } else {
                    calculateRowPayroll(e.target);
                }
                saveFormState();
            }
        });

        function toggleDeductionType(deductionTypeId, isChecked) {
            document.querySelectorAll(`.deduction-col-${deductionTypeId}`).forEach(el => {
                el.style.display = isChecked ? '' : 'none';
            });

            document.querySelectorAll('tbody tr.employee-row').forEach(row => {
                const daysInput = row.querySelector('.days-input');
                if (daysInput) {
                    calculateRowPayroll(daysInput);
                }
            });

            updateOverallGrandTotal();
            saveFormState();
        }

        function generatePayrollEntries(recordId) {
            if (!confirm('Are you sure you want to generate payroll entries for this period?')) {
                return;
            }

            if (window.$ui && window.$ui.blockUI) {
                window.$ui.blockUI();
            }

            const daysData = {};
            document.querySelectorAll('.days-input').forEach(input => {
                const empId = input.dataset.employeeId;
                if (empId) {
                    daysData[empId] = input.value !== '' ? parseFloat(input.value) : 0;
                }
            });

            const regularDaysData = {};
            document.querySelectorAll('.regular-days-input').forEach(input => {
                const empId = input.dataset.employeeId;
                if (empId) {
                    regularDaysData[empId] = input.value !== '' ? parseFloat(input.value) : 0;
                }
            });

            const overtimeDaysData = {};
            document.querySelectorAll('.overtime-days-input').forEach(input => {
                const empId = input.dataset.employeeId;
                if (empId) {
                    overtimeDaysData[empId] = input.value !== '' ? parseFloat(input.value) : 0;
                }
            });

            const customDeductionsData = {};
            document.querySelectorAll('.custom-deduction-input').forEach(input => {
                const empId = input.dataset.employeeId;
                const dtId = input.dataset.deductionId;
                const share = input.dataset.share;
                const val = parseFloat(input.value);
                const min = parseFloat(input.min) || 0;
                if (empId && dtId && share) {
                    if (!customDeductionsData[empId]) customDeductionsData[empId] = {};
                    if (!customDeductionsData[empId][dtId]) customDeductionsData[empId][dtId] = {};
                    customDeductionsData[empId][dtId][share] = Math.max(min, isNaN(val) ? min : val);
                }
            });

            const excludedDeductions = [];
            const deductionToggles = {};
            const columnFlags = {};
            document.querySelectorAll('.deduction-type-toggle').forEach(cb => {
                const dtId = parseInt(cb.value);
                const isChecked = cb.checked;
                deductionToggles[dtId] = isChecked;
                if (!isChecked) {
                    excludedDeductions.push(dtId);
                }
                columnFlags[dtId] = {
                    id: dtId,
                    is_toggled: isChecked,
                };
            });

            const postFn = window.$_POST || function(url, data) {
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(data)
                }).then(async res => {
                    const data = await res.json();
                    if (!res.ok) {
                        return Promise.reject(data);
                    }
                    return data;
                });
            };

            postFn(`/api/payroll/${recordId}/generate-entries`, { 
                days: daysData,
                regular_days: regularDaysData,
                overtime_days: overtimeDaysData,
                custom_deductions: customDeductionsData,
                excluded_deduction_type_ids: excludedDeductions,
                deduction_toggles: deductionToggles,
                column_flags: columnFlags
            })
                .then(reply => {
                    if (window.$ui && window.$ui.unblockUI) {
                        window.$ui.unblockUI();
                    }
                    if (reply.status <= 0) {
                        alert(reply.message || 'Error generating payroll');
                        return;
                    }
                    sessionStorage.removeItem('payroll_state_{{ $record->id }}');
                    window.location.reload();
                })
                .catch(err => {
                    if (window.$ui && window.$ui.unblockUI) {
                        window.$ui.unblockUI();
                    }
                    let msg = err.message || 'An error occurred during payroll generation.';
                    if (err.conflicts && err.conflicts.length > 0) {
                        msg += "\n\nConflicts:\n" + err.conflicts.join("\n");
                    }
                    alert(msg);
                });
        }

        function excludeEmployee(recordId, employeeId, employeeName) {
            if (!confirm(`Are you sure you want to remove ${employeeName || 'this employee'} from this payroll record filter?`)) {
                return;
            }

            if (window.$ui && window.$ui.blockUI) {
                window.$ui.blockUI();
            }

            const postFn = window.$_POST || function(url, data) {
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(data)
                }).then(async res => {
                    const data = await res.json();
                    if (!res.ok) {
                        return Promise.reject(data);
                    }
                    return data;
                });
            };

            postFn(`/api/payroll/${recordId}/exclude-employee/${employeeId}`, {})
                .then(reply => {
                    if (window.$ui && window.$ui.unblockUI) {
                        window.$ui.unblockUI();
                    }
                    if (reply.status <= 0) {
                        alert(reply.message || 'Error removing employee');
                        return;
                    }

                    // Remove employee row from department table
                    const empRow = document.getElementById('employee-row-' + employeeId);
                    const table = empRow ? empRow.closest('table') : null;
                    if (empRow) {
                        empRow.remove();
                    }

                    // Re-index remaining rows in that department table
                    if (table) {
                        table.querySelectorAll('tbody tr.employee-row').forEach((r, idx) => {
                            const numCell = r.querySelector('.sticky-col-num');
                            if (numCell) numCell.textContent = idx + 1;
                        });
                    }

                    // Append exclusion row to excluded employees table
                    if (reply.row_html) {
                        const excludedTbody = document.getElementById('excluded-employees-tbody');
                        if (excludedTbody) {
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = `<table><tbody>${reply.row_html}</tbody></table>`;
                            const newExclRow = tempDiv.querySelector('tr');
                            if (newExclRow) {
                                excludedTbody.appendChild(newExclRow);
                            }
                        }
                    }

                    // Show container and update badge
                    const cardContainer = document.getElementById('excluded-employees-card-container');
                    if (cardContainer) cardContainer.classList.remove('d-none');
                    const badge = document.getElementById('excluded-count-badge');
                    const count = document.querySelectorAll('#excluded-employees-tbody tr').length;
                    if (badge) badge.textContent = count + ' ' + (count === 1 ? 'Employee' : 'Employees');

                    recalculateAllRows();
                    saveFormState();
                })
                .catch(err => {
                    if (window.$ui && window.$ui.unblockUI) {
                        window.$ui.unblockUI();
                    }
                    alert(err.message || 'An error occurred while removing employee.');
                });
        }

        function includeEmployee(recordId, employeeId, employeeName) {
            if (!confirm(`Are you sure you want to restore ${employeeName || 'this employee'} to this payroll record?`)) {
                return;
            }

            if (window.$ui && window.$ui.blockUI) {
                window.$ui.blockUI();
            }

            const postFn = window.$_POST || function(url, data) {
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(data)
                }).then(async res => {
                    const data = await res.json();
                    if (!res.ok) {
                        return Promise.reject(data);
                    }
                    return data;
                });
            };

            postFn(`/api/payroll/${recordId}/include-employee/${employeeId}`, {})
                .then(reply => {
                    if (window.$ui && window.$ui.unblockUI) {
                        window.$ui.unblockUI();
                    }
                    if (reply.status <= 0) {
                        alert(reply.message || 'Error restoring employee');
                        return;
                    }

                    // Remove row from excluded table
                    const exclRow = document.getElementById('exclusion-row-' + employeeId);
                    if (exclRow) {
                        exclRow.remove();
                    }

                    // Update badge and container visibility
                    const remaining = document.querySelectorAll('#excluded-employees-tbody tr').length;
                    const badge = document.getElementById('excluded-count-badge');
                    if (badge) badge.textContent = remaining + ' ' + (remaining === 1 ? 'Employee' : 'Employees');
                    if (remaining === 0) {
                        const cardContainer = document.getElementById('excluded-employees-card-container');
                        if (cardContainer) cardContainer.classList.add('d-none');
                    }

                    // Restore employee row into department table
                    let empRow = document.getElementById('employee-row-' + employeeId);
                    if (empRow) {
                        empRow.style.display = '';
                        empRow.classList.remove('d-none');
                    } else if (reply.row_html) {
                        const targetTbody = document.querySelector(`tbody[data-department="${reply.department_name}"]`) 
                            || document.querySelector('tbody[data-department]')
                            || document.querySelector('.table-responsive table tbody');
                        if (targetTbody) {
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = `<table><tbody>${reply.row_html}</tbody></table>`;
                            const newRow = tempDiv.querySelector('tr');
                            if (newRow) {
                                targetTbody.appendChild(newRow);
                            }

                            // Re-index rows in that department table
                            targetTbody.querySelectorAll('tr.employee-row').forEach((r, idx) => {
                                const numCell = r.querySelector('.sticky-col-num');
                                if (numCell) numCell.textContent = idx + 1;
                            });
                        }
                    }

                    recalculateAllRows();
                    saveFormState();
                })
                .catch(err => {
                    if (window.$ui && window.$ui.unblockUI) {
                        window.$ui.unblockUI();
                    }
                    alert(err.message || 'An error occurred while restoring employee.');
                });
        }
    </script>
@endif

{{-- Overall Grand Total Info Card for All Columns --}}
@php
    $overallTotalEmployees = 0;
    $overallGrossBasic = 0.0;
    $overallGrossAllowance = 0.0;
    $overallNetBasic = 0.0;
    $overallNetOvertime = 0.0;
    $overallNetAllowance = 0.0;
    $overallGrossPay = 0.0;
    $overallTaxableIncome = 0.0;
    $overallNetPay = 0.0;
    $overallTotalEeDeductions = 0.0;
    $overallTotalErContributions = 0.0;
    $overallDeductionTotals = [];

    foreach ($activeDeductionTypes as $dt) {
        $overallDeductionTotals[$dt->id] = ['ee' => 0.0, 'er' => 0.0];
    }

    if ($hasEntries) {
        $overallTotalEmployees = $entries->count();
        $overallGrossBasic = (float) $entries->sum('gross_basic');
        $overallGrossAllowance = (float) $entries->sum('gross_allowance');
        $overallNetBasic = (float) $entries->sum('net_basic');
        $overallNetOvertime = (float) $entries->sum('net_overtime');
        $overallNetAllowance = (float) $entries->sum('net_allowance');
        $overallGrossPay = (float) $entries->sum(fn($e) => $e->gross_pay);
        $overallTaxableIncome = (float) $entries->sum('taxable_income');
        $overallNetPay = (float) $entries->sum(fn($e) => $e->net_pay);

        foreach ($entries as $e) {
            foreach ($activeDeductionTypes as $dt) {
                $ded = $e->deductions->first(fn($x) => $x->employeeDeduction?->deduction_type_id == $dt->id || $x->employeeDeduction?->type === $dt->name);
                if ($ded) {
                    $eeAmt = (float) $ded->amount;
                    $erAmt = (float) ($ded->amount_employer ?? $ded->employeeDeduction?->amount_employer ?? 0);
                    $overallDeductionTotals[$dt->id]['ee'] += $eeAmt;
                    $overallDeductionTotals[$dt->id]['er'] += $erAmt;
                    $overallTotalEeDeductions += $eeAmt;
                    $overallTotalErContributions += $erAmt;
                }
            }
        }
    } else {
        $allDivGroups = $employeesByDivision ?? [];
        if (empty($allDivGroups) && !empty($employeesByDepartment)) {
            $allDivGroups = ['All Divisions' => $employeesByDepartment];
        }

        foreach ($allDivGroups as $divName => $depts) {
            foreach ($depts as $deptName => $deptEmps) {
                foreach ($deptEmps as $emp) {
                    $overallTotalEmployees++;
                    $b = (float) ($emp->activeCompensation?->basic ?? 0);
                    $a = (float) ($emp->activeCompensation?->allowance ?? 0);
                    $overallGrossBasic += $b;
                    $overallGrossAllowance += $a;

                    if ($isMonthly) {
                        $dailyBasic = $workingDaysPerYear > 0 ? (($b * 12) / $workingDaysPerYear) : $b;
                        $dailyAllowance = $workingDaysPerYear > 0 ? (($a * 12) / $workingDaysPerYear) : $a;
                        $basisDays = max(0, (float) $calculatedRegularDays);
                        $nb = round($dailyBasic * $basisDays, 2);
                        $no = 0.0;
                        $na = round($dailyAllowance * $basisDays, 2);
                    } else {
                        $basisDays = max(0, (float) $calculatedRegularDays);
                        $nb = round($b * $basisDays, 2);
                        $no = 0.0;
                        $na = round($a * $basisDays, 2);
                    }
                    $gp = round($nb + $no + $na, 2);
                    $overallNetBasic += $nb;
                    $overallNetOvertime += $no;
                    $overallNetAllowance += $na;
                    $overallGrossPay += $gp;

                    $empEeTotal = 0.0;
                    foreach ($activeDeductionTypes as $dt) {
                        $empDed = $emp->activeDeductions
                            ->where('status', \App\Models\EmployeeDeduction::STATUS_ACTIVE)
                            ->sortByDesc('id')
                            ->sortByDesc('approved_at')
                            ->first(fn($d) => $d->deduction_type_id == $dt->id || $d->type === $dt->name);
                        $eeAmt = 0.0;
                        $erAmt = 0.0;
                        if ($empDed) {
                            if ($empDed->auto_calculate_employee_share && $empDed->deductionType) {
                                $eeAmt = (float) $empDed->deductionType->evaluateEmployeeFormula($b, $a, $emp->activeCompensation?->type ?? 'Monthly', null, $nb, $na);
                            } else {
                                $eeAmt = (float) $empDed->amount_employee;
                            }

                            if (!$dt->disable_employer_share) {
                                if ($empDed->auto_calculate_employer_share && $empDed->deductionType) {
                                    $erAmt = (float) $empDed->deductionType->evaluateEmployerFormula($b, $a, $emp->activeCompensation?->type ?? 'Monthly', null, $nb, $na);
                                } else {
                                    $erAmt = (float) $empDed->amount_employer;
                                }
                            }
                        }

                        $empEeTotal += $eeAmt;
                        $overallDeductionTotals[$dt->id]['ee'] += $eeAmt;
                        $overallDeductionTotals[$dt->id]['er'] += $erAmt;
                        $overallTotalEeDeductions += $eeAmt;
                        $overallTotalErContributions += $erAmt;
                    }

                    $overallNetPay += max(0, $gp - $empEeTotal);
                }
            }
        }
    }
@endphp

@if($overallTotalEmployees > 0)
    <div class="m-4">
        <div class="card shadow-sm border-0 border-start border-primary border-4">
            <div class="card-header bg-body py-3 px-3 d-flex justify-content-between align-items-center border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-calculator-fill text-primary fs-5"></i>
                    <span class="fw-bold fs-6">Overall Grand Total Summary</span>
                    <span class="badge bg-secondary-subtle text-secondary ms-2 border">
                        Total Employees: <strong id="overall-total-employees">{{ $overallTotalEmployees }}</strong>
                    </span>
                </div>
                <span class="badge bg-primary text-uppercase">{{ $record->pay_type }} &bull; {{ $record->employee_rate_type }} Rate</span>
            </div>
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="bg-body-tertiary">
                            <tr>
                                <th class="ps-3" style="width: 40%;">Item</th>
                                <th class="text-end" style="width: 20%;">Pay</th>
                                <th class="text-end" style="width: 20%;">Employee Share</th>
                                <th class="text-end pe-3" style="width: 20%;">Employer Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="ps-3 fw-semibold">Net Basic</td>
                                <td class="text-end font-mono" id="overall-net-basic">{{ number_format($overallNetBasic, 2) }}</td>
                                <td class="text-end font-mono text-muted">-</td>
                                <td class="text-end font-mono text-muted pe-3">-</td>
                            </tr>
                            <tr>
                                <td class="ps-3 fw-semibold">Net Overtime</td>
                                <td class="text-end font-mono" id="overall-net-overtime">{{ number_format($overallNetOvertime, 2) }}</td>
                                <td class="text-end font-mono text-muted">-</td>
                                <td class="text-end font-mono text-muted pe-3">-</td>
                            </tr>
                            <tr>
                                <td class="ps-3 fw-semibold">Net Allowance</td>
                                <td class="text-end font-mono" id="overall-net-allowance">{{ number_format($overallNetAllowance, 2) }}</td>
                                <td class="text-end font-mono text-muted">-</td>
                                <td class="text-end font-mono text-muted pe-3">-</td>
                            </tr>
                            <tr class="table-group-divider bg-body-tertiary">
                                <td class="ps-3 fw-bold text-success">Gross Pay</td>
                                <td class="text-end font-mono fw-bold text-success" id="overall-gross-pay-row">{{ number_format($overallGrossPay, 2) }}</td>
                                <td class="text-end font-mono text-muted">-</td>
                                <td class="text-end font-mono text-muted pe-3">-</td>
                            </tr>
                            <tr>
                                <td class="ps-3 fw-semibold text-secondary">Taxable Income</td>
                                <td class="text-end font-mono text-secondary" id="overall-taxable-income">{{ number_format($overallTaxableIncome, 2) }}</td>
                                <td class="text-end font-mono text-muted">-</td>
                                <td class="text-end font-mono text-muted pe-3">-</td>
                            </tr>
                            @foreach($activeDeductionTypes as $dt)
                                <tr class="deduction-summary-row-{{ $dt->id }}">
                                    <td class="ps-3">
                                        <span class="fw-semibold text-deduction">{{ $dt->name }}</span>
                                    </td>
                                    <td class="text-end font-mono text-muted">-</td>
                                    <td class="text-end font-mono text-deduction deduction-ee-summary-val" data-deduction-id="{{ $dt->id }}" id="overall-ded-ee-{{ $dt->id }}">
                                        {{ ($overallDeductionTotals[$dt->id]['ee'] ?? 0) > 0 ? number_format($overallDeductionTotals[$dt->id]['ee'], 2) : '-' }}
                                    </td>
                                    <td class="text-end font-mono text-info pe-3 deduction-er-summary-val" data-deduction-id="{{ $dt->id }}" id="overall-ded-er-{{ $dt->id }}">
                                        @if(!$dt->disable_employer_share)
                                            {{ ($overallDeductionTotals[$dt->id]['er'] ?? 0) > 0 ? number_format($overallDeductionTotals[$dt->id]['er'], 2) : '-' }}
                                        @else
                                            <span class="text-muted small">Disabled</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="table-group-divider bg-body-tertiary">
                                <td class="ps-3 fw-bold">Total Deductions</td>
                                <td class="text-end font-mono text-muted">-</td>
                                <td class="text-end font-mono fw-bold text-deduction" id="overall-total-ee-deductions-row">{{ number_format($overallTotalEeDeductions, 2) }}</td>
                                <td class="text-end font-mono fw-bold text-info pe-3" id="overall-total-er-contributions-row">{{ number_format($overallTotalErContributions, 2) }}</td>
                            </tr>
                            <tr class="fw-bold bg-body-tertiary border-top border-primary border-2">
                                <td class="ps-3 text-uppercase text-primary fs-6">Grand Total</td>
                                <td class="text-end font-mono fw-bold text-primary fs-5" id="overall-net-pay-row">{{ number_format($overallNetPay, 2) }}</td>
                                <td class="text-end font-mono text-muted">-</td>
                                <td class="text-end font-mono text-muted pe-3">-</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Transparency Section: Removed Employees from Filter --}}
<div class="m-4 {{ (!isset($excludedEmployees) || $excludedEmployees->count() === 0) ? 'd-none' : '' }}" id="excluded-employees-card-container">
    <div class="card shadow-sm border-0 border-start border-warning border-4" id="excluded-employees-card">
        <div class="card-header bg-body py-3 px-3 d-flex justify-content-between align-items-center border-bottom">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-person-x-fill text-warning fs-5"></i>
                <span class="fw-bold fs-6">Removed Employees from Filter (Transparency Log)</span>
            </div>
            <span class="badge bg-warning text-dark" id="excluded-count-badge">{{ isset($excludedEmployees) ? $excludedEmployees->count() : 0 }} {{ Str::plural('Employee', isset($excludedEmployees) ? $excludedEmployees->count() : 0) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-body-tertiary">
                        <tr>
                            <th class="ps-3" style="width: 50px;">#</th>
                            <th style="min-width: 240px; white-space: nowrap;">Employee Name</th>
                            <th style="min-width: 160px; white-space: nowrap;">Position</th>
                            <th style="min-width: 140px; white-space: nowrap;">Removed By</th>
                            <th style="min-width: 160px; white-space: nowrap;">Removed At</th>
                            @if(!$hasEntries)
                                <th class="text-center pe-3" style="width: 100px; min-width: 100px; white-space: nowrap;">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="excluded-employees-tbody">
                        @if(isset($excludedEmployees))
                            @foreach($excludedEmployees as $index => $exclusion)
                                @include('payroll.display.partials.exclusion-row', ['exclusion' => $exclusion, 'index' => $index, 'hasEntries' => $hasEntries, 'record' => $record])
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
