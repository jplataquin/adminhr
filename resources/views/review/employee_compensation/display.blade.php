<x-app-layout>
    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <h3 class="h5 mb-0">Review Compensation Package #{{ $compensation->id }}</h3>
                @php
                    $statusClass = match($compensation->status) {
                        'ACTV' => 'bg-success',
                        'REJC' => 'bg-danger',
                        'INAC' => 'bg-secondary',
                        default => 'bg-warning text-dark',
                    };
                @endphp
                <span class="badge {{ $statusClass }} fs-6">{{ $compensation->status }}</span>
            </div>
            <a href="/review/employee-compensations" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Review List
            </a>
        </div>

        <div class="card-body p-4">
            <!-- Employee Info Banner -->
            <div class="p-3 bg-body-tertiary rounded border mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Employee</div>
                    <div class="fw-bold fs-5">
                        {{ $compensation->employee ? $compensation->employee->firstname . ' ' . $compensation->employee->lastname : 'Employee #' . $compensation->employee_id }}
                    </div>
                    @if($compensation->employee && $compensation->employee->position)
                        <div class="text-muted small">{{ $compensation->employee->position->name }}</div>
                    @endif
                </div>
                <div>
                    @if($compensation->employee)
                        <a href="/employee/{{ $compensation->employee->id }}" class="btn btn-outline-primary btn-sm" target="_blank">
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
                        <div class="fw-semibold">{{ $compensation->creator ? $compensation->creator->name : 'System' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">Submitted At</div>
                        <div>{{ $compensation->created_at ? $compensation->created_at->format('M d, Y h:i A') : '-' }}</div>
                    </div>
                    @if($compensation->status === 'ACTV')
                        <div class="col-md-3">
                            <div class="text-muted small">Approved By</div>
                            <div class="fw-semibold">{{ $compensation->approver ? $compensation->approver->name : '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">Approved At</div>
                            <div>{{ $compensation->approved_at ? $compensation->approved_at->format('M d, Y h:i A') : '-' }}</div>
                        </div>
                    @elseif($compensation->status === 'REJC')
                        <div class="col-md-3">
                            <div class="text-muted small">Rejected By</div>
                            <div class="fw-semibold">{{ $compensation->rejecter ? $compensation->rejecter->name : '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">Rejected At</div>
                            <div>{{ $compensation->rejected_at ? $compensation->rejected_at->format('M d, Y h:i A') : '-' }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Details Section -->
            <div class="card border mb-4">
                <div class="card-header py-3">
                    <h5 class="card-title mb-0 h6">Package Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Rate Type</label>
                            <div><span class="badge bg-info text-dark fs-6">{{ $compensation->type }}</span></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Basic Salary / Rate</label>
                            <div class="fs-5 fw-bold text-primary">₱ {{ number_format($compensation->basic, 2) }}</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Basic Remarks</label>
                            <div class="p-3 bg-body-tertiary rounded border {{ empty(trim($compensation->basic_notes ?? '')) ? 'text-muted' : '' }}">
                                {{ !empty(trim($compensation->basic_notes ?? '')) ? $compensation->basic_notes : '-' }}
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Allowance</label>
                            <div class="fs-5 fw-bold">
                                {{ $compensation->allowance !== null ? '₱ ' . number_format($compensation->allowance, 2) : 'None' }}
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Allowance Remarks</label>
                            <div class="p-3 bg-body-tertiary rounded border {{ empty(trim($compensation->allowance_notes ?? '')) ? 'text-muted' : '' }}">
                                {{ !empty(trim($compensation->allowance_notes ?? '')) ? $compensation->allowance_notes : '-' }}
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Total Compensation (Basic + Allowance)</label>
                            <div class="fs-5 fw-bold text-success">
                                ₱ {{ number_format($compensation->total_compensation, 2) }}
                            </div>
                            <div class="text-muted small mt-1">
                                <span class="fw-semibold">Total:</span> Basic + Allowance
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Overtime (OT)</label>
                            <div>
                                @if($compensation->overtime)
                                    <span class="badge bg-success fs-6"><i class="bi bi-check-circle me-1"></i> Eligible (Yes)</span>
                                @else
                                    <span class="badge bg-secondary fs-6"><i class="bi bi-x-circle me-1"></i> Exempt (No)</span>
                                @endif
                            </div>
                        </div>

                        <!-- Benefits & Deductions Checkboxes Display -->
                        <div class="col-12">
                            <label class="form-label small text-muted mb-2">Statutory & Internal Deductions</label>
                            <div class="d-flex flex-wrap gap-2">
                                @if($compensation->deductionTypes && $compensation->deductionTypes->count() > 0)
                                    @foreach($compensation->deductionTypes as $dt)
                                        <span class="badge bg-primary p-2">
                                            <i class="bi bi-check-circle me-1"></i> {{ $dt->name }}
                                        </span>
                                    @endforeach
                                @else
                                    <span class="badge {{ $compensation->overtime ? 'bg-success' : 'bg-secondary' }} p-2">
                                        <i class="bi {{ $compensation->overtime ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i> Overtime (OT)
                                    </span>
                                    <span class="badge {{ $compensation->thirteenth_month ? 'bg-success' : 'bg-secondary' }} p-2">
                                        <i class="bi {{ $compensation->thirteenth_month ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i> 13th Month Pay
                                    </span>
                                    <span class="badge {{ $compensation->sss ? 'bg-success' : 'bg-secondary' }} p-2">
                                        <i class="bi {{ $compensation->sss ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i> SSS
                                    </span>
                                    <span class="badge {{ $compensation->philhealth ? 'bg-success' : 'bg-secondary' }} p-2">
                                        <i class="bi {{ $compensation->philhealth ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i> PhilHealth
                                    </span>
                                    <span class="badge {{ $compensation->pagibig ? 'bg-success' : 'bg-secondary' }} p-2">
                                        <i class="bi {{ $compensation->pagibig ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i> Pag-IBIG
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Overall Remarks / Package Notes</label>
                            <div class="p-3 bg-body-tertiary rounded border {{ empty(trim($compensation->package_notes ?? '')) ? 'text-muted' : '' }}">
                                {{ !empty(trim($compensation->package_notes ?? '')) ? $compensation->package_notes : '-' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Review Actions Card Footer -->
            <div class="card-footer bg-body py-3 border rounded">
                <x-review-controls :record="$compensation"></x-review-controls>
            </div>
        </div>
    </div>

    <script type="module">
        const recordId = {{ $compensation->id }};

        controls.onApproveClick = () => {
            $ui.confirm('Are you sure you want to approve this compensation package? It will become the active compensation and deactivate any previously active package.').then(result => {
                if (!result.isConfirmed) {
                    return;
                }

                $_POST('/api/review/employee-compensation/approve', {
                    id: recordId
                }).then(reply => {
                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return;
                    }
                    $ui.alert(reply.message || 'Compensation approved successfully.').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    $ui.alert('An error occurred during approval.', { type: 'error' });
                });
            });
        };

        controls.onRejectClick = () => {
            $ui.confirm('Are you sure you want to reject this compensation package?').then(result => {
                if (!result.isConfirmed) {
                    return;
                }

                $_POST('/api/review/employee-compensation/reject', {
                    id: recordId
                }).then(reply => {
                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return;
                    }
                    $ui.alert(reply.message || 'Compensation rejected successfully.').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    $ui.alert('An error occurred during rejection.', { type: 'error' });
                });
            });
        };

        controls.onCancelClick = () => {
            $url('/review/employee-compensations');
        };
    </script>
</x-app-layout>
