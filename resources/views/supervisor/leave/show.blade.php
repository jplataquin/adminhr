<x-portal-layout :title="'Review Leave Request - Supervisor'">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card border mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge {{ $leaveRequest->status_badge_class }}">{{ $leaveRequest->status_label }}</span>
                                <h2 class="h4 mb-0">{{ $leaveRequest->leaveType?->name }} Application</h2>
                            </div>
                            <p class="text-secondary mb-0 small">
                                Applicant: <span class="fw-semibold">{{ $leaveRequest->employee?->full_name }}</span> &bull; 
                                Department: {{ $leaveRequest->employee?->department?->name ?? 'General' }} &bull;
                                Balance: <span class="fw-bold text-primary">{{ $leaveRequest->employee?->yearly_leave_credits_formatted ?? '0' }} days</span>
                            </p>
                        </div>
                        <div>
                            <a href="{{ route('supervisor.leave.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Back to Subordinate Leaves
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- Request Details -->
            <div class="card border mb-4">
                <div class="card-header bg-body py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-card-text me-2 text-primary"></i>Application Details</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Requested Leave Type:</span>
                            <span class="fw-semibold fs-6">{{ $leaveRequest->leaveType?->name }} ({{ $leaveRequest->leaveType?->code }})</span>
                            <span class="badge {{ $leaveRequest->leaveType?->is_paid ? 'bg-success-subtle text-success border border-success' : 'bg-secondary' }} ms-1">
                                {{ $leaveRequest->leaveType?->is_paid ? 'Paid Leave' : 'Unpaid Leave' }}
                            </span>
                        </div>

                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Inclusive Dates & Duration:</span>
                            <span class="fw-semibold">
                                {{ $leaveRequest->start_date->format('M d, Y') }} &mdash; {{ $leaveRequest->end_date->format('M d, Y') }}
                            </span>
                            <div class="fw-bold text-primary fs-5 mt-1">{{ (float) $leaveRequest->days }} working days</div>
                        </div>

                        <div class="col-12">
                            <span class="text-secondary small d-block">Employee's Stated Reason:</span>
                            <div class="p-3 border rounded bg-body mt-1">
                                {{ $leaveRequest->reason }}
                            </div>
                        </div>

                        @if($leaveRequest->supervisor_remarks)
                            <div class="col-12">
                                <span class="text-secondary small d-block">Your Previous Remarks:</span>
                                <div class="p-3 border rounded bg-body mt-1 border-warning">
                                    {{ $leaveRequest->supervisor_remarks }}
                                </div>
                            </div>
                        @endif

                        @if($leaveRequest->admin_remarks)
                            <div class="col-12">
                                <span class="text-secondary small d-block">Admin Remarks:</span>
                                <div class="p-3 border rounded bg-body mt-1 border-info">
                                    {{ $leaveRequest->admin_remarks }}
                                </div>
                            </div>
                        @endif

                        @if($leaveRequest->status === \App\Models\LeaveRequest::STATUS_ACTUALIZED)
                            <div class="col-12">
                                <span class="text-secondary small d-block">Actualization Record:</span>
                                <div class="p-3 border rounded bg-body mt-1 border-success">
                                    <div class="fw-bold text-success mb-1">
                                        <i class="bi bi-check2-circle me-1"></i> Finalized with {{ (float) $leaveRequest->actualized_days }} days deducted.
                                    </div>
                                    <div class="small text-secondary">
                                        Recorded on {{ $leaveRequest->actualized_at?->format('M d, Y h:i A') }}
                                        @if($leaveRequest->actualized_remarks)
                                            &bull; Notes: {{ $leaveRequest->actualized_remarks }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Action Footer based on current status -->
                @if($leaveRequest->status === \App\Models\LeaveRequest::STATUS_PENDING_SUPERVISOR)
                    <div class="card-footer bg-body py-3 border-top d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                            <i class="bi bi-x-circle me-1"></i> Reject Request
                        </button>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
                            <i class="bi bi-check-circle me-1"></i> Approve & Route to Admin
                        </button>
                    </div>
                @elseif($leaveRequest->status === \App\Models\LeaveRequest::STATUS_APPROVED)
                    <div class="card-footer bg-body py-3 border-top d-flex justify-content-between align-items-center">
                        <span class="text-secondary small">
                            <i class="bi bi-info-circle me-1"></i> Approved by Admin. Click below once the employee has returned to actualize the leave.
                        </span>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#actualizeModal">
                            <i class="bi bi-check-all me-1"></i> Actualize Leave (Employee Returned)
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    @if($leaveRequest->status === \App\Models\LeaveRequest::STATUS_PENDING_SUPERVISOR)
        <div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('supervisor.leave.approve', $leaveRequest->id) }}" method="POST">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="approveModalLabel">Approve Leave Application</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p>You are approving this leave request as supervisor. It will be routed to the Admin Review system for final authorization.</p>
                            <div class="mb-3">
                                <label for="supervisor_remarks" class="form-label">Supervisor Remarks (Optional)</label>
                                <textarea name="remarks" id="supervisor_remarks" class="form-control" rows="3" placeholder="Add any notes or endorsements for the admin..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-circle me-1"></i> Confirm Approval
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reject Modal -->
        <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('supervisor.leave.reject', $leaveRequest->id) }}" method="POST">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title text-danger" id="rejectModalLabel">Reject Leave Application</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p>Please specify the reason for rejecting this leave application. The employee will be notified of this reason.</p>
                            <div class="mb-3">
                                <label for="reject_remarks" class="form-label fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                                <textarea name="remarks" id="reject_remarks" class="form-control" rows="3" required placeholder="Explain why the leave request cannot be approved..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-x-circle me-1"></i> Reject Leave
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Actualize Modal -->
    @if($leaveRequest->status === \App\Models\LeaveRequest::STATUS_APPROVED)
        <div class="modal fade" id="actualizeModal" tabindex="-1" aria-labelledby="actualizeModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('supervisor.leave.actualize', $leaveRequest->id) }}" method="POST">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="actualizeModalLabel">Actualize Leave Application</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-secondary mb-3">
                                Actualizing finalizes the leave record after the employee has returned. 
                                @if($leaveRequest->leaveType?->is_paid)
                                    The specified actual days will be deducted from the employee's available leave balance.
                                @endif
                            </p>
                            <div class="mb-3">
                                <label for="actualized_days" class="form-label fw-semibold">Actual Working Days Taken <span class="text-danger">*</span></label>
                                <input type="number" step="0.5" min="0.5" max="365" name="actualized_days" id="actualized_days" class="form-control" value="{{ (float) $leaveRequest->days }}" required>
                                <small class="text-secondary">Original requested days: {{ (float) $leaveRequest->days }} days</small>
                            </div>
                            <div class="mb-3">
                                <label for="actualize_remarks" class="form-label">Notes / Remarks (Optional)</label>
                                <textarea name="remarks" id="actualize_remarks" class="form-control" rows="3" placeholder="Confirm date of return or adjustments..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check2-all me-1"></i> Finalize & Actualize
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-portal-layout>
