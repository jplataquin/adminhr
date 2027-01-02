<x-app-layout>
    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <h3 class="h5 mb-0">Review Leave Request #{{ $leaveRequest->id }}</h3>
                <span class="badge {{ $leaveRequest->status_badge_class }} fs-6">{{ $leaveRequest->status_label }}</span>
            </div>
            <a href="/review/leave-requests" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Review List
            </a>
        </div>

        <div class="card-body p-4">
            <!-- Employee Info Banner -->
            <div class="p-3 bg-body-tertiary rounded border mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Applicant</div>
                    <div class="fw-bold fs-5">
                        {{ $leaveRequest->employee ? $leaveRequest->employee->full_name : 'Employee #' . $leaveRequest->employee_id }}
                    </div>
                    @if($leaveRequest->employee && $leaveRequest->employee->position)
                        <div class="text-muted small">
                            {{ $leaveRequest->employee->position->name }} &bull; {{ $leaveRequest->employee->department?->name ?? 'General' }}
                        </div>
                    @endif
                </div>
                <div class="text-end">
                    <span class="text-muted small d-block">Available Leave Balance</span>
                    <span class="fw-bold fs-5 text-primary">{{ $leaveRequest->employee?->yearly_leave_credits_formatted ?? '0' }} days</span>
                </div>
            </div>

            <!-- Leave Request Details -->
            <div class="card border mb-4">
                <div class="card-header bg-body py-3">
                    <h6 class="mb-0 fw-bold">Leave Details</h6>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="text-muted small">Leave Type</div>
                            <div class="fw-semibold fs-6">{{ $leaveRequest->leaveType?->name }} ({{ $leaveRequest->leaveType?->code }})</div>
                            <span class="badge {{ $leaveRequest->leaveType?->is_paid ? 'bg-success' : 'bg-secondary' }} mt-1">
                                {{ $leaveRequest->leaveType?->is_paid ? 'Paid Leave' : 'Unpaid Leave' }}
                            </span>
                        </div>

                        <div class="col-md-4">
                            <div class="text-muted small">Inclusive Dates</div>
                            <div class="fw-semibold">
                                {{ $leaveRequest->start_date->format('M d, Y') }} &mdash; {{ $leaveRequest->end_date->format('M d, Y') }}
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="text-muted small">Requested Duration</div>
                            <div class="fw-bold text-primary fs-5">{{ (float) $leaveRequest->days }} days</div>
                        </div>

                        <div class="col-12">
                            <div class="text-muted small mb-1">Reason for Leave</div>
                            <div class="p-3 bg-body-tertiary rounded border">
                                {{ $leaveRequest->reason }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Workflow & Approver Metadata -->
            <div class="card border mb-4">
                <div class="card-header bg-body py-3">
                    <h6 class="mb-0 fw-bold">Workflow History & Remarks</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <span class="fw-bold d-block mb-1"><i class="bi bi-person-check me-1"></i>Supervisor Review</span>
                                <div class="small text-muted mb-2">
                                    Supervisor: {{ $leaveRequest->supervisor?->full_name ?? ($leaveRequest->employee?->effective_supervisor?->full_name ?? 'None') }}
                                </div>
                                @if($leaveRequest->supervisor_action_at)
                                    <div class="small text-muted mb-2">Reviewed on: {{ $leaveRequest->supervisor_action_at->format('M d, Y h:i A') }}</div>
                                @endif
                                <div class="p-2 bg-body-tertiary rounded border small">
                                    {{ $leaveRequest->supervisor_remarks ?: 'No remarks provided.' }}
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <span class="fw-bold d-block mb-1"><i class="bi bi-shield-check me-1"></i>Admin Review</span>
                                <div class="small text-muted mb-2">
                                    Admin: {{ $leaveRequest->admin?->name ?? '-' }}
                                </div>
                                @if($leaveRequest->admin_action_at)
                                    <div class="small text-muted mb-2">Reviewed on: {{ $leaveRequest->admin_action_at->format('M d, Y h:i A') }}</div>
                                @endif
                                <div class="p-2 bg-body-tertiary rounded border small">
                                    {{ $leaveRequest->admin_remarks ?: 'No remarks provided.' }}
                                </div>
                            </div>
                        </div>

                        @if($leaveRequest->status === \App\Models\LeaveRequest::STATUS_ACTUALIZED)
                            <div class="col-12">
                                <div class="border border-success rounded p-3 bg-body-tertiary">
                                    <span class="fw-bold d-block text-success mb-1">
                                        <i class="bi bi-check2-all me-1"></i>Actualization Details (Done)
                                    </span>
                                    <div class="small mb-2">
                                        Actualized by: {{ $leaveRequest->actualized_by_type === 'admin' ? 'Admin' : 'Supervisor' }} &bull;
                                        Date: {{ $leaveRequest->actualized_at?->format('M d, Y h:i A') }} &bull;
                                        Deducted Days: <span class="fw-bold text-success">{{ (float) $leaveRequest->actualized_days }} days</span>
                                    </div>
                                    @if($leaveRequest->actualized_remarks)
                                        <div class="p-2 bg-body rounded border small">
                                            Notes: {{ $leaveRequest->actualized_remarks }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Actions Area -->
            <div class="card-footer bg-body py-3 border rounded d-flex justify-content-between align-items-center">
                <div>
                    <a href="/review/leave-requests" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                </div>

                <div class="d-flex gap-2">
                    @if(in_array($leaveRequest->status, [\App\Models\LeaveRequest::STATUS_PENDING_ADMIN, \App\Models\LeaveRequest::STATUS_PENDING_SUPERVISOR]))
                        <button type="button" class="btn btn-danger" id="rejectBtn">
                            <i class="bi bi-x-circle me-1"></i> Reject
                        </button>
                        <button type="button" class="btn btn-success" id="approveBtn">
                            <i class="bi bi-check-circle me-1"></i> 
                            {{ $leaveRequest->status === \App\Models\LeaveRequest::STATUS_PENDING_SUPERVISOR ? 'Override & Approve' : 'Approve Leave' }}
                        </button>
                    @elseif($leaveRequest->status === \App\Models\LeaveRequest::STATUS_APPROVED)
                        <button type="button" class="btn btn-primary" id="actualizeBtn">
                            <i class="bi bi-check2-all me-1"></i> Actualize Leave (Employee Returned)
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Actualize Modal for Admin -->
    <div class="modal fade" id="adminActualizeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Actualize Leave Request #{{ $leaveRequest->id }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Actualize this leave after the employee has returned from their leave.
                        @if($leaveRequest->leaveType?->is_paid)
                            The actual days entered below will be deducted from the employee's yearly leave credits.
                        @endif
                    </p>
                    <div class="mb-3">
                        <label for="admin_actualized_days" class="form-label fw-semibold">Actual Working Days Taken <span class="text-danger">*</span></label>
                        <input type="number" step="0.5" min="0.5" max="365" id="admin_actualized_days" class="form-control" value="{{ (float) $leaveRequest->days }}">
                        <small class="text-muted">Original requested days: {{ (float) $leaveRequest->days }}</small>
                    </div>
                    <div class="mb-3">
                        <label for="admin_actualize_remarks" class="form-label">Remarks / Notes</label>
                        <textarea id="admin_actualize_remarks" class="form-control" rows="3" placeholder="Confirm date of return or adjustments..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmActualizeBtn">
                        <i class="bi bi-check-all me-1"></i> Finalize & Actualize
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script type="module">
        const recordId = {{ $leaveRequest->id }};
        const currentStatus = "{{ $leaveRequest->status }}";

        const approveBtn = document.getElementById('approveBtn');
        const rejectBtn = document.getElementById('rejectBtn');
        const actualizeBtn = document.getElementById('actualizeBtn');
        const confirmActualizeBtn = document.getElementById('confirmActualizeBtn');

        if (approveBtn) {
            approveBtn.addEventListener('click', () => {
                const isOverride = currentStatus === 'PENDING_SUPERVISOR';
                const promptMsg = isOverride
                    ? 'This request is still Pending Supervisor. Are you sure you want to OVERRIDE supervisor review and approve it directly?'
                    : 'Are you sure you want to approve this leave request?';

                $ui.confirm(promptMsg).then(result => {
                    if (!result.isConfirmed) return;

                    $_POST('/api/review/leave-request/approve', {
                        id: recordId
                    }).then(reply => {
                        if (reply.status <= 0) {
                            $ui.showError(reply);
                            return;
                        }
                        $ui.alert(reply.message || 'Leave approved successfully.').then(() => {
                            window.location.reload();
                        });
                    }).catch(err => {
                        $ui.alert('An error occurred during approval.', { type: 'error' });
                    });
                });
            });
        }

        if (rejectBtn) {
            rejectBtn.addEventListener('click', () => {
                $ui.prompt('Please provide a reason for rejecting this leave request:', 'Rejection Reason').then(result => {
                    if (!result.isConfirmed || !result.value) {
                        return;
                    }

                    $_POST('/api/review/leave-request/reject', {
                        id: recordId,
                        remarks: result.value
                    }).then(reply => {
                        if (reply.status <= 0) {
                            $ui.showError(reply);
                            return;
                        }
                        $ui.alert(reply.message || 'Leave request rejected.').then(() => {
                            window.location.reload();
                        });
                    }).catch(err => {
                        $ui.alert('An error occurred during rejection.', { type: 'error' });
                    });
                });
            });
        }

        if (actualizeBtn) {
            actualizeBtn.addEventListener('click', () => {
                const modal = new bootstrap.Modal(document.getElementById('adminActualizeModal'));
                modal.show();
            });
        }

        if (confirmActualizeBtn) {
            confirmActualizeBtn.addEventListener('click', () => {
                const days = parseFloat(document.getElementById('admin_actualized_days').value);
                const remarks = document.getElementById('admin_actualize_remarks').value.trim();

                if (isNaN(days) || days <= 0) {
                    $ui.alert('Please enter a valid number of days.', { type: 'error' });
                    return;
                }

                $_POST('/api/review/leave-request/actualize', {
                    id: recordId,
                    actualized_days: days,
                    remarks: remarks
                }).then(reply => {
                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return;
                    }
                    $ui.alert(reply.message || 'Leave successfully actualized.').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    $ui.alert('An error occurred during actualization.', { type: 'error' });
                });
            });
        }
    </script>
</x-app-layout>
