@php
    $basic = (float) ($emp->activeCompensation?->basic ?? 0);
    $allowance = (float) ($emp->activeCompensation?->allowance ?? 0);
    $calcType = $record->calculation_type ?: \App\Models\PayrollRecord::CALC_PRO_RATA;
    $isBimonthly = $isMonthly && ($calcType === \App\Models\PayrollRecord::CALC_BIMONTHLY);
    $halfBasic = round($basic / 2, 2);
    $halfAllowance = round($allowance / 2, 2);

    if ($isMonthly) {
        $dailyBasic = $workingDaysPerYear > 0 ? (($basic * 12) / $workingDaysPerYear) : $basic;
        $dailyAllowance = $workingDaysPerYear > 0 ? (($allowance * 12) / $workingDaysPerYear) : $allowance;
        if ($calcType === \App\Models\PayrollRecord::CALC_BIMONTHLY) {
            $netBasic = $halfBasic;
            $netAllowance = $halfAllowance;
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

    $hourlyBasic = $dailyBasic / 8;
    $hourlyAllowance = $dailyAllowance / 8;
    $grossPay = round($netBasic + $netAllowance, 2);
    $totalEmployeeDeductions = 0.0;
    $empConflicts = ($conflictingEmployees ?? [])[$emp->id] ?? [];
@endphp
<tr id="employee-row-{{ $emp->id }}" class="employee-row" data-employee-id="{{ $emp->id }}">
    <td class="ps-3 text-center sticky-col-action">
        <button type="button" 
                class="btn btn-outline-danger btn-sm py-0 px-2" 
                title="Remove employee from this payroll filter" 
                onclick="excludeEmployee({{ $record->id }}, {{ $emp->id }}, '{{ addslashes($emp->full_name) }}')">
            <i class="bi bi-trash"></i>
        </button>
    </td>
    <td class="text-center text-muted sticky-col-num">{{ $index + 1 }}</td>
    <td class="text-nowrap sticky-col-name">
        <span class="fw-semibold">{{ $emp->full_name }}</span>
        @if(!empty($empConflicts))
            @foreach($empConflicts as $conflict)
                <div class="mt-1">
                    <span class="badge bg-warning text-dark border border-warning-subtle text-wrap" style="font-size: 0.72rem;">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>Overlap: Payroll #{{ $conflict['payroll_record_id'] }} ({{ $conflict['date_from'] }} - {{ $conflict['date_to'] }})
                    </span>
                </div>
            @endforeach
        @endif
    </td>
    <td class="text-nowrap">{{ $emp->position?->name ?? '-' }}</td>
    <td class="text-center text-nowrap">
        <span class="badge bg-secondary">{{ $emp->employment_status }}</span>
    </td>
    <td class="text-end font-mono">
        {{ number_format($basic, 2) }}
        @if($isMonthly)
            <div class="text-muted" style="font-size: 0.72rem;">(Daily: {{ number_format($dailyBasic, 2) }})</div>
        @endif
        <div class="text-muted" style="font-size: 0.72rem;">(Hourly: {{ number_format($hourlyBasic, 2) }})</div>
    </td>
    <td class="text-end font-mono">
        {{ number_format($allowance, 2) }}
        @if($isMonthly)
            <div class="text-muted" style="font-size: 0.72rem;">(Daily: {{ number_format($dailyAllowance, 2) }})</div>
        @endif
        <div class="text-muted" style="font-size: 0.72rem;">(Hourly: {{ number_format($hourlyAllowance, 2) }})</div>
    </td>
    @if($isBimonthly)
        <td class="text-end font-mono">
            {{ number_format($halfBasic, 2) }}
        </td>
        <td class="text-end font-mono">
            {{ number_format($halfAllowance, 2) }}
        </td>
    @endif
    @if(!$isMonthly || $calcType === \App\Models\PayrollRecord::CALC_PRO_RATA)
        <td class="text-center" style="width: 120px;">
            <input type="number" 
                   step="0.01" 
                   min="0" 
                   class="form-control form-control-sm text-center font-mono regular-days-input mx-auto" 
                   name="regular_days[{{ $emp->id }}]" 
                   value="{{ $calculatedRegularDays }}" 
                   data-employee-id="{{ $emp->id }}" 
                   autocomplete="off"
                   style="max-width: 90px;"
                   oninput="calculateRowPayroll(this)"
                   onchange="calculateRowPayroll(this)">
        </td>
    @endif
    <td class="text-center" style="width: 120px;">
        <input type="number" 
               step="0.01" 
               min="0" 
               class="form-control form-control-sm text-center font-mono overtime-days-input mx-auto" 
               name="overtime_days[{{ $emp->id }}]" 
               value="0" 
               placeholder="0" 
               data-employee-id="{{ $emp->id }}" 
               autocomplete="off"
               style="max-width: 90px;"
               oninput="calculateRowPayroll(this)"
               onchange="calculateRowPayroll(this)">
    </td>
    <td class="text-center" style="width: 120px;">
        <input type="number" 
               step="0.01" 
               min="0" 
               class="form-control form-control-sm text-center font-mono days-input mx-auto" 
               name="days[{{ $emp->id }}]" 
               data-employee-id="{{ $emp->id }}" 
               data-is-monthly="{{ $isMonthly ? 'true' : 'false' }}"
               data-calc-type="{{ $calcType }}"
               data-basic="{{ $basic }}"
               data-half-basic="{{ $halfBasic }}"
               data-allowance="{{ $allowance }}"
               data-half-allowance="{{ $halfAllowance }}"
               data-daily-basic="{{ $dailyBasic }}"
               data-daily-allowance="{{ $dailyAllowance }}"
               data-hourly-basic="{{ $hourlyBasic }}"
               data-hourly-allowance="{{ $hourlyAllowance }}"
               placeholder="0" 
               autocomplete="off"
               style="max-width: 90px;"
               oninput="calculateRowPayroll(this)"
               onchange="calculateRowPayroll(this)">
    </td>
    <td class="text-end font-mono net-basic-val" data-employee-id="{{ $emp->id }}">
        {{ number_format($netBasic, 2) }}
    </td>
    <td class="text-end font-mono net-overtime-val" data-employee-id="{{ $emp->id }}">
        {{ number_format(0, 2) }}
    </td>
    <td class="text-end font-mono net-allowance-val" data-employee-id="{{ $emp->id }}">
        {{ number_format($netAllowance, 2) }}
    </td>
    <td class="text-end font-mono fw-bold text-success gross-pay-val" data-employee-id="{{ $emp->id }}">
        {{ number_format($grossPay, 2) }}
    </td>
    @php
        $totalPreTaxDeductions = 0.00;
        $sortedActiveDeductions = $emp->activeDeductions
            ->sortByDesc('id')
            ->sortByDesc('approved_at')
            ->unique(fn($d) => $d->deduction_type_id ?: $d->type)
            ->sortBy(fn($d) => $d->deductionType?->priority ?? 999);
    @endphp
    @foreach($sortedActiveDeductions as $empDed)
        @php
            $dt = $empDed->deductionType;
            if ($dt && $dt->type === \App\Models\DeductionType::TYPE_STATUTORY && stripos($dt->name, 'Tax') === false) {
                if ($empDed->auto_calculate_employee_share) {
                    $eeAmt = clone $dt;
                    // For initial display, approximate taxable income to gross pay since pre-tax deductions evaluate sequentially
                    $currentTaxable = max(0, $grossPay - $totalPreTaxDeductions);
                    $totalPreTaxDeductions += $dt->evaluateEmployeeFormula($basic, $allowance, $emp->activeCompensation?->type ?? 'Monthly', null, $netBasic, $netAllowance, $calcType, $currentTaxable);
                } else {
                    $totalPreTaxDeductions += (float) $empDed->amount_employee;
                }
            }
        @endphp
    @endforeach
    @php
        $taxableIncome = max(0, $grossPay - $totalPreTaxDeductions);
    @endphp
    <td class="text-end font-mono text-secondary taxable-income-val" data-employee-id="{{ $emp->id }}">
        {{ number_format($taxableIncome, 2) }}
    </td>
    @foreach($activeDeductionTypes as $dt)
        @php
            $empDed = $emp->activeDeductions
                ->where('status', \App\Models\EmployeeDeduction::STATUS_ACTIVE)
                ->sortByDesc('id')
                ->sortByDesc('approved_at')
                ->first(fn($d) => $d->deduction_type_id == $dt->id || $d->type === $dt->name);
            $eeAmount = null;
            $erAmount = null;
            if ($empDed) {
                // Approximate sequential evaluation for initial preview display
                $previewTaxableIncome = $taxableIncome; 
                
                if ($empDed->auto_calculate_employee_share && $empDed->deductionType) {
                    $eeAmount = $empDed->deductionType->evaluateEmployeeFormula($basic, $allowance, $emp->activeCompensation?->type ?? 'Monthly', null, $netBasic, $netAllowance, $calcType, $previewTaxableIncome);
                } else {
                    $eeAmount = (float) $empDed->amount_employee;
                }

                if ($eeAmount !== null) {
                    $totalEmployeeDeductions += (float) $eeAmount;
                }

                if (!$dt->disable_employer_share) {
                    if ($empDed->auto_calculate_employer_share && $empDed->deductionType) {
                        $erAmount = $empDed->deductionType->evaluateEmployerFormula($basic, $allowance, $emp->activeCompensation?->type ?? 'Monthly', null, $netBasic, $netAllowance, $calcType, $previewTaxableIncome);
                    } else {
                        $erAmount = (float) $empDed->amount_employer;
                    }
                }
            }
        @endphp
        @if(!$dt->disable_employer_share)
            <td class="text-end font-mono text-deduction pe-2 employee-deduction-cell deduction-col-{{ $dt->id }}" data-employee-id="{{ $emp->id }}" data-deduction-id="{{ $dt->id }}" data-share="employee" data-amount="{{ $eeAmount ?? 0 }}">
                @if($dt->enable_exceed_employee && $empDed !== null && $eeAmount !== null)
                    <div class="d-flex align-items-center justify-content-end gap-1">
                        @if($empDed->auto_calculate_employee_share)
                            <span class="badge bg-secondary-subtle text-secondary border small" style="font-size: 0.65rem;" title="Auto calculated with ScriptLite">Auto</span>
                        @endif
                        <input type="number" 
                               step="0.01" 
                               min="{{ round($eeAmount, 2) }}" 
                               value="{{ round($eeAmount, 2) }}" 
                               class="form-control form-control-sm text-end font-mono custom-deduction-input py-0 px-1" 
                               style="max-width: 90px; height: 26px;" 
                               data-original-amount="{{ round($eeAmount, 2) }}"
                               data-employee-id="{{ $emp->id }}"
                               data-deduction-id="{{ $dt->id }}"
                               data-share="employee"
                               autocomplete="off"
                               oninput="updateCustomDeduction(this)"
                               onchange="updateCustomDeduction(this)"
                               onblur="if(parseFloat(this.value) < parseFloat(this.min) || isNaN(parseFloat(this.value))) { this.value = this.min; updateCustomDeduction(this); }">
                    </div>
                @else
                    @if($empDed !== null && $eeAmount !== null)
                        @if($empDed->auto_calculate_employee_share)
                            <span class="badge bg-secondary-subtle text-secondary border small me-1" style="font-size: 0.65rem;" title="Auto calculated with ScriptLite">Auto</span>
                        @endif
                        {{ number_format((float) $eeAmount, 2) }}
                    @endif
                @endif
            </td>
            <td class="text-end font-mono text-info pe-2 deduction-col-{{ $dt->id }}" data-employee-id="{{ $emp->id }}" data-deduction-id="{{ $dt->id }}" data-share="employer" data-amount="{{ $erAmount ?? 0 }}">
                @if($dt->enable_exceed_employer && $empDed !== null && $erAmount !== null)
                    <div class="d-flex align-items-center justify-content-end gap-1">
                        @if($empDed->auto_calculate_employer_share)
                            <span class="badge bg-secondary-subtle text-secondary border small" style="font-size: 0.65rem;" title="Auto calculated with ScriptLite">Auto</span>
                        @endif
                        <input type="number" 
                               step="0.01" 
                               min="{{ round($erAmount, 2) }}" 
                               value="{{ round($erAmount, 2) }}" 
                               class="form-control form-control-sm text-end font-mono custom-deduction-input py-0 px-1" 
                               style="max-width: 90px; height: 26px;" 
                               data-original-amount="{{ round($erAmount, 2) }}"
                               data-employee-id="{{ $emp->id }}"
                               data-deduction-id="{{ $dt->id }}"
                               data-share="employer"
                               autocomplete="off"
                               oninput="updateCustomDeduction(this)"
                               onchange="updateCustomDeduction(this)"
                               onblur="if(parseFloat(this.value) < parseFloat(this.min) || isNaN(parseFloat(this.value))) { this.value = this.min; updateCustomDeduction(this); }">
                    </div>
                @else
                    @if($empDed !== null && $erAmount !== null)
                        @if($empDed->auto_calculate_employer_share)
                            <span class="badge bg-secondary-subtle text-secondary border small me-1" style="font-size: 0.65rem;" title="Auto calculated with ScriptLite">Auto</span>
                        @endif
                        {{ number_format((float) $erAmount, 2) }}
                    @endif
                @endif
            </td>
        @else
            <td class="text-end font-mono text-deduction pe-2 employee-deduction-cell deduction-col-{{ $dt->id }}" data-employee-id="{{ $emp->id }}" data-deduction-id="{{ $dt->id }}" data-amount="{{ $eeAmount ?? 0 }}">
                @if($dt->enable_exceed_employee && $empDed !== null && $eeAmount !== null)
                    <div class="d-flex align-items-center justify-content-end gap-1">
                        @if($empDed->auto_calculate_employee_share)
                            <span class="badge bg-secondary-subtle text-secondary border small" style="font-size: 0.65rem;" title="Auto calculated with ScriptLite">Auto</span>
                        @endif
                        <input type="number" 
                               step="0.01" 
                               min="{{ round($eeAmount, 2) }}" 
                               value="{{ round($eeAmount, 2) }}" 
                               class="form-control form-control-sm text-end font-mono custom-deduction-input py-0 px-1" 
                               style="max-width: 90px; height: 26px;" 
                               data-original-amount="{{ round($eeAmount, 2) }}"
                               data-employee-id="{{ $emp->id }}"
                               data-deduction-id="{{ $dt->id }}"
                               data-share="employee"
                               autocomplete="off"
                               oninput="updateCustomDeduction(this)"
                               onchange="updateCustomDeduction(this)"
                               onblur="if(parseFloat(this.value) < parseFloat(this.min) || isNaN(parseFloat(this.value))) { this.value = this.min; updateCustomDeduction(this); }">
                    </div>
                @else
                    @if($empDed !== null && $eeAmount !== null)
                        @if($empDed->auto_calculate_employee_share)
                            <span class="badge bg-secondary-subtle text-secondary border small me-1" style="font-size: 0.65rem;" title="Auto calculated with ScriptLite">Auto</span>
                        @endif
                        {{ number_format((float) $eeAmount, 2) }}
                    @endif
                @endif
            </td>
        @endif
    @endforeach
    @php
        $netPay = max(0.0, $grossPay - $totalEmployeeDeductions);
    @endphp
    <td class="text-end font-mono fw-bold text-primary pe-3 net-pay-val" data-employee-id="{{ $emp->id }}">
        {{ number_format($netPay, 2) }}
    </td>
</tr>
