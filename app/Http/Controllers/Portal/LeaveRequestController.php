<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    public function index()
    {
        $employee = Auth::guard('employee')->user();
        $leaveRequests = LeaveRequest::where('employee_id', $employee->id)
            ->with(['leaveType', 'supervisor'])
            ->orderBy('id', 'desc')
            ->paginate(15);

        return view('portal.leave.index', [
            'employee'      => $employee,
            'leaveRequests' => $leaveRequests,
        ]);
    }

    public function create()
    {
        $employee = Auth::guard('employee')->user();
        $leaveTypes = LeaveType::orderBy('name')->get();

        return view('portal.leave.create', [
            'employee'   => $employee,
            'leaveTypes' => $leaveTypes,
        ]);
    }

    public function store(Request $request)
    {
        $employee = Auth::guard('employee')->user();

        $validated = $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'days'          => 'required|numeric|min:0.5|max:365',
            'reason'        => 'required|string|max:2000',
        ]);

        $leaveType = LeaveType::findOrFail($validated['leave_type_id']);

        // Check if employee has an effective supervisor
        $effectiveSupervisor = $employee->effective_supervisor;
        $status = $effectiveSupervisor
            ? LeaveRequest::STATUS_PENDING_SUPERVISOR
            : LeaveRequest::STATUS_PENDING_ADMIN;

        $leaveRequest = new LeaveRequest();
        $leaveRequest->employee_id = $employee->id;
        $leaveRequest->leave_type_id = $leaveType->id;
        $leaveRequest->start_date = $validated['start_date'];
        $leaveRequest->end_date = $validated['end_date'];
        $leaveRequest->days = $validated['days'];
        $leaveRequest->reason = $validated['reason'];
        $leaveRequest->status = $status;
        $leaveRequest->save();

        return redirect()->route('portal.leave.show', $leaveRequest->id)
            ->with('success', 'Leave application submitted successfully.');
    }

    public function show($id)
    {
        $employee = Auth::guard('employee')->user();
        $leaveRequest = LeaveRequest::where('employee_id', $employee->id)
            ->with(['leaveType', 'supervisor', 'admin'])
            ->findOrFail($id);

        return view('portal.leave.show', [
            'employee'     => $employee,
            'leaveRequest' => $leaveRequest,
        ]);
    }
}
