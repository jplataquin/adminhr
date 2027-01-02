<?php

namespace App\Http\Controllers;

use App\Models\DeductionType;
use App\Models\Employee;
use App\Models\EmployeeCompensation;
use App\Models\PayrollDeduction;
use App\Models\PayrollEntry;
use App\Models\PayrollRecord;
use App\Models\PayrollRecordExclusion;
use App\Models\SystemRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PayrollController extends Controller
{
    public function list()
    {
        $records = PayrollRecord::with(['createdBy'])->orderBy('id', 'desc')->get();
        $pay_type_options = PayrollRecord::pay_type_options();
        $employment_status_options = PayrollRecord::allowed_employment_statuses();
        $calculation_type_options = PayrollRecord::calculation_types();

        return view('payroll.list', compact('records', 'pay_type_options', 'employment_status_options', 'calculation_type_options'));
    }

    public function _create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date_from'          => ['required', 'date'],
            'date_to'            => ['required', 'date', 'after_or_equal:date_from'],
            'employee_rate_type' => ['nullable', 'string'],
            'rate_type'          => ['nullable', 'string'],
            'calculation_type'   => ['nullable', 'string', 'in:' . implode(',', array_keys(PayrollRecord::calculation_types()))],
            'pay_type'           => ['required', 'in:' . implode(',', PayrollRecord::pay_types())],
            'employment_status'  => ['nullable', 'string', 'in:' . implode(',', array_keys(PayrollRecord::allowed_employment_statuses()))],
        ]);

        $employeeRateType = $request->input('employee_rate_type') ?? $request->input('rate_type');
        if (empty($employeeRateType)) {
            $validator->after(function ($v) {
                $v->errors()->add('employee_rate_type', 'The employee rate type field is required.');
                $v->errors()->add('rate_type', 'The employee rate type field is required.');
            });
        }

        if ($validator->fails()) {
            return response()->json([
                'status'  => -2,
                'message' => 'Failed Validation',
                'data'    => $validator->messages(),
            ]);
        }

        $record = PayrollRecord::create([
            'date_from'          => $request->input('date_from'),
            'date_to'            => $request->input('date_to'),
            'employee_rate_type' => $employeeRateType,
            'calculation_type'   => strtolower($employeeRateType) === 'monthly' ? ($request->input('calculation_type') ?: PayrollRecord::CALC_PRO_RATA) : null,
            'pay_type'           => $request->input('pay_type'),
            'employment_status'  => $request->input('employment_status') ?: null,
            'status'             => PayrollRecord::STATUS_DRAFT,
            'created_by'         => Auth::id() ?? 1,
        ]);

        return response()->json([
            'status'  => 1,
            'message' => 'Payroll record created successfully.',
            'data'    => $record,
        ]);
    }

    public function updateFilters(Request $request, $id)
    {
        $record = PayrollRecord::findOrFail($id);

        if ($record->entries()->exists() || strtoupper($record->status) !== PayrollRecord::STATUS_DRAFT) {
            return response()->json([
                'status'  => -1,
                'message' => 'Cannot update payroll record filters: payroll entries have already been generated or record is not in draft.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'date_from'          => ['required', 'date'],
            'date_to'            => ['required', 'date', 'after_or_equal:date_from'],
            'employee_rate_type' => ['nullable', 'string'],
            'rate_type'          => ['nullable', 'string'],
            'calculation_type'   => ['nullable', 'string', 'in:' . implode(',', array_keys(PayrollRecord::calculation_types()))],
            'pay_type'           => ['required', 'in:' . implode(',', PayrollRecord::pay_types())],
            'employment_status'  => ['nullable', 'string', 'in:' . implode(',', array_keys(PayrollRecord::allowed_employment_statuses()))],
        ]);

        $employeeRateType = $request->input('employee_rate_type') ?? $request->input('rate_type');
        if (empty($employeeRateType)) {
            $validator->after(function ($v) {
                $v->errors()->add('employee_rate_type', 'The employee rate type field is required.');
                $v->errors()->add('rate_type', 'The employee rate type field is required.');
            });
        }

        if ($validator->fails()) {
            return response()->json([
                'status'  => -2,
                'message' => 'Failed Validation',
                'data'    => $validator->messages(),
            ], 422);
        }

        $record->update([
            'date_from'          => $request->input('date_from'),
            'date_to'            => $request->input('date_to'),
            'employee_rate_type' => $employeeRateType,
            'calculation_type'   => strtolower($employeeRateType) === 'monthly' ? ($request->input('calculation_type') ?: PayrollRecord::CALC_PRO_RATA) : null,
            'pay_type'           => $request->input('pay_type'),
            'employment_status'  => $request->input('employment_status') ?: null,
        ]);

        return response()->json([
            'status'  => 1,
            'message' => 'Payroll record filters updated successfully.',
            'data'    => $record,
        ]);
    }

    /**
     * Delete a payroll record in DRAFT status via API.
     */
    public function _delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:payroll_records,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => -2,
                'message' => 'Failed Validation',
                'data'    => $validator->messages(),
            ], 422);
        }

        $record = PayrollRecord::find($request->input('id'));
        if (!$record) {
            return response()->json([
                'status'  => 0,
                'message' => 'Record not found',
            ], 404);
        }

        if (strtoupper($record->status) !== PayrollRecord::STATUS_DRAFT) {
            return response()->json([
                'status'  => 0,
                'message' => 'Only payroll records with status DRAFT can be deleted.',
            ], 422);
        }

        if (!$record->delete()) {
            return response()->json([
                'status'  => 0,
                'message' => 'Failed to delete payroll record.',
            ], 500);
        }

        return response()->json([
            'status'  => 1,
            'message' => 'Payroll record deleted successfully.',
            'data'    => ['id' => (int) $request->input('id')],
        ]);
    }

    /**
     * Delete a payroll record in DRAFT status via route parameter.
     */
    public function destroy(Request $request, $id)
    {
        $record = PayrollRecord::findOrFail((int) $id);

        if (strtoupper($record->status) !== PayrollRecord::STATUS_DRAFT) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'Only payroll records with status DRAFT can be deleted.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Only payroll records with status DRAFT can be deleted.');
        }

        $record->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 1,
                'message' => 'Payroll record deleted successfully.',
                'data'    => ['id' => (int) $id],
            ]);
        }

        return redirect()->route('payroll')->with('success', 'Payroll record deleted successfully.');
    }

    public function generateEntries(Request $request, $id)
    {
        $record = PayrollRecord::findOrFail($id);

        if ($record->entries()->exists()) {
            return response()->json([
                'status'  => -1,
                'message' => 'Payroll entries have already been generated for this record.',
            ], 422);
        }

        // Fetch eligible employees
        $employees = $this->getEligibleEmployeesQuery($record)->get();

        if ($employees->isEmpty()) {
            return response()->json([
                'status'  => -1,
                'message' => 'No eligible employees found to generate entries for.',
            ], 422);
        }

        $employeeIds = $employees->pluck('id')->all();

        // Single optimized query to check for overlapping date ranges
        $overlappingEntries = PayrollEntry::with(['payrollRecord', 'employee'])
            ->whereIn('employee_id', $employeeIds)
            ->whereHas('payrollRecord', function ($query) use ($record) {
                $query->where('id', '!=', $record->id)
                      ->where('date_from', '<=', $record->date_to)
                      ->where('date_to', '>=', $record->date_from);
            })
            ->get();

        if ($overlappingEntries->isNotEmpty()) {
            $conflicts = [];
            foreach ($overlappingEntries as $entry) {
                $empName = $entry->employee?->full_name ?? "Employee #{$entry->employee_id}";
                $recId = $entry->payroll_record_id;
                $range = $entry->payrollRecord ? "{$entry->payrollRecord->date_from->format('Y-m-d')} to {$entry->payrollRecord->date_to->format('Y-m-d')}" : 'Unknown Range';
                $conflicts[] = "{$empName} is already in Payroll #{$recId} ({$range})";
            }

            return response()->json([
                'status'    => -2,
                'message'   => 'Cannot generate payroll: overlapping payroll entries detected for one or more employees.',
                'conflicts' => array_unique($conflicts),
            ], 422);
        }

        $daysInput = $request->input('days', []);
        $regularDaysInput = $request->input('regular_days', []);
        $overtimeDaysInput = $request->input('overtime_days', []);
        $customDeductions = $request->input('custom_deductions', []);
        $excludedDeductionTypeIds = $request->input('excluded_deduction_type_ids', []);
        if (!is_array($excludedDeductionTypeIds)) {
            $excludedDeductionTypeIds = [];
        }
        $excludedDeductionTypeIds = array_map('intval', $excludedDeductionTypeIds);

        $requestToggles = $request->input('deduction_toggles', $request->input('toggles', []));
        $requestColumnFlags = $request->input('column_flags', []);

        $workingDaysPerYear = (float) SystemRegistry::get('WORKING_DAYS_PER_YEAR', 313);
        if ($workingDaysPerYear <= 0) {
            $workingDaysPerYear = 313;
        }

        $nonWorkingDays = SystemRegistry::get('NON_WORKING_DAYS', ['Sunday']);
        if (is_string($nonWorkingDays)) {
            $nonWorkingDays = json_decode($nonWorkingDays, true) ?: ['Sunday'];
        }

        $isMonthly = strtolower($record->rate_type) === 'monthly';

        $allDeductionTypes = DeductionType::active()->ordered()->get();

        $deductionToggles = [];
        $columnFlags = [];
        $snapshottedDeductionTypes = [];
        $includedDeductionTypeIds = [];

        foreach ($allDeductionTypes as $dt) {
            $dtId = (int) $dt->id;
            $isToggled = isset($requestToggles[$dtId])
                ? (bool) $requestToggles[$dtId]
                : !in_array($dtId, $excludedDeductionTypeIds, true);

            $deductionToggles[$dtId] = $isToggled;
            if (!$isToggled && !in_array($dtId, $excludedDeductionTypeIds, true)) {
                $excludedDeductionTypeIds[] = $dtId;
            }
            if ($isToggled) {
                $includedDeductionTypeIds[] = $dtId;
            }

            $flags = [
                'id'                     => $dtId,
                'name'                   => $dt->name,
                'type'                   => $dt->type,
                'priority'               => (int) $dt->priority,
                'disable_employer_share' => (bool) $dt->disable_employer_share,
                'enable_exceed_employee' => (bool) $dt->enable_exceed_employee,
                'enable_exceed_employer' => (bool) $dt->enable_exceed_employer,
                'is_active'              => (bool) $dt->is_active,
                'is_toggled'             => $isToggled,
                'employee_formula'       => $dt->employee_formula,
                'employer_formula'       => $dt->employer_formula,
            ];

            if (isset($requestColumnFlags[$dtId]) && is_array($requestColumnFlags[$dtId])) {
                $flags = array_merge($flags, $requestColumnFlags[$dtId]);
            }

            $columnFlags[$dtId] = $flags;
            $snapshottedDeductionTypes[] = $flags;
        }

        $standardColumnFlags = [
            'days' => [
                'label'   => 'Days Absent',
                'visible' => true,
            ],
            'regular_days' => [
                'label'           => 'Regular Days',
                'visible'         => true,
                'calculated_days' => $record->calculateRegularDays(),
            ],
            'overtime_days' => [
                'label'   => 'Overtime Days',
                'visible' => true,
            ],
            'net_basic' => [
                'label'   => 'Net Basic',
                'visible' => true,
            ],
            'net_overtime' => [
                'label'   => 'Net Overtime',
                'visible' => true,
            ],
            'net_allowance' => [
                'label'   => 'Net Allowance',
                'visible' => true,
            ],
            'gross_pay' => [
                'label'   => 'Gross Pay',
                'visible' => true,
            ],
            'net_pay' => [
                'label'   => 'Net Pay',
                'visible' => true,
            ],
        ];

        if (isset($requestColumnFlags['standard']) && is_array($requestColumnFlags['standard'])) {
            $standardColumnFlags = array_merge($standardColumnFlags, $requestColumnFlags['standard']);
        }

        foreach ($standardColumnFlags as $colKey => $colVal) {
            $columnFlags[$colKey] = $colVal;
        }
        $columnFlags['standard'] = $standardColumnFlags;

        $record->update([
            'registry_snapshot' => [
                'WORKING_DAYS_PER_YEAR'       => $workingDaysPerYear,
                'NON_WORKING_DAYS'            => $nonWorkingDays,
                'deduction_types'             => $snapshottedDeductionTypes,
                'deduction_toggles'           => $deductionToggles,
                'toggles'                     => $deductionToggles,
                'column_flags'                => $columnFlags,
                'excluded_deduction_type_ids' => $excludedDeductionTypeIds,
                'included_deduction_type_ids' => $includedDeductionTypeIds,
            ],
            'status' => PayrollRecord::STATUS_PENDING,
        ]);

        // Generate the entries
        foreach ($employees as $employee) {
            $comp = $employee->activeCompensation;
            $basic = (float) ($comp?->basic ?? 0);
            $allowance = (float) ($comp?->allowance ?? 0);
            $days = isset($daysInput[$employee->id]) && is_numeric($daysInput[$employee->id])
                ? (float) $daysInput[$employee->id]
                : 0;

            $halfBasic = null;
            $halfAllowance = null;

            if ($isMonthly) {
                $dailyBasic = $workingDaysPerYear > 0 ? (($basic * 12) / $workingDaysPerYear) : $basic;
                $dailyAllowance = $workingDaysPerYear > 0 ? (($allowance * 12) / $workingDaysPerYear) : $allowance;

                $overtimeDays = isset($overtimeDaysInput[$employee->id]) && is_numeric($overtimeDaysInput[$employee->id])
                    ? (float) $overtimeDaysInput[$employee->id]
                    : 0;

                $absentDays = $days;
                $calcType = $record->calculation_type ?: PayrollRecord::CALC_PRO_RATA;

                if ($calcType === PayrollRecord::CALC_BIMONTHLY) {
                    $halfBasic = round($basic / 2, 2);
                    $halfAllowance = round($allowance / 2, 2);
                    $netBasic = max(0, round($halfBasic - ($dailyBasic * $absentDays), 2));
                    $netOvertime = round($dailyBasic * $overtimeDays, 2);
                    $netAllowance = max(0, round($halfAllowance - ($dailyAllowance * $absentDays), 2));
                } elseif ($calcType === PayrollRecord::CALC_MONTHLY) {
                    $netBasic = max(0, round($basic - ($dailyBasic * $absentDays), 2));
                    $netOvertime = round($dailyBasic * $overtimeDays, 2);
                    $netAllowance = max(0, round($allowance - ($dailyAllowance * $absentDays), 2));
                } else {
                    $defaultRegularDays = $record->calculateRegularDays();
                    $regularDays = isset($regularDaysInput[$employee->id]) && is_numeric($regularDaysInput[$employee->id])
                        ? (float) $regularDaysInput[$employee->id]
                        : (float) $defaultRegularDays;

                    $effectiveDays = max(0, $regularDays - $absentDays);

                    $netBasic = round($dailyBasic * $effectiveDays, 2);
                    $netOvertime = round($dailyBasic * $overtimeDays, 2);
                    $netAllowance = round($dailyAllowance * $effectiveDays, 2);
                }
            } else {
                $dailyBasic = $basic;
                $dailyAllowance = $allowance;

                $overtimeDays = isset($overtimeDaysInput[$employee->id]) && is_numeric($overtimeDaysInput[$employee->id])
                    ? (float) $overtimeDaysInput[$employee->id]
                    : 0;

                $defaultRegularDays = $record->calculateRegularDays();
                $regularDays = isset($regularDaysInput[$employee->id]) && is_numeric($regularDaysInput[$employee->id])
                    ? (float) $regularDaysInput[$employee->id]
                    : (float) $defaultRegularDays;

                $absentDays = $days;
                $effectiveDays = max(0, $regularDays - $absentDays);

                // Pro-rata daily calculation: Daily Rate * (Regular Days - Days Absent)
                $netBasic = round($dailyBasic * $effectiveDays, 2);
                $netOvertime = round($dailyBasic * $overtimeDays, 2);
                $netAllowance = round($dailyAllowance * $effectiveDays, 2);
            }

            // Calculate gross pay
            $grossPay = round($netBasic + $netOvertime + $netAllowance, 2);

            // Only consider the latest approved record per deduction type, ordered by deduction type priority
            $sortedActiveDeductions = $employee->activeDeductions
                ->sortByDesc('id')
                ->sortByDesc('approved_at')
                ->unique(fn($d) => $d->deduction_type_id ?: $d->type)
                ->sortBy(function ($empDed) {
                    return $empDed->deductionType?->priority ?? 999;
                });

            // We track pre-tax employee deductions (statutory contributions)
            $totalPreTaxDeductions = 0.00;
            $entryDeductionPayloads = [];

            foreach ($sortedActiveDeductions as $empDed) {
                if (!empty($excludedDeductionTypeIds) && (
                    in_array((int) $empDed->deduction_type_id, $excludedDeductionTypeIds, true) ||
                    ($empDed->deductionType && in_array((int) $empDed->deductionType->id, $excludedDeductionTypeIds, true))
                )) {
                    continue;
                }

                $currentTaxableIncome = max(0.00, round($grossPay - $totalPreTaxDeductions, 2));

                if ($empDed->auto_calculate_employee_share && $empDed->deductionType) {
                    $dedAmount = $empDed->deductionType->evaluateEmployeeFormula($basic, $allowance, $comp?->type ?? 'Monthly', null, $netBasic, $netAllowance, $record->calculation_type, $currentTaxableIncome);
                } else {
                    $dedAmount = (float) $empDed->amount_employee;
                }

                $erAmount = 0.00;
                if (!$empDed->deductionType?->disable_employer_share) {
                    if ($empDed->auto_calculate_employer_share && $empDed->deductionType) {
                        $erAmount = $empDed->deductionType->evaluateEmployerFormula($basic, $allowance, $comp?->type ?? 'Monthly', null, $netBasic, $netAllowance, $record->calculation_type, $currentTaxableIncome);
                    } else {
                        $erAmount = (float) $empDed->amount_employer;
                    }
                }

                $dt = $empDed->deductionType;
                if ($dt && $dt->enable_exceed_employee) {
                    $customEe = $customDeductions[$employee->id][$dt->id]['employee'] ?? null;
                    if ($customEe !== null && is_numeric($customEe)) {
                        $customEe = (float) $customEe;
                        if ($customEe >= $dedAmount) {
                            $dedAmount = $customEe;
                        }
                    }
                }

                if ($dt && $dt->enable_exceed_employer) {
                    $customEr = $customDeductions[$employee->id][$dt->id]['employer'] ?? null;
                    if ($customEr !== null && is_numeric($customEr)) {
                        $customEr = (float) $customEr;
                        if ($customEr >= $erAmount) {
                            $erAmount = $customEr;
                        }
                    }
                }

                // If statutory deduction and not tax, add to pre-tax deductions
                if ($dt && $dt->type === \App\Models\DeductionType::TYPE_STATUTORY && stripos($dt->name, 'Tax') === false) {
                    $totalPreTaxDeductions += $dedAmount;
                }

                if ($dedAmount > 0 || $erAmount > 0) {
                    $entryDeductionPayloads[] = [
                        'employee_deduction_id' => $empDed->id,
                        'amount'                => round($dedAmount, 2),
                        'amount_employer'       => round($erAmount, 2),
                    ];
                }
            }

            $finalTaxableIncome = max(0.00, round($grossPay - $totalPreTaxDeductions, 2));

            $entry = PayrollEntry::create([
                'payroll_record_id'        => $record->id,
                'employee_id'              => $employee->id,
                'employee_compensation_id' => $comp?->id,
                'gross_basic'              => $basic,
                'half_basic'               => $halfBasic,
                'gross_allowance'          => $allowance,
                'half_allowance'           => $halfAllowance,
                'days'                     => $days,
                'net_basic'                => $netBasic,
                'net_overtime'             => $netOvertime,
                'net_allowance'            => $netAllowance,
                'taxable_income'           => $finalTaxableIncome,
            ]);

            foreach ($entryDeductionPayloads as $dedPayload) {
                PayrollDeduction::create([
                    'payroll_entry_id'      => $entry->id,
                    'employee_deduction_id' => $dedPayload['employee_deduction_id'],
                    'amount'                => $dedPayload['amount'],
                    'amount_employer'       => $dedPayload['amount_employer'],
                ]);
            }
        }

        return response()->json([
            'status'  => 1,
            'message' => 'Payroll entries generated successfully.',
        ]);
    }

    public function excludeEmployee(Request $request, $id, $employeeId)
    {
        $record = PayrollRecord::findOrFail($id);

        if ($record->entries()->exists()) {
            return response()->json([
                'status'  => -1,
                'message' => 'Cannot remove employees: payroll entries have already been generated.',
            ], 422);
        }

        $employee = Employee::findOrFail($employeeId);

        $exclusion = PayrollRecordExclusion::firstOrCreate(
            [
                'payroll_record_id' => $record->id,
                'employee_id'       => $employee->id,
            ],
            [
                'excluded_by'       => Auth::id() ?? 1,
            ]
        );

        $exclusionRowHtml = view('payroll.display.partials.exclusion-row', [
            'exclusion' => $exclusion->load(['employee.position', 'excludedBy']),
            'index' => 0,
            'record' => $record,
            'hasEntries' => false,
        ])->render();

        return response()->json([
            'status'      => 1,
            'message'     => "Employee {$employee->full_name} has been removed from this payroll record.",
            'data'        => $exclusion,
            'employee_id' => $employee->id,
            'row_html'    => $exclusionRowHtml,
        ]);
    }

    public function includeEmployee(Request $request, $id, $employeeId)
    {
        $record = PayrollRecord::findOrFail($id);

        if ($record->entries()->exists()) {
            return response()->json([
                'status'  => -1,
                'message' => 'Cannot restore employees: payroll entries have already been generated.',
            ], 422);
        }

        $employee = Employee::with(['department.division', 'division', 'position', 'activeCompensation', 'activeDeductions.deductionType'])->findOrFail($employeeId);

        PayrollRecordExclusion::where('payroll_record_id', $record->id)
            ->where('employee_id', $employee->id)
            ->delete();

        $workingDaysPerYear = (float) SystemRegistry::get('WORKING_DAYS_PER_YEAR', 313);
        if ($workingDaysPerYear <= 0) {
            $workingDaysPerYear = 313;
        }
        $isMonthly = strtolower($record->rate_type) === 'monthly';
        $calculatedRegularDays = $record->calculateRegularDays();
        $activeDeductionTypes = DeductionType::active()->ordered()->get();

        $rowHtml = view('payroll.display.partials.employee-row', [
            'emp' => $employee,
            'index' => 0,
            'record' => $record,
            'isMonthly' => $isMonthly,
            'workingDaysPerYear' => $workingDaysPerYear,
            'calculatedRegularDays' => $calculatedRegularDays,
            'activeDeductionTypes' => $activeDeductionTypes,
        ])->render();

        $deptName = $employee->department?->name ?? 'No Department';
        $divName = $employee->division?->name ?? $employee->department?->division?->name ?? 'No Division';

        return response()->json([
            'status'          => 1,
            'message'         => "Employee {$employee->full_name} has been restored to this payroll record.",
            'employee_id'     => $employee->id,
            'employee_name'   => $employee->full_name,
            'department_name' => $deptName,
            'division_name'   => $divName,
            'row_html'        => $rowHtml,
        ]);
    }

    public function display($id)
    {
        $record = PayrollRecord::findOrFail($id);
        $hasEntries = $record->entries()->exists();
        $employeesByDivision = $this->getEligibleEmployeesByDivision($record);
        $employeesByDepartment = $this->getEligibleEmployeesByDepartment($record);
        $entries = $hasEntries ? $record->entries()->with(['employee.department.division', 'employee.division', 'employee.position', 'deductions.employeeDeduction.deductionType'])->get() : collect();
        $entriesByDivision = $hasEntries ? $this->getEntriesByDivision($record, $entries) : [];
        $entriesByDepartment = $hasEntries ? $this->getEntriesByDepartment($record, $entries) : [];
        $conflictingEmployees = !$hasEntries ? $this->getConflictingEmployees($record) : [];

        if ($hasEntries && ($snapshotted = $record->getSnapshotDeductionTypes(onlyToggled: true)) !== null) {
            $activeDeductionTypes = $snapshotted;
        } else {
            $activeDeductionTypes = DeductionType::active()->ordered()->get();
        }

        $excludedEmployees = $record->exclusions()->with(['employee.position', 'excludedBy'])->get();

        return match ($record->pay_type) {
            PayrollRecord::PAY_TYPE_13TH_MONTH => $this->display13thMonth($record, $hasEntries, $employeesByDivision, $entries, $employeesByDepartment, $activeDeductionTypes, $excludedEmployees, $entriesByDivision, $entriesByDepartment, $conflictingEmployees),
            PayrollRecord::PAY_TYPE_SEPARATION => $this->displaySeparation($record, $hasEntries, $employeesByDivision, $entries, $employeesByDepartment, $activeDeductionTypes, $excludedEmployees, $entriesByDivision, $entriesByDepartment, $conflictingEmployees),
            PayrollRecord::PAY_TYPE_RETIREMENT => $this->displayRetirement($record, $hasEntries, $employeesByDivision, $entries, $employeesByDepartment, $activeDeductionTypes, $excludedEmployees, $entriesByDivision, $entriesByDepartment, $conflictingEmployees),
            default                            => $this->displayRegular($record, $hasEntries, $employeesByDivision, $entries, $employeesByDepartment, $activeDeductionTypes, $excludedEmployees, $entriesByDivision, $entriesByDepartment, $conflictingEmployees),
        };
    }

    public function print($id)
    {
        $record = PayrollRecord::findOrFail($id);
        $hasEntries = $record->entries()->exists();

        $entries = $hasEntries ? $record->entries()->with([
            'employee.department.division',
            'employee.division',
            'employee.position',
            'deductions.employeeDeduction.deductionType',
        ])->get() : collect();

        $entriesByDivision = $hasEntries ? $this->getEntriesByDivision($record, $entries) : [];
        $entriesByDepartment = $hasEntries ? $this->getEntriesByDepartment($record, $entries) : [];

        $employeesByDivision = !$hasEntries ? $this->getEligibleEmployeesByDivision($record) : [];
        $employeesByDepartment = !$hasEntries ? $this->getEligibleEmployeesByDepartment($record) : [];

        if ($hasEntries && ($snapshotted = $record->getSnapshotDeductionTypes(onlyToggled: true)) !== null) {
            $activeDeductionTypes = $snapshotted;
        } else {
            $activeDeductionTypes = DeductionType::active()->ordered()->get();
        }

        $snapshot = $record->registry_snapshot;
        if (is_array($snapshot) && isset($snapshot['WORKING_DAYS_PER_YEAR'])) {
            $workingDaysPerYear = (float) $snapshot['WORKING_DAYS_PER_YEAR'];
            $nonWorkingDays = $snapshot['NON_WORKING_DAYS'] ?? ['Sunday'];
        } else {
            $workingDaysPerYear = (float) SystemRegistry::get('WORKING_DAYS_PER_YEAR', 313);
            $nonWorkingDays = SystemRegistry::get('NON_WORKING_DAYS', ['Sunday']);
        }
        if ($workingDaysPerYear <= 0) {
            $workingDaysPerYear = 313;
        }

        $leavesPerYear = (float) SystemRegistry::get('LEAVES_PER_YEAR', 5);
        $calculatedRegularDays = $record->calculateRegularDays();

        $isMonthly = strtolower($record->rate_type) === 'monthly';
        $daysColumnLabel = 'Days Absent';

        return view('payroll.print', compact(
            'record',
            'hasEntries',
            'entries',
            'entriesByDivision',
            'entriesByDepartment',
            'employeesByDivision',
            'employeesByDepartment',
            'activeDeductionTypes',
            'workingDaysPerYear',
            'nonWorkingDays',
            'leavesPerYear',
            'calculatedRegularDays',
            'isMonthly',
            'daysColumnLabel'
        ));
    }

    public function printAllPayslips($id)
    {
        $record = PayrollRecord::with(['createdBy', 'approvedBy'])->findOrFail((int) $id);

        $entries = $record->entries()->with([
            'employee.department.division',
            'employee.position',
            'deductions.employeeDeduction.deductionType',
        ])->get();

        $pages = $entries->chunk(4);

        return view('payroll.payslips_print', [
            'record'  => $record,
            'entries' => $entries,
            'pages'   => $pages,
        ]);
    }

    public function displayRegular(
        PayrollRecord $record,
        ?bool $hasEntries = null,
        ?array $employeesByDivision = null,
        $entries = null,
        ?array $employeesByDepartment = null,
        $activeDeductionTypes = null,
        $excludedEmployees = null,
        ?array $entriesByDivision = null,
        ?array $entriesByDepartment = null,
        ?array $conflictingEmployees = null
    ) {
        $hasEntries ??= $record->entries()->exists();
        $employeesByDivision ??= $this->getEligibleEmployeesByDivision($record);
        $employeesByDepartment ??= $this->getEligibleEmployeesByDepartment($record);
        $entries ??= ($hasEntries ? $record->entries()->with(['employee.department.division', 'employee.division', 'employee.position', 'deductions.employeeDeduction.deductionType'])->get() : collect());
        $entriesByDivision ??= ($hasEntries ? $this->getEntriesByDivision($record, $entries) : []);
        $entriesByDepartment ??= ($hasEntries ? $this->getEntriesByDepartment($record, $entries) : []);
        $conflictingEmployees ??= (!$hasEntries ? $this->getConflictingEmployees($record) : []);
        if ($activeDeductionTypes === null) {
            if ($hasEntries && ($snapshotted = $record->getSnapshotDeductionTypes(onlyToggled: true)) !== null) {
                $activeDeductionTypes = $snapshotted;
            } else {
                $activeDeductionTypes = DeductionType::active()->ordered()->get();
            }
        }
        $excludedEmployees ??= $record->exclusions()->with(['employee.position', 'excludedBy'])->get();

        return view('payroll.display.regular', compact('record', 'hasEntries', 'employeesByDivision', 'employeesByDepartment', 'entries', 'activeDeductionTypes', 'excludedEmployees', 'entriesByDivision', 'entriesByDepartment', 'conflictingEmployees'));
    }

    public function display13thMonth(
        PayrollRecord $record,
        ?bool $hasEntries = null,
        ?array $employeesByDivision = null,
        $entries = null,
        ?array $employeesByDepartment = null,
        $activeDeductionTypes = null,
        $excludedEmployees = null,
        ?array $entriesByDivision = null,
        ?array $entriesByDepartment = null,
        ?array $conflictingEmployees = null
    ) {
        $hasEntries ??= $record->entries()->exists();
        $employeesByDivision ??= $this->getEligibleEmployeesByDivision($record);
        $employeesByDepartment ??= $this->getEligibleEmployeesByDepartment($record);
        $entries ??= ($hasEntries ? $record->entries()->with(['employee.department.division', 'employee.division', 'employee.position', 'deductions.employeeDeduction.deductionType'])->get() : collect());
        $entriesByDivision ??= ($hasEntries ? $this->getEntriesByDivision($record, $entries) : []);
        $entriesByDepartment ??= ($hasEntries ? $this->getEntriesByDepartment($record, $entries) : []);
        $conflictingEmployees ??= (!$hasEntries ? $this->getConflictingEmployees($record) : []);
        if ($activeDeductionTypes === null) {
            if ($hasEntries && ($snapshotted = $record->getSnapshotDeductionTypes(onlyToggled: true)) !== null) {
                $activeDeductionTypes = $snapshotted;
            } else {
                $activeDeductionTypes = DeductionType::active()->ordered()->get();
            }
        }
        $excludedEmployees ??= $record->exclusions()->with(['employee.position', 'excludedBy'])->get();

        return view('payroll.display.13th_month', compact('record', 'hasEntries', 'employeesByDivision', 'employeesByDepartment', 'entries', 'activeDeductionTypes', 'excludedEmployees', 'entriesByDivision', 'entriesByDepartment', 'conflictingEmployees'));
    }

    public function displaySeparation(
        PayrollRecord $record,
        ?bool $hasEntries = null,
        ?array $employeesByDivision = null,
        $entries = null,
        ?array $employeesByDepartment = null,
        $activeDeductionTypes = null,
        $excludedEmployees = null,
        ?array $entriesByDivision = null,
        ?array $entriesByDepartment = null,
        ?array $conflictingEmployees = null
    ) {
        $hasEntries ??= $record->entries()->exists();
        $employeesByDivision ??= $this->getEligibleEmployeesByDivision($record);
        $employeesByDepartment ??= $this->getEligibleEmployeesByDepartment($record);
        $entries ??= ($hasEntries ? $record->entries()->with(['employee.department.division', 'employee.division', 'employee.position', 'deductions.employeeDeduction.deductionType'])->get() : collect());
        $entriesByDivision ??= ($hasEntries ? $this->getEntriesByDivision($record, $entries) : []);
        $entriesByDepartment ??= ($hasEntries ? $this->getEntriesByDepartment($record, $entries) : []);
        $conflictingEmployees ??= (!$hasEntries ? $this->getConflictingEmployees($record) : []);
        if ($activeDeductionTypes === null) {
            if ($hasEntries && ($snapshotted = $record->getSnapshotDeductionTypes(onlyToggled: true)) !== null) {
                $activeDeductionTypes = $snapshotted;
            } else {
                $activeDeductionTypes = DeductionType::active()->ordered()->get();
            }
        }
        $excludedEmployees ??= $record->exclusions()->with(['employee.position', 'excludedBy'])->get();

        return view('payroll.display.separation', compact('record', 'hasEntries', 'employeesByDivision', 'employeesByDepartment', 'entries', 'activeDeductionTypes', 'excludedEmployees', 'entriesByDivision', 'entriesByDepartment', 'conflictingEmployees'));
    }

    public function displayRetirement(
        PayrollRecord $record,
        ?bool $hasEntries = null,
        ?array $employeesByDivision = null,
        $entries = null,
        ?array $employeesByDepartment = null,
        $activeDeductionTypes = null,
        $excludedEmployees = null,
        ?array $entriesByDivision = null,
        ?array $entriesByDepartment = null,
        ?array $conflictingEmployees = null
    ) {
        $hasEntries ??= $record->entries()->exists();
        $employeesByDivision ??= $this->getEligibleEmployeesByDivision($record);
        $employeesByDepartment ??= $this->getEligibleEmployeesByDepartment($record);
        $entries ??= ($hasEntries ? $record->entries()->with(['employee.department.division', 'employee.division', 'employee.position', 'deductions.employeeDeduction.deductionType'])->get() : collect());
        $entriesByDivision ??= ($hasEntries ? $this->getEntriesByDivision($record, $entries) : []);
        $entriesByDepartment ??= ($hasEntries ? $this->getEntriesByDepartment($record, $entries) : []);
        $conflictingEmployees ??= (!$hasEntries ? $this->getConflictingEmployees($record) : []);
        if ($activeDeductionTypes === null) {
            if ($hasEntries && ($snapshotted = $record->getSnapshotDeductionTypes(onlyToggled: true)) !== null) {
                $activeDeductionTypes = $snapshotted;
            } else {
                $activeDeductionTypes = DeductionType::active()->ordered()->get();
            }
        }
        $excludedEmployees ??= $record->exclusions()->with(['employee.position', 'excludedBy'])->get();

        return view('payroll.display.retirement', compact('record', 'hasEntries', 'employeesByDivision', 'employeesByDepartment', 'entries', 'activeDeductionTypes', 'excludedEmployees', 'entriesByDivision', 'entriesByDepartment', 'conflictingEmployees'));
    }

    /**
     * Get eligible active employees grouped by division then department and ordered alphabetically by name.
     */
    public function getEligibleEmployeesByDivision(PayrollRecord $record): array
    {
        if ($record->entries()->exists()) {
            return [];
        }

        $employees = $this->getEligibleEmployeesQuery($record)->get();

        $divisions = [];
        foreach ($employees as $employee) {
            $divisionName   = $employee->division?->name ?? $employee->department?->division?->name ?? 'No Division';
            $departmentName = $employee->department?->name ?? 'No Department';

            if (!isset($divisions[$divisionName])) {
                $divisions[$divisionName] = [];
            }

            if (!isset($divisions[$divisionName][$departmentName])) {
                $divisions[$divisionName][$departmentName] = [];
            }

            $divisions[$divisionName][$departmentName][] = $employee;
        }

        ksort($divisions);
        foreach ($divisions as $divName => &$deptGroups) {
            ksort($deptGroups);
            foreach ($deptGroups as $deptName => &$deptEmployees) {
                usort($deptEmployees, function ($a, $b) {
                    $cmp = strcasecmp($a->full_name, $b->full_name);
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                    return $a->id <=> $b->id;
                });
            }
            unset($deptEmployees);
        }
        unset($deptGroups);

        return $divisions;
    }

    /**
     * Get base query for eligible employees for a payroll record.
     */
    public function getEligibleEmployeesQuery(PayrollRecord $record)
    {
        $rateType = strtolower($record->rate_type);
        $employmentStatus = $record->employment_status;
        $statusFilterCode = PayrollRecord::mapEmploymentStatusToCode($employmentStatus);

        $employeesQuery = Employee::with(['department.division', 'division', 'position', 'activeCompensation', 'activeDeductions.deductionType'])
            ->whereHas('compensations', function ($query) use ($rateType) {
                $query->where('status', EmployeeCompensation::STATUS_ACTIVE)
                      ->where(function ($q) {
                          $q->whereNotNull('approved_at')
                            ->orWhere('status', EmployeeCompensation::STATUS_ACTIVE);
                      })
                      ->whereRaw('LOWER(type) = ?', [$rateType]);
            });

        if ($statusFilterCode) {
            $employeesQuery->where(function ($q) use ($statusFilterCode, $employmentStatus) {
                $q->where('employment_status', $statusFilterCode)
                  ->orWhere('employment_status', $employmentStatus);
            });
        }

        $excludedEmployeeIds = $record->exclusions()->pluck('employee_id');
        if ($excludedEmployeeIds->isNotEmpty()) {
            $employeesQuery->whereNotIn('id', $excludedEmployeeIds);
        }

        return $employeesQuery;
    }

    /**
     * Get eligible active employees grouped by department and ordered alphabetically by name.
     */
    public function getEligibleEmployeesByDepartment(PayrollRecord $record): array
    {
        $divisions = $this->getEligibleEmployeesByDivision($record);

        $departmentGroups = [];
        foreach ($divisions as $divName => $deptGroups) {
            foreach ($deptGroups as $deptName => $deptEmployees) {
                if (!isset($departmentGroups[$deptName])) {
                    $departmentGroups[$deptName] = [];
                }
                $departmentGroups[$deptName] = array_merge($departmentGroups[$deptName], $deptEmployees);
            }
        }

        ksort($departmentGroups);
        foreach ($departmentGroups as $deptName => &$deptEmployees) {
            usort($deptEmployees, function ($a, $b) {
                $cmp = strcasecmp($a->full_name, $b->full_name);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return $a->id <=> $b->id;
            });
        }
        unset($deptEmployees);

        return $departmentGroups;
    }

    /**
     * Get payroll entries grouped by division then department and ordered alphabetically by employee name.
     */
    public function getEntriesByDivision(PayrollRecord $record, $entries = null): array
    {
        if (!$record->entries()->exists()) {
            return [];
        }

        $entries ??= $record->entries()->with([
            'employee.department.division',
            'employee.division',
            'employee.position',
            'deductions.employeeDeduction.deductionType',
        ])->get();

        $divisions = [];
        foreach ($entries as $entry) {
            $employee = $entry->employee;
            $divisionName   = $employee?->division?->name ?? $employee?->department?->division?->name ?? 'No Division';
            $departmentName = $employee?->department?->name ?? 'No Department';

            if (!isset($divisions[$divisionName])) {
                $divisions[$divisionName] = [];
            }

            if (!isset($divisions[$divisionName][$departmentName])) {
                $divisions[$divisionName][$departmentName] = [];
            }

            $divisions[$divisionName][$departmentName][] = $entry;
        }

        ksort($divisions);
        foreach ($divisions as $divName => &$deptGroups) {
            ksort($deptGroups);
            foreach ($deptGroups as $deptName => &$deptEntries) {
                usort($deptEntries, function ($a, $b) {
                    $nameA = $a->employee?->full_name ?? "Employee #{$a->employee_id}";
                    $nameB = $b->employee?->full_name ?? "Employee #{$b->employee_id}";
                    $cmp = strcasecmp($nameA, $nameB);
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                    return $a->id <=> $b->id;
                });
            }
            unset($deptEntries);
        }
        unset($deptGroups);

        return $divisions;
    }

    /**
     * Get payroll entries grouped by department and ordered alphabetically by employee name.
     */
    public function getEntriesByDepartment(PayrollRecord $record, $entries = null): array
    {
        if (!$record->entries()->exists()) {
            return [];
        }

        $entries ??= $record->entries()->with([
            'employee.department',
            'deductions.employeeDeduction.deductionType',
        ])->get();

        $departments = [];
        foreach ($entries as $entry) {
            $departmentName = $entry->employee?->department?->name ?? 'No Department';
            if (!isset($departments[$departmentName])) {
                $departments[$departmentName] = [];
            }
            $departments[$departmentName][] = $entry;
        }

        ksort($departments);
        foreach ($departments as $deptName => &$deptEntries) {
            usort($deptEntries, function ($a, $b) {
                $nameA = $a->employee?->full_name ?? "Employee #{$a->employee_id}";
                $nameB = $b->employee?->full_name ?? "Employee #{$b->employee_id}";
                $cmp = strcasecmp($nameA, $nameB);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return $a->id <=> $b->id;
            });
        }
        unset($deptEntries);

        return $departments;
    }

    /**
     * Get conflicting overlapping payroll entries grouped by employee ID for a record's period.
     */
    public function getConflictingEmployees(PayrollRecord $record): array
    {
        if ($record->entries()->exists()) {
            return [];
        }

        $overlappingEntries = PayrollEntry::with(['payrollRecord'])
            ->whereHas('payrollRecord', function ($query) use ($record) {
                $query->where('id', '!=', $record->id)
                      ->where('date_from', '<=', $record->date_to)
                      ->where('date_to', '>=', $record->date_from);
            })
            ->get();

        $conflicts = [];
        foreach ($overlappingEntries as $entry) {
            $rec = $entry->payrollRecord;
            $conflicts[$entry->employee_id][] = [
                'payroll_record_id' => $entry->payroll_record_id,
                'date_from'         => $rec?->date_from?->format('M d, Y') ?? 'N/A',
                'date_to'           => $rec?->date_to?->format('M d, Y') ?? 'N/A',
            ];
        }

        return $conflicts;
    }
}
