<x-app-layout>
    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <h3 class="h5 mb-0">Review Deduction Record #{{ $deduction->id }}</h3>
                @php
                    $statusClass = match($deduction->status) {
                        'Active' => 'bg-success',
                        'Rejected' => 'bg-danger',
                        'Inactive' => 'bg-secondary',
                        default => 'bg-warning text-dark',
                    };
                @endphp
                <span class="badge {{ $statusClass }} fs-6">{{ $deduction->status }}</span>
            </div>
            <a href="/review/employee-deductions" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Review List
            </a>
        </div>

        <div class="card-body p-4">
            <!-- Employee Info Banner -->
            <div class="p-3 bg-body-tertiary rounded border mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Employee</div>
                    <div class="fw-bold fs-5">
                        {{ $deduction->employee ? $deduction->employee->firstname . ' ' . $deduction->employee->lastname : 'Employee #' . $deduction->employee_id }}
                    </div>
                    @if($deduction->employee && $deduction->employee->position)
                        <div class="text-muted small">{{ $deduction->employee->position->name }}</div>
                    @endif
                </div>
                <div>
                    @if($deduction->employee)
                        <a href="/employee/{{ $deduction->employee->id }}" class="btn btn-outline-primary btn-sm" target="_blank">
                            <i class="bi bi-person-badge me-1"></i> View Employee Record
                        </a>
                    @endif
                </div>
            </div>

            <!-- Metadata Card -->
            <div class="p-3 bg-body-tertiary rounded border mb-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="text-muted small">Submitted By</div>
                        <div class="fw-semibold">{{ $deduction->creator ? $deduction->creator->name : 'System' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">Submitted At</div>
                        <div>{{ $deduction->created_at ? $deduction->created_at->format('M d, Y h:i A') : '-' }}</div>
                    </div>
                    @if($deduction->status === 'Active')
                        <div class="col-md-3">
                            <div class="text-muted small">Approved By</div>
                            <div class="fw-semibold">{{ $deduction->approver ? $deduction->approver->name : '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">Approved At</div>
                            <div>{{ $deduction->approved_at ? $deduction->approved_at->format('M d, Y h:i A') : '-' }}</div>
                        </div>
                    @elseif($deduction->status === 'Rejected')
                        <div class="col-md-3">
                            <div class="text-muted small">Rejected By</div>
                            <div class="fw-semibold">{{ $deduction->rejecter ? $deduction->rejecter->name : '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">Rejected At</div>
                            <div>{{ $deduction->rejected_at ? $deduction->rejected_at->format('M d, Y h:i A') : '-' }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Details Section -->
            <div class="card border mb-4">
                <div class="card-header py-3">
                    <h5 class="card-title mb-0 h6">Deduction Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Deduction Type</label>
                            <div><span class="badge bg-info text-dark fs-6">{{ $deduction->type }}</span></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small text-muted mb-1">Employee (EE) Share</label>
                            <div class="fs-5 fw-bold text-danger">₱ {{ number_format($deduction->amount_employee, 2) }}</div>
                            @if($deduction->auto_calculate_employee_share)
                                <div class="text-muted small mt-1"><i class="bi bi-info-circle me-1"></i> Auto-calculated based on statutory table/formula during payroll.</div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small text-muted mb-1">Employer (ER) Share</label>
                            <div class="fs-5 fw-bold text-primary">₱ {{ number_format($deduction->amount_employer, 2) }}</div>
                            @if($deduction->auto_calculate_employer_share)
                                <div class="text-muted small mt-1"><i class="bi bi-info-circle me-1"></i> Auto-calculated based on statutory table/formula during payroll.</div>
                            @endif
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Total Amount</label>
                            <div class="fs-5 fw-bold text-success">
                                ₱ {{ number_format($deduction->total_amount, 2) }}
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Description / Notes</label>
                            <div class="p-3 bg-body-tertiary rounded border {{ empty(trim($deduction->description ?? '')) ? 'text-muted' : '' }}">
                                {{ !empty(trim($deduction->description ?? '')) ? $deduction->description : '-' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Review Actions (Only for Pending) -->
            @if($deduction->status === 'Pending')
                <div class="card border border-warning shadow-sm">
                    <div class="card-header py-3 bg-body-tertiary">
                        <h5 class="card-title mb-0 h6 text-warning-emphasis">Review Action</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-4">
                            Review the deduction details above. Approving will activate this deduction for the employee, applying it to subsequent payroll calculations. Rejecting will prevent it from taking effect.
                        </p>

                        <div class="d-flex gap-3">
                            <button type="button" class="btn btn-success px-4" id="btn-approve">
                                <i class="bi bi-check-circle me-1"></i> Approve Deduction
                            </button>
                            <button type="button" class="btn btn-danger px-4" id="btn-reject">
                                <i class="bi bi-x-circle me-1"></i> Reject Deduction
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($deduction->status === 'Pending')
        <script type="module">
            const deductionId = {{ $deduction->id }};
            const btnApprove = document.getElementById('btn-approve');
            const btnReject = document.getElementById('btn-reject');

            function setBusy(busy) {
                btnApprove.disabled = busy;
                btnReject.disabled = busy;
            }

            btnApprove.addEventListener('click', () => {
                $ui.confirm('Are you sure you want to approve and activate this deduction?', 'Approve Deduction').then(confirmed => {
                    if (!confirmed) return;

                    setBusy(true);
                    $_POST('/api/review/employee-deduction/approve', { id: deductionId }).then(reply => {
                        setBusy(false);
                        if (reply.status <= 0) {
                            $ui.showError(reply);
                            return;
                        }

                        $ui.alert('Deduction approved successfully.', 'Success').then(() => {
                            window.location.reload();
                        });
                    }).catch(err => {
                        setBusy(false);
                        $ui.showError(err);
                    });
                });
            });

            btnReject.addEventListener('click', () => {
                $ui.confirm('Are you sure you want to reject this deduction?', 'Reject Deduction').then(confirmed => {
                    if (!confirmed) return;

                    setBusy(true);
                    $_POST('/api/review/employee-deduction/reject', { id: deductionId }).then(reply => {
                        setBusy(false);
                        if (reply.status <= 0) {
                            $ui.showError(reply);
                            return;
                        }

                        $ui.alert('Deduction rejected successfully.', 'Rejected').then(() => {
                            window.location.reload();
                        });
                    }).catch(err => {
                        setBusy(false);
                        $ui.showError(err);
                    });
                });
            });
        </script>
    @endif
</x-app-layout>
