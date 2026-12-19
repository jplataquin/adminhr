<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeCompensation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class EmployeeCompensationController extends Controller
{
    public function _create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'type' => 'required|in:Daily,Monthly',
            'basic' => 'required|numeric|min:0',
            'basic_notes' => 'nullable|string',
            'allowance' => 'nullable|numeric|min:0',
            'allowance_notes' => 'nullable|string',
            'overtime' => 'nullable|boolean',
            'thirteenth_month' => 'nullable|boolean',
            'sss' => 'nullable|boolean',
            'philhealth' => 'nullable|boolean',
            'pagibig' => 'nullable|boolean',
            'package_notes' => 'nullable|string',
            'deduction_type_ids' => 'nullable|array',
            'deduction_type_ids.*' => 'exists:deduction_types,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => -2,
                'message' => 'Validation Error',
                'data' => $validator->errors()
            ]);
        }

        $compensation = new EmployeeCompensation();
        $compensation->employee_id = $request->input('employee_id');
        $compensation->type = $request->input('type');
        $compensation->basic = $request->input('basic');
        $compensation->basic_notes = $request->input('basic_notes');
        $compensation->allowance = $request->input('allowance');
        $compensation->allowance_notes = $request->input('allowance_notes');

        $compensation->overtime = $request->boolean('overtime', true);
        $compensation->thirteenth_month = $request->has('thirteenth_month') ? filter_var($request->input('thirteenth_month'), FILTER_VALIDATE_BOOLEAN) : true;
        $compensation->sss = $request->has('sss') ? filter_var($request->input('sss'), FILTER_VALIDATE_BOOLEAN) : true;
        $compensation->philhealth = $request->has('philhealth') ? filter_var($request->input('philhealth'), FILTER_VALIDATE_BOOLEAN) : true;
        $compensation->pagibig = $request->has('pagibig') ? filter_var($request->input('pagibig'), FILTER_VALIDATE_BOOLEAN) : true;

        $compensation->package_notes = $request->input('package_notes');
        $compensation->status = EmployeeCompensation::STATUS_PENDING;
        $compensation->created_by = Auth::id();
        $compensation->save();

        if ($request->has('deduction_type_ids')) {
            $compensation->deductionTypes()->sync($request->input('deduction_type_ids', []));
        }

        return response()->json([
            'status' => 1,
            'message' => 'Compensation package created and submitted for review.',
            'data' => $compensation->load('deductionTypes')
        ]);
    }

    public function _update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:employee_compensations,id',
            'type' => 'required|in:Daily,Monthly',
            'basic' => 'required|numeric|min:0',
            'basic_notes' => 'nullable|string',
            'allowance' => 'nullable|numeric|min:0',
            'allowance_notes' => 'nullable|string',
            'overtime' => 'nullable|boolean',
            'thirteenth_month' => 'nullable|boolean',
            'sss' => 'nullable|boolean',
            'philhealth' => 'nullable|boolean',
            'pagibig' => 'nullable|boolean',
            'package_notes' => 'nullable|string',
            'deduction_type_ids' => 'nullable|array',
            'deduction_type_ids.*' => 'exists:deduction_types,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => -2,
                'message' => 'Validation Error',
                'data' => $validator->errors()
            ]);
        }

        $compensation = EmployeeCompensation::find($request->input('id'));
        if (!$compensation) {
            return response()->json([
                'status' => -1,
                'message' => 'Compensation package not found.',
            ]);
        }

        if ($compensation->status !== EmployeeCompensation::STATUS_PENDING) {
            return response()->json([
                'status' => -1,
                'message' => 'Only pending compensation packages can be edited.',
            ]);
        }

        $compensation->type = $request->input('type');
        $compensation->basic = $request->input('basic');
        $compensation->basic_notes = $request->input('basic_notes');
        $compensation->allowance = $request->input('allowance');
        $compensation->allowance_notes = $request->input('allowance_notes');

        $compensation->overtime = $request->boolean('overtime', true);
        if ($request->has('thirteenth_month')) {
            $compensation->thirteenth_month = $request->boolean('thirteenth_month', true);
        }
        if ($request->has('sss')) {
            $compensation->sss = $request->boolean('sss', true);
        }
        if ($request->has('philhealth')) {
            $compensation->philhealth = $request->boolean('philhealth', true);
        }
        if ($request->has('pagibig')) {
            $compensation->pagibig = $request->boolean('pagibig', true);
        }

        $compensation->package_notes = $request->input('package_notes');
        $compensation->updated_by = Auth::id();
        $compensation->save();

        if ($request->has('deduction_type_ids')) {
            $compensation->deductionTypes()->sync($request->input('deduction_type_ids', []));
        }

        return response()->json([
            'status' => 1,
            'message' => 'Compensation package updated successfully.',
            'data' => $compensation->load('deductionTypes')
        ]);
    }
}
