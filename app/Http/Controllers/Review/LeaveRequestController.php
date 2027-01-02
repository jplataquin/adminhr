<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    public function list()
    {
        return view('review.leave_request.list');
    }

    public function display($id)
    {
        $id = (int) $id;
        $leaveRequest = LeaveRequest::with(['employee', 'leaveType', 'supervisor', 'admin'])->findOrFail($id);

        return view('review.leave_request.display', [
            'leaveRequest' => $leaveRequest,
        ]);
    }

    public function _list(Request $request)
    {
        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 10);
        $queryText = trim((string) $request->input('query', ''));
        $status = $request->input('status', 'PENDING_ADMIN');

        $query = LeaveRequest::with(['employee', 'leaveType', 'supervisor', 'admin']);

        if ($status !== null && $status !== '') {
            if ($status === 'ALL_PENDING') {
                $query->whereIn('status', [
                    LeaveRequest::STATUS_PENDING_ADMIN,
                    LeaveRequest::STATUS_PENDING_SUPERVISOR,
                ]);
            } else {
                $query->where('status', $status);
            }
        }

        if ($queryText !== '') {
            $query->where(function ($q) use ($queryText) {
                $q->whereHas('employee', function ($eq) use ($queryText) {
                    $eq->where('firstname', 'like', "%{$queryText}%")
                        ->orWhere('lastname', 'like', "%{$queryText}%");
                })->orWhereHas('leaveType', function ($tq) use ($queryText) {
                    $tq->where('name', 'like', "%{$queryText}%")
                        ->orWhere('code', 'like', "%{$queryText}%");
                })->orWhere('reason', 'like', "%{$queryText}%");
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
        $remarks = $request->input('remarks');

        $leaveRequest = LeaveRequest::find($id);

        if (!$leaveRequest) {
            return response()->json([
                'status' => -2,
                'message' => 'Leave request not found',
                'data' => [],
            ]);
        }

        // Allow approving PENDING_ADMIN or PENDING_SUPERVISOR (Admin Override)
        if (!in_array($leaveRequest->status, [LeaveRequest::STATUS_PENDING_ADMIN, LeaveRequest::STATUS_PENDING_SUPERVISOR])) {
            return response()->json([
                'status' => 0,
                'message' => 'Cannot approve leave request with status ' . $leaveRequest->status,
                'data' => [],
            ]);
        }

        $isOverride = ($leaveRequest->status === LeaveRequest::STATUS_PENDING_SUPERVISOR);

        $leaveRequest->status = LeaveRequest::STATUS_APPROVED;
        $leaveRequest->admin_user_id = Auth::id();
        $leaveRequest->admin_action_at = Carbon::now();
        if ($remarks) {
            $leaveRequest->admin_remarks = $remarks;
        }
        $leaveRequest->save();

        $message = $isOverride 
            ? 'Leave request approved successfully via Admin Override.' 
            : 'Leave request approved successfully.';

        return response()->json([
            'status' => 1,
            'message' => $message,
            'data' => $leaveRequest,
        ]);
    }

    public function _reject(Request $request)
    {
        $id = (int) $request->input('id');
        $remarks = $request->input('remarks');

        $leaveRequest = LeaveRequest::find($id);

        if (!$leaveRequest) {
            return response()->json([
                'status' => -2,
                'message' => 'Leave request not found',
                'data' => [],
            ]);
        }

        if (!in_array($leaveRequest->status, [LeaveRequest::STATUS_PENDING_ADMIN, LeaveRequest::STATUS_PENDING_SUPERVISOR])) {
            return response()->json([
                'status' => 0,
                'message' => 'Cannot reject leave request with status ' . $leaveRequest->status,
                'data' => [],
            ]);
        }

        $leaveRequest->status = LeaveRequest::STATUS_REJECTED;
        $leaveRequest->admin_user_id = Auth::id();
        $leaveRequest->admin_action_at = Carbon::now();
        $leaveRequest->admin_remarks = $remarks ?? 'Rejected by Admin';
        $leaveRequest->save();

        return response()->json([
            'status' => 1,
            'message' => 'Leave request rejected successfully.',
            'data' => $leaveRequest,
        ]);
    }

    public function _actualize(Request $request)
    {
        $id = (int) $request->input('id');
        $actualizedDays = (float) $request->input('actualized_days');
        $remarks = $request->input('remarks');

        $leaveRequest = LeaveRequest::find($id);

        if (!$leaveRequest) {
            return response()->json([
                'status' => -2,
                'message' => 'Leave request not found',
                'data' => [],
            ]);
        }

        if ($leaveRequest->status !== LeaveRequest::STATUS_APPROVED) {
            return response()->json([
                'status' => 0,
                'message' => 'Only officially approved leaves can be actualized.',
                'data' => [],
            ]);
        }

        if ($actualizedDays <= 0) {
            return response()->json([
                'status' => -1,
                'message' => 'Actualized days must be greater than zero.',
                'data' => [],
            ]);
        }

        $leaveRequest->status = LeaveRequest::STATUS_ACTUALIZED;
        $leaveRequest->actualized_by_type = 'admin';
        $leaveRequest->actualized_by_id = Auth::id();
        $leaveRequest->actualized_days = $actualizedDays;
        $leaveRequest->actualized_at = Carbon::now();
        $leaveRequest->actualized_remarks = $remarks;
        $leaveRequest->save();

        // Deduct from employee leave credits if paid leave
        $employee = $leaveRequest->employee;
        if ($leaveRequest->leaveType?->is_paid && $employee && $employee->yearly_leave_credits !== null) {
            $employee->yearly_leave_credits = max(0, (float)$employee->yearly_leave_credits - $actualizedDays);
            $employee->save();
        }

        return response()->json([
            'status' => 1,
            'message' => 'Leave request actualized and finalized successfully.',
            'data' => $leaveRequest,
        ]);
    }
}
