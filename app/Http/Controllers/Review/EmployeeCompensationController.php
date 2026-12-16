<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Models\EmployeeCompensation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeCompensationController extends Controller
{
    public function list()
    {
        return view('review.employee_compensation.list');
    }

    public function display($id)
    {
        $id = (int) $id;
        $compensation = EmployeeCompensation::with(['employee', 'creator', 'approver', 'rejecter', 'deductionTypes'])->findOrFail($id);

        return view('review.employee_compensation.display', [
            'compensation' => $compensation,
        ]);
    }

    public function _list(Request $request)
    {
        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 10);
        $queryText = trim((string) $request->input('query', ''));
        $status = $request->input('status', 'PEND');

        $query = EmployeeCompensation::with(['employee', 'creator', 'deductionTypes']);

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($queryText !== '') {
            $query->where(function ($q) use ($queryText) {
                $q->whereHas('employee', function ($eq) use ($queryText) {
                    $eq->where('firstname', 'like', "%{$queryText}%")
                        ->orWhere('lastname', 'like', "%{$queryText}%");
                })->orWhere('type', 'like', "%{$queryText}%")
                  ->orWhere('basic', 'like', "%{$queryText}%")
                  ->orWhere('package_notes', 'like', "%{$queryText}%");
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
        $compensation = EmployeeCompensation::find($id);

        if (!$compensation) {
            return response()->json([
                'status' => -2,
                'message' => 'Record not found',
                'data' => ['Compensation' => ['Record not found']],
            ]);
        }

        if ($compensation->status !== EmployeeCompensation::STATUS_PENDING) {
            return response()->json([
                'status' => 0,
                'message' => 'Cannot approve compensation with status ' . $compensation->status,
                'data' => [],
            ]);
        }

        $compensation->status = EmployeeCompensation::STATUS_ACTIVE;
        $compensation->approved_by = Auth::id();
        $compensation->approved_at = Carbon::now();
        $compensation->save();

        return response()->json([
            'status' => 1,
            'message' => 'Compensation approved and activated successfully.',
            'data' => $compensation,
        ]);
    }

    public function _reject(Request $request)
    {
        $id = (int) $request->input('id');
        $compensation = EmployeeCompensation::find($id);

        if (!$compensation) {
            return response()->json([
                'status' => -2,
                'message' => 'Record not found',
                'data' => ['Compensation' => ['Record not found']],
            ]);
        }

        if ($compensation->status !== EmployeeCompensation::STATUS_PENDING) {
            return response()->json([
                'status' => 0,
                'message' => 'Cannot reject compensation with status ' . $compensation->status,
                'data' => [],
            ]);
        }

        $compensation->status = EmployeeCompensation::STATUS_REJECTED;
        $compensation->rejected_by = Auth::id();
        $compensation->rejected_at = Carbon::now();
        $compensation->save();

        return response()->json([
            'status' => 1,
            'message' => 'Compensation rejected successfully.',
            'data' => $compensation,
        ]);
    }
}
