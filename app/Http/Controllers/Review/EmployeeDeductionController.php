<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EmployeeDeductionController extends Controller
{
    public function list()
    {
        return view('review.employee_deduction.list');
    }

    public function display($employeeId)
    {
        $employeeId = (int) $employeeId;
        $employee = Employee::with(['department.division', 'position'])->findOrFail($employeeId);
        
        $pendingDeductions = EmployeeDeduction::with(['creator', 'deductionType'])
            ->where('employee_id', $employeeId)
            ->where('status', EmployeeDeduction::STATUS_PENDING)
            ->get();

        return view('review.employee_deduction.display', [
            'employee' => $employee,
            'pendingDeductions' => $pendingDeductions,
        ]);
    }

    public function _list(Request $request)
    {
        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 10);
        $queryText = trim((string) $request->input('query', ''));
        
        $query = Employee::whereHas('deductions', function ($q) {
            $q->where('status', EmployeeDeduction::STATUS_PENDING);
        })
        ->withCount(['deductions as pending_count' => function ($q) {
            $q->where('status', EmployeeDeduction::STATUS_PENDING);
        }])
        ->with(['department.division', 'position']);

        if ($queryText !== '') {
            $query->where(function ($q) use ($queryText) {
                $q->where('firstname', 'like', "%{$queryText}%")
                  ->orWhere('lastname', 'like', "%{$queryText}%");
            });
        }

        $totalCount = $query->count();
        $rows = $query->orderBy('id', 'desc')
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get();

        return response()->json([
            'status' => 1,
            'message' => '',
            'data' => [
                'rows' => $rows,
                'total_count' => $totalCount,
            ],
        ]);
    }

    public function _approve(Request $request)
    {
        $employeeId = (int) $request->input('employee_id');
        $deductions = EmployeeDeduction::where('employee_id', $employeeId)
            ->where('status', EmployeeDeduction::STATUS_PENDING)
            ->get();

        if ($deductions->isEmpty()) {
            return response()->json([
                'status' => 0,
                'message' => 'No pending deductions found for this employee.',
                'data' => [],
            ]);
        }

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            $userId = Auth::id();

            foreach ($deductions as $deduction) {
                $deduction->status = EmployeeDeduction::STATUS_ACTIVE;
                $deduction->approved_by = $userId;
                $deduction->approved_at = $now;
                $deduction->save(); // This automatically triggers the saving hook to deactivate older records of the same type!
            }

            DB::commit();

            return response()->json([
                'status' => 1,
                'message' => count($deductions) . ' deduction(s) approved and activated successfully.',
                'data' => [],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => -1,
                'message' => 'An error occurred while approving deductions.',
                'error' => $e->getMessage()
            ]);
        }
    }

    public function _reject(Request $request)
    {
        $employeeId = (int) $request->input('employee_id');
        $deductions = EmployeeDeduction::where('employee_id', $employeeId)
            ->where('status', EmployeeDeduction::STATUS_PENDING)
            ->get();

        if ($deductions->isEmpty()) {
            return response()->json([
                'status' => 0,
                'message' => 'No pending deductions found for this employee.',
                'data' => [],
            ]);
        }

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            $userId = Auth::id();

            foreach ($deductions as $deduction) {
                $deduction->status = EmployeeDeduction::STATUS_REJECTED;
                $deduction->rejected_by = $userId;
                $deduction->rejected_at = $now;
                $deduction->save();
            }

            DB::commit();

            return response()->json([
                'status' => 1,
                'message' => count($deductions) . ' deduction(s) rejected successfully.',
                'data' => [],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => -1,
                'message' => 'An error occurred while rejecting deductions.',
                'error' => $e->getMessage()
            ]);
        }
    }
}
