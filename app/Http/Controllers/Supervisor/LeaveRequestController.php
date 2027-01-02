<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    /**
     * Get subordinate employee IDs for the authenticated supervisor.
     */
    protected function getSubordinateIds(): array
    {
        $supervisor = Auth::guard('employee')->user();
        return $supervisor->subordinatesQuery()->pluck('id')->toArray();
    }

    public function index(Request $request)
    {
        $supervisor = Auth::guard('employee')->user();
        $subordinateIds = $this->getSubordinateIds();

        $status = $request->input('status', 'all');

        $query = LeaveRequest::whereIn('employee_id', $subordinateIds)
            ->with(['employee', 'leaveType']);

        if ($status === 'pending') {
            $query->where('status', LeaveRequest::STATUS_PENDING_SUPERVISOR);
        } elseif ($status === 'approved') {
            $query->where('status', LeaveRequest::STATUS_APPROVED);
        } elseif ($status === 'actualized') {
            $query->where('status', LeaveRequest::STATUS_ACTUALIZED);
        } elseif ($status === 'rejected') {
            $query->where('status', LeaveRequest::STATUS_REJECTED);
        }

        $pendingCount = LeaveRequest::whereIn('employee_id', $subordinateIds)
            ->where('status', LeaveRequest::STATUS_PENDING_SUPERVISOR)
            ->count();

        $actualizableCount = LeaveRequest::whereIn('employee_id', $subordinateIds)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->count();

        $leaveRequests = $query->orderBy('id', 'desc')->paginate(15);

        return view('supervisor.leave.index', [
            'supervisor'        => $supervisor,
            'leaveRequests'     => $leaveRequests,
            'status'            => $status,
            'pendingCount'      => $pendingCount,
            'actualizableCount' => $actualizableCount,
        ]);
    }

    public function show($id)
    {
        $subordinateIds = $this->getSubordinateIds();

        $leaveRequest = LeaveRequest::whereIn('employee_id', $subordinateIds)
            ->with(['employee', 'leaveType', 'admin'])
            ->findOrFail($id);

        return view('supervisor.leave.show', [
            'leaveRequest' => $leaveRequest,
        ]);
    }

    public function approve(Request $request, $id)
    {
        $supervisor = Auth::guard('employee')->user();
        $subordinateIds = $this->getSubordinateIds();

        $leaveRequest = LeaveRequest::whereIn('employee_id', $subordinateIds)->findOrFail($id);

        if ($leaveRequest->status !== LeaveRequest::STATUS_PENDING_SUPERVISOR) {
            return back()->with('error', 'Only pending leave requests can be approved by supervisor.');
        }

        $leaveRequest->status = LeaveRequest::STATUS_PENDING_ADMIN;
        $leaveRequest->supervisor_employee_id = $supervisor->id;
        $leaveRequest->supervisor_action_at = Carbon::now();
        $leaveRequest->supervisor_remarks = $request->input('remarks');
        $leaveRequest->save();

        return back()->with('success', 'Leave request recommended for Admin approval successfully.');
    }

    public function reject(Request $request, $id)
    {
        $supervisor = Auth::guard('employee')->user();
        $subordinateIds = $this->getSubordinateIds();

        $leaveRequest = LeaveRequest::whereIn('employee_id', $subordinateIds)->findOrFail($id);

        if ($leaveRequest->status !== LeaveRequest::STATUS_PENDING_SUPERVISOR) {
            return back()->with('error', 'Only pending leave requests can be rejected.');
        }

        $validated = $request->validate([
            'remarks' => 'required|string|max:1000',
        ]);

        $leaveRequest->status = LeaveRequest::STATUS_REJECTED;
        $leaveRequest->supervisor_employee_id = $supervisor->id;
        $leaveRequest->supervisor_action_at = Carbon::now();
        $leaveRequest->supervisor_remarks = $validated['remarks'];
        $leaveRequest->save();

        return back()->with('success', 'Leave request rejected.');
    }

    public function actualize(Request $request, $id)
    {
        $supervisor = Auth::guard('employee')->user();
        $subordinateIds = $this->getSubordinateIds();

        $leaveRequest = LeaveRequest::whereIn('employee_id', $subordinateIds)->findOrFail($id);

        if ($leaveRequest->status !== LeaveRequest::STATUS_APPROVED) {
            return back()->with('error', 'Only officially approved leaves can be actualized.');
        }

        $validated = $request->validate([
            'actualized_days' => 'required|numeric|min:0.5|max:365',
            'remarks'         => 'nullable|string|max:1000',
        ]);

        $leaveRequest->status = LeaveRequest::STATUS_ACTUALIZED;
        $leaveRequest->actualized_by_type = 'supervisor';
        $leaveRequest->actualized_by_id = $supervisor->id;
        $leaveRequest->actualized_days = $validated['actualized_days'];
        $leaveRequest->actualized_at = Carbon::now();
        $leaveRequest->actualized_remarks = $validated['remarks'] ?? null;
        $leaveRequest->save();

        // Deduct from employee leave credits if paid leave
        $employee = $leaveRequest->employee;
        if ($leaveRequest->leaveType?->is_paid && $employee && $employee->yearly_leave_credits !== null) {
            $employee->yearly_leave_credits = max(0, (float)$employee->yearly_leave_credits - (float)$validated['actualized_days']);
            $employee->save();
        }

        return back()->with('success', 'Leave has been successfully actualized and finalized.');
    }
}
