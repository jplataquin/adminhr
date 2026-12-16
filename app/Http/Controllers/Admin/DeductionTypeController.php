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
        ]);

        $employeeFormula = $request->filled('employee_formula') 
            ? $request->employee_formula 
            : $request->formula;
        $employerFormula = $request->employer_formula;

        $engine = new \ScriptLite\Engine();
        $formulaErrors = [];

        if (!empty($employeeFormula)) {
            try {
                $engine->eval($employeeFormula, ['Basic' => 1000, 'Allowance' => 100]);
            } catch (\Throwable $e) {
                $formulaErrors['employee_formula'] = 'Employee formula syntax error: ' . $e->getMessage();
            }
        }

        if (!empty($employerFormula)) {
            try {
                $engine->eval($employerFormula, ['Basic' => 1000, 'Allowance' => 100]);
            } catch (\Throwable $e) {
                $formulaErrors['employer_formula'] = 'Employer formula syntax error: ' . $e->getMessage();
            }
        }

        if (!empty($formulaErrors)) {
            return redirect()->back()->withInput()->withErrors($formulaErrors);
        }

        DeductionType::create([
            'name' => trim($request->name),
            'type' => $request->input('type', DeductionType::TYPE_STATUTORY),
            'priority' => (int) $request->input('priority', 0),
            'employee_formula' => !empty($employeeFormula) ? trim($employeeFormula) : null,
            'employer_formula' => !empty($employerFormula) ? trim($employerFormula) : null,
            'description' => $request->description ? trim($request->description) : null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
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
        ]);

        $employeeFormula = $request->filled('employee_formula') 
            ? $request->employee_formula 
            : $request->formula;
        $employerFormula = $request->employer_formula;

        $engine = new \ScriptLite\Engine();
        $formulaErrors = [];

        if (!empty($employeeFormula)) {
            try {
                $engine->eval($employeeFormula, ['Basic' => 1000, 'Allowance' => 100]);
            } catch (\Throwable $e) {
                $formulaErrors['employee_formula'] = 'Employee formula syntax error: ' . $e->getMessage();
            }
        }

        if (!empty($employerFormula)) {
            try {
                $engine->eval($employerFormula, ['Basic' => 1000, 'Allowance' => 100]);
            } catch (\Throwable $e) {
                $formulaErrors['employer_formula'] = 'Employer formula syntax error: ' . $e->getMessage();
            }
        }

        if (!empty($formulaErrors)) {
            return redirect()->back()->withInput()->withErrors($formulaErrors);
        }

        $deductionType->update([
            'name' => trim($request->name),
            'type' => $request->input('type', DeductionType::TYPE_STATUTORY),
            'priority' => (int) $request->input('priority', 0),
            'employee_formula' => !empty($employeeFormula) ? trim($employeeFormula) : null,
            'employer_formula' => !empty($employerFormula) ? trim($employerFormula) : null,
            'description' => $request->description ? trim($request->description) : null,
            'is_active' => $request->boolean('is_active'),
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
}
