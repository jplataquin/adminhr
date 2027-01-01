<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\DeductionType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class EmployeeDeductionController extends Controller
{
    public function _create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'type' => 'nullable|string|max:255',
            'deduction_type_id' => 'nullable|exists:deduction_types,id',
            'amount_employee' => 'nullable|numeric|min:0',
            'amount_employer' => 'nullable|numeric|min:0',
            'amount' => 'nullable|numeric|min:0',
            'auto_calculate_employee_share' => 'nullable|boolean',
            'auto_calculate_employer_share' => 'nullable|boolean',
            'status' => 'nullable|string|in:Active,Inactive,Pending,ACTV,INAC,PEND',
            'description' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => -2,
                'message' => 'Validation Error',
                'data' => $validator->errors()
            ]);
        }

        if (!$request->has('amount_employee') && !$request->has('amount_employer') && !$request->has('amount')) {
            return response()->json([
                'status' => -2,
                'message' => 'Validation Error',
                'data' => ['amount_employee' => ['The employee amount or employer amount is required.']]
            ]);
        }

        $type = $request->input('type');
        $deductionTypeId = $request->input('deduction_type_id');

        if (!empty($deductionTypeId)) {
            $deductionType = DeductionType::active()->find($deductionTypeId);
            if (!$deductionType) {
                return response()->json([
                    'status' => -2,
                    'message' => 'Validation Error',
                    'data' => ['deduction_type_id' => ['The selected deduction type is invalid or inactive.']]
                ]);
            }
            $type = $deductionType->name;
        }

        if (empty($type)) {
            return response()->json([
                'status' => -2,
                'message' => 'Validation Error',
                'data' => ['type' => ['The deduction type is required.']]
            ]);
        }

        // Enforce strict Maker-Checker workflow: newly created deductions are Pending
        $status = EmployeeDeduction::STATUS_PENDING;

        $amountEmployee = $request->input('amount_employee', $request->input('amount', 0.00)) ?? 0.00;
        $amountEmployer = $request->input('amount_employer', 0.00) ?? 0.00;

        $deduction = new EmployeeDeduction();
        $deduction->employee_id = $request->input('employee_id');
        $deduction->deduction_type_id = $deductionTypeId;
        $deduction->type = $type;
        $deduction->amount_employee = $amountEmployee;
        $deduction->auto_calculate_employee_share = $request->boolean('auto_calculate_employee_share');
        $deduction->amount_employer = $amountEmployer;
        $deduction->auto_calculate_employer_share = $request->boolean('auto_calculate_employer_share');
        $deduction->status = $status;
        $deduction->description = $request->input('description');
        $deduction->created_by = Auth::id();
        $deduction->save();

        return response()->json([
            'status' => 1,
            'message' => 'Deduction submitted for review.',
            'data' => $deduction->load(['deductionType', 'creator'])
        ]);
    }

    public function _update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:employee_deductions,id',
            'type' => 'nullable|string|max:255',
            'deduction_type_id' => 'nullable|exists:deduction_types,id',
            'amount_employee' => 'nullable|numeric|min:0',
            'amount_employer' => 'nullable|numeric|min:0',
            'amount' => 'nullable|numeric|min:0',
            'auto_calculate_employee_share' => 'nullable|boolean',
            'auto_calculate_employer_share' => 'nullable|boolean',
            'status' => 'required|string|in:Active,Inactive,Pending,ACTV,INAC,PEND',
            'description' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => -2,
                'message' => 'Validation Error',
                'data' => $validator->errors()
            ]);
        }

        $deduction = EmployeeDeduction::findOrFail($request->input('id'));

        $type = $request->input('type');
        $deductionTypeId = $request->input('deduction_type_id');

        if (empty($type) && !empty($deductionTypeId)) {
            $deductionType = DeductionType::find($deductionTypeId);
            $type = $deductionType ? $deductionType->name : $deduction->type;
        }

        if (empty($type)) {
            $type = $deduction->type;
        }

        $statusInput = $request->input('status');
        if (in_array(strtoupper((string) $statusInput), ['INAC', 'INACTIVE'])) {
            $status = EmployeeDeduction::STATUS_INACTIVE;
        } else {
            // Strict Maker-Checker: any edit sends deduction back to Pending for review
            $status = EmployeeDeduction::STATUS_PENDING;
            $deduction->approved_by = null;
            $deduction->approved_at = null;
            $deduction->rejected_by = null;
            $deduction->rejected_at = null;
        }

        $deduction->type = $type;
        $deduction->deduction_type_id = $deductionTypeId ?: $deduction->deduction_type_id;

        if ($request->has('amount_employee')) {
            $deduction->amount_employee = $request->input('amount_employee') ?? 0.00;
        } elseif ($request->has('amount')) {
            $deduction->amount_employee = $request->input('amount') ?? 0.00;
        }

        if ($request->has('amount_employer')) {
            $deduction->amount_employer = $request->input('amount_employer') ?? 0.00;
        }

        if ($request->has('auto_calculate_employee_share')) {
            $deduction->auto_calculate_employee_share = $request->boolean('auto_calculate_employee_share');
        }

        if ($request->has('auto_calculate_employer_share')) {
            $deduction->auto_calculate_employer_share = $request->boolean('auto_calculate_employer_share');
        }

        $deduction->status = $status;
        $deduction->description = $request->input('description');
        $deduction->updated_by = Auth::id();
        $deduction->save();

        return response()->json([
            'status' => 1,
            'message' => 'Deduction updated successfully.',
            'data' => $deduction->load(['deductionType', 'creator'])
        ]);
    }

    public function _delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:employee_deductions,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => -2,
                'message' => 'Validation Error',
                'data' => $validator->errors()
            ]);
        }

        $deduction = EmployeeDeduction::findOrFail($request->input('id'));
        $deduction->delete();

        return response()->json([
            'status' => 1,
            'message' => 'Deduction deleted successfully.'
        ]);
    }

    public function _list(Request $request, $employee_id)
    {
        $employee = Employee::findOrFail($employee_id);
        $deductions = $employee->deductions()->with(['deductionType', 'creator'])->get();

        return response()->json([
            'status' => 1,
            'data' => $deductions
        ]);
    }
}
