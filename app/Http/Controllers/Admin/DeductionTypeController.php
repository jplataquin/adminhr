<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeductionType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeductionTypeController extends Controller
{
    public function index()
    {
        $deductionTypes = DeductionType::orderBy('priority', 'asc')->orderBy('name', 'asc')->paginate(15);
        return view('admin.deduction_types.index', compact('deductionTypes'));
    }

    public function create()
    {
        return view('admin.deduction_types.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('deduction_types')->whereNull('deleted_at'),
            ],
            'type' => ['required', 'string', 'in:Statutory,Internal'],
            'priority' => ['required', 'integer', 'min:0'],
            'employee_formula' => ['nullable', 'string', 'max:5000'],
            'employer_formula' => ['nullable', 'string', 'max:5000'],
            'formula' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'disable_employer_share' => ['nullable', 'boolean'],
            'enable_employer_share' => ['nullable', 'boolean'],
            'enable_exceed_employee' => ['nullable', 'boolean'],
            'enable_exceed_employer' => ['nullable', 'boolean'],
        ]);

        $employeeFormula = $request->filled('employee_formula') 
            ? $request->employee_formula 
            : $request->formula;
        $employerFormula = $request->employer_formula;

        $engine = new \ScriptLite\Engine();
        $formulaErrors = [];

        if (!empty($employeeFormula)) {
            try {
                $engine->eval($employeeFormula, ['Basic' => 1000, 'Allowance' => 100, 'RateType' => 'Monthly', 'NetBasic' => 1000, 'NetAllowance' => 100, 'CalculationType' => 'Bimonthly', 'TaxableIncome' => 1100, 'DailyFactor' => 26.0]);
            } catch (\Throwable $e) {
                $formulaErrors['employee_formula'] = 'Employee formula syntax error: ' . $e->getMessage();
            }
        }

        if (!empty($employerFormula)) {
            try {
                $engine->eval($employerFormula, ['Basic' => 1000, 'Allowance' => 100, 'RateType' => 'Monthly', 'NetBasic' => 1000, 'NetAllowance' => 100, 'CalculationType' => 'Bimonthly', 'TaxableIncome' => 1100, 'DailyFactor' => 26.0]);
            } catch (\Throwable $e) {
                $formulaErrors['employer_formula'] = 'Employer formula syntax error: ' . $e->getMessage();
            }
        }

        if (!empty($formulaErrors)) {
            return redirect()->back()->withInput()->withErrors($formulaErrors);
        }

        $disableEmployerShare = true;
        if ($request->has('disable_employer_share')) {
            $disableEmployerShare = $request->boolean('disable_employer_share');
        } elseif ($request->has('enable_employer_share')) {
            $disableEmployerShare = !$request->boolean('enable_employer_share');
        }

        DeductionType::create([
            'name' => trim($request->name),
            'type' => $request->input('type', DeductionType::TYPE_STATUTORY),
            'priority' => (int) $request->input('priority', 0),
            'employee_formula' => !empty($employeeFormula) ? trim($employeeFormula) : null,
            'employer_formula' => !empty($employerFormula) ? trim($employerFormula) : null,
            'description' => $request->description ? trim($request->description) : null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'disable_employer_share' => $disableEmployerShare,
            'enable_exceed_employee' => $request->boolean('enable_exceed_employee'),
            'enable_exceed_employer' => $request->boolean('enable_exceed_employer'),
        ]);

        return redirect()->route('admin.deduction-types.index')->with('success', 'Deduction Type created successfully.');
    }

    public function edit(DeductionType $deductionType)
    {
        return view('admin.deduction_types.edit', compact('deductionType'));
    }

    public function update(Request $request, DeductionType $deductionType)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('deduction_types')->ignore($deductionType->id)->whereNull('deleted_at'),
            ],
            'type' => ['required', 'string', 'in:Statutory,Internal'],
            'priority' => ['required', 'integer', 'min:0'],
            'employee_formula' => ['nullable', 'string', 'max:5000'],
            'employer_formula' => ['nullable', 'string', 'max:5000'],
            'formula' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'disable_employer_share' => ['nullable', 'boolean'],
            'enable_employer_share' => ['nullable', 'boolean'],
            'enable_exceed_employee' => ['nullable', 'boolean'],
            'enable_exceed_employer' => ['nullable', 'boolean'],
        ]);

        $employeeFormula = $request->filled('employee_formula') 
            ? $request->employee_formula 
            : $request->formula;
        $employerFormula = $request->employer_formula;

        $engine = new \ScriptLite\Engine();
        $formulaErrors = [];

        if (!empty($employeeFormula)) {
            try {
                $engine->eval($employeeFormula, ['Basic' => 1000, 'Allowance' => 100, 'RateType' => 'Monthly', 'NetBasic' => 1000, 'NetAllowance' => 100, 'CalculationType' => 'Bimonthly', 'TaxableIncome' => 1100, 'DailyFactor' => 26.0]);
            } catch (\Throwable $e) {
                $formulaErrors['employee_formula'] = 'Employee formula syntax error: ' . $e->getMessage();
            }
        }

        if (!empty($employerFormula)) {
            try {
                $engine->eval($employerFormula, ['Basic' => 1000, 'Allowance' => 100, 'RateType' => 'Monthly', 'NetBasic' => 1000, 'NetAllowance' => 100, 'CalculationType' => 'Bimonthly', 'TaxableIncome' => 1100, 'DailyFactor' => 26.0]);
            } catch (\Throwable $e) {
                $formulaErrors['employer_formula'] = 'Employer formula syntax error: ' . $e->getMessage();
            }
        }

        if (!empty($formulaErrors)) {
            return redirect()->back()->withInput()->withErrors($formulaErrors);
        }

        $disableEmployerShare = true;
        if ($request->has('disable_employer_share')) {
            $disableEmployerShare = $request->boolean('disable_employer_share');
        } else {
            $disableEmployerShare = !$request->boolean('enable_employer_share');
        }

        $deductionType->update([
            'name' => trim($request->name),
            'type' => $request->input('type', DeductionType::TYPE_STATUTORY),
            'priority' => (int) $request->input('priority', 0),
            'employee_formula' => !empty($employeeFormula) ? trim($employeeFormula) : null,
            'employer_formula' => !empty($employerFormula) ? trim($employerFormula) : null,
            'description' => $request->description ? trim($request->description) : null,
            'is_active' => $request->boolean('is_active'),
            'disable_employer_share' => $disableEmployerShare,
            'enable_exceed_employee' => $request->boolean('enable_exceed_employee'),
            'enable_exceed_employer' => $request->boolean('enable_exceed_employer'),
        ]);

        return redirect()->route('admin.deduction-types.index')->with('success', 'Deduction Type updated successfully.');
    }

    public function destroy(DeductionType $deductionType)
    {
        try {
            $deductionType->delete();
            return redirect()->route('admin.deduction-types.index')->with('success', 'Deduction Type deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('admin.deduction-types.index')->with('error', $e->getMessage());
        }
    }

    public function testFormula(Request $request)
    {
        $request->validate([
            'employee_formula' => ['nullable', 'string', 'max:5000'],
            'employer_formula' => ['nullable', 'string', 'max:5000'],
            'basic' => ['nullable', 'numeric'],
            'allowance' => ['nullable', 'numeric'],
            'rate_type' => ['nullable', 'string'],
            'calculation_type' => ['nullable', 'string'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'daily_factor' => ['nullable', 'numeric', 'min:0'],
        ]);

        $basic = (float) $request->input('basic', 0.0);
        $allowance = (float) $request->input('allowance', 0.0);
        $rateType = $request->input('rate_type');

        if (empty($rateType) && $request->filled('employee_id')) {
            $employee = \App\Models\Employee::find($request->input('employee_id'));
            $comp = $employee?->latestApprovedCompensation();
            if ($comp) {
                $rateType = $comp->type;
                if (!$request->has('basic')) $basic = (float) $comp->basic;
                if (!$request->has('allowance')) $allowance = (float) ($comp->allowance ?? 0.0);
            }
        }

        $rateType = $rateType ?: 'Monthly';
        $calculationType = $request->input('calculation_type') ?: 'Bimonthly';
        $netBasic = (float) $request->input('net_basic', $basic);
        $netAllowance = (float) $request->input('net_allowance', $allowance);

        $taxableIncome = $request->filled('taxable_income')
            ? (float) $request->input('taxable_income')
            : ($netBasic + $netAllowance);

        $dailyFactor = $request->filled('daily_factor')
            ? (float) $request->input('daily_factor')
            : (float) \App\Models\SystemRegistry::get('DAILY_RATE_MONTH_FACTOR', 26.0);
        if ($dailyFactor <= 0) {
            $dailyFactor = 26.0;
        }

        $engine = new \ScriptLite\Engine();

        $data = [
            'Basic' => $basic,
            'Allowance' => $allowance,
            'RateType' => $rateType,
            'NetBasic' => $netBasic,
            'NetAllowance' => $netAllowance,
            'CalculationType' => $calculationType,
            'TaxableIncome' => $taxableIncome,
            'DailyFactor' => $dailyFactor,
        ];

        $response = [
            'status' => 1,
            'employee_result' => null,
            'employee_result_formatted' => null,
            'employee_error' => null,
            'employer_result' => null,
            'employer_result_formatted' => null,
            'employer_error' => null,
        ];

        if ($request->filled('employee_formula')) {
            try {
                $res = $engine->eval($request->employee_formula, $data);
                if (is_numeric($res)) {
                    $val = (float) $res;
                    $response['employee_result'] = $val;
                    $response['employee_result_formatted'] = number_format($val, 2);
                } else {
                    $response['employee_error'] = 'Expression returned non-numeric result: ' . json_encode($res);
                }
            } catch (\Throwable $e) {
                $response['employee_error'] = $e->getMessage();
            }
        }

        if ($request->filled('employer_formula')) {
            try {
                $res = $engine->eval($request->employer_formula, $data);
                if (is_numeric($res)) {
                    $val = (float) $res;
                    $response['employer_result'] = $val;
                    $response['employer_result_formatted'] = number_format($val, 2);
                } else {
                    $response['employer_error'] = 'Expression returned non-numeric result: ' . json_encode($res);
                }
            } catch (\Throwable $e) {
                $response['employer_error'] = $e->getMessage();
            }
        }

        return response()->json($response);
    }
}
