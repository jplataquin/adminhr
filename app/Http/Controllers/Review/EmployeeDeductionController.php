<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDeduction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeDeductionController extends Controller
{
    public function list()
    {
        return view('review.employee_deduction.list');
    }

    public function display($id)
    {
        $id = (int) $id;
        $deduction = EmployeeDeduction::with(['employee', 'creator', 'approver', 'rejecter', 'deductionType'])->findOrFail($id);

        return view('review.employee_deduction.display', [
            'deduction' => $deduction,
        ]);
    }

    public function _list(Request $request)
    {
        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 10);
        $queryText = trim((string) $request->input('query', ''));
        $status = $request->input('status', EmployeeDeduction::STATUS_PENDING);

        $query = EmployeeDeduction::with(['employee', 'creator', 'deductionType']);

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($queryText !== '') {
            $query->where(function ($q) use ($queryText) {
                $q->whereHas('employee', function ($eq) use ($queryText) {
                    $eq->where('firstname', 'like', "%{$queryText}%")
                        ->orWhere('lastname', 'like', "%{$queryText}%");
                })->orWhere('type', 'like', "%{$queryText}%")
                  ->orWhere('description', 'like', "%{$queryText}%");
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
        $id = (int) $request->input('id');
        $deduction = EmployeeDeduction::find($id);

        if (!$deduction) {
            return response()->json([
                'status' => -2,
                'message' => 'Record not found',
                'data' => ['Deduction' => ['Record not found']],
            ]);
        }

        if ($deduction->status !== EmployeeDeduction::STATUS_PENDING) {
            return response()->json([
                'status' => 0,
                'message' => 'Cannot approve deduction with status ' . $deduction->status,
                'data' => [],
            ]);
        }

        $deduction->status = EmployeeDeduction::STATUS_ACTIVE;
        $deduction->approved_by = Auth::id();
        $deduction->approved_at = Carbon::now();
        $deduction->save();

        return response()->json([
            'status' => 1,
            'message' => 'Deduction approved and activated successfully.',
            'data' => $deduction->load(['employee', 'creator', 'approver', 'deductionType']),
        ]);
    }

    public function _reject(Request $request)
    {
        $id = (int) $request->input('id');
        $deduction = EmployeeDeduction::find($id);

        if (!$deduction) {
            return response()->json([
                'status' => -2,
                'message' => 'Record not found',
                'data' => ['Deduction' => ['Record not found']],
            ]);
        }

        if ($deduction->status !== EmployeeDeduction::STATUS_PENDING) {
            return response()->json([
                'status' => 0,
                'message' => 'Cannot reject deduction with status ' . $deduction->status,
                'data' => [],
            ]);
        }

        $deduction->status = EmployeeDeduction::STATUS_REJECTED;
        $deduction->rejected_by = Auth::id();
        $deduction->rejected_at = Carbon::now();
        $deduction->save();

        return response()->json([
            'status' => 1,
            'message' => 'Deduction rejected successfully.',
            'data' => $deduction->load(['employee', 'creator', 'rejecter', 'deductionType']),
        ]);
    }
}
