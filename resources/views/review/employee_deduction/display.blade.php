<x-app-layout>
    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <h3 class="h5 mb-0">Review Pending Deductions for {{ $employee->firstname }} {{ $employee->lastname }}</h3>
                <span class="badge bg-warning text-dark fs-6">{{ $pendingDeductions->count() }} Pending</span>
            </div>
            <a href="/review/employee-deductions" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Review List
            </a>
        </div>

        <div class="card-body p-4">
            <!-- Employee Info Banner -->
            <div class="p-3 bg-body-tertiary rounded border mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <div class="text-muted small">Employee</div>
                    <div class="fw-bold fs-5">
                        {{ $employee->firstname }} {{ $employee->lastname }}
                        <span class="badge bg-secondary-subtle text-secondary small ms-1">#{{ $employee->id }}</span>
                    </div>
                    <div class="text-muted small">
                        {{ $employee->position?->name ?? 'No Position' }} 
                        @if($employee->department)
                            &bull; {{ $employee->department->name }} ({{ $employee->department->division?->name ?? 'No Division' }})
                        @endif
                    </div>
                </div>
                <div>
                    <a href="/employee/{{ $employee->id }}" class="btn btn-outline-primary btn-sm" target="_blank">
                        <i class="bi bi-person-badge me-1"></i> View Full Employee Record
                    </a>
                </div>
            </div>

            <!-- Deductions List -->
            <div class="card border mb-4">
                <div class="card-header py-3 bg-body-tertiary d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 h6">Pending Deductions ({{ $pendingDeductions->count() }})</h5>
                    <div class="text-muted small">All pending deductions below will be processed together.</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Deduction Type</th>
                                <th class="text-end">EE Share</th>
                                <th class="text-end">ER Share</th>
                                <th class="text-end">Total Amount</th>
                                <th>Description / Notes</th>
                                <th>Submitted By</th>
                                <th>Date Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pendingDeductions as $index => $deduction)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <span class="badge bg-info text-dark fs-6">{{ $deduction->type }}</span>
                                    </td>
                                    <td class="text-end font-mono text-danger fw-semibold">
                                        @if($deduction->auto_calculate_employee_share)
                                            <span class="badge bg-secondary me-1 small" title="Auto calculated in payroll">Auto</span>
                                        @endif
                                        ₱ {{ number_format($deduction->amount_employee, 2) }}
                                    </td>
                                    <td class="text-end font-mono text-primary fw-semibold">
                                        @if($deduction->auto_calculate_employer_share)
                                            <span class="badge bg-secondary me-1 small" title="Auto calculated in payroll">Auto</span>
                                        @endif
                                        ₱ {{ number_format($deduction->amount_employer, 2) }}
                                    </td>
                                    <td class="text-end font-mono fw-bold">
                                        ₱ {{ number_format($deduction->total_amount, 2) }}
                                    </td>
                                    <td class="small text-muted">
                                        {{ $deduction->description ?: '-' }}
                                    </td>
                                    <td>
                                        <div class="small fw-semibold">{{ $deduction->creator?->name ?? 'System' }}</div>
                                    </td>
                                    <td class="text-muted small">
                                        {{ $deduction->created_at ? $deduction->created_at->format('M d, Y h:i A') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No pending deductions for this employee.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($pendingDeductions->isNotEmpty())
                            <tfoot class="table-group-divider fw-bold bg-body-tertiary">
                                <tr>
                                    <td colspan="2" class="text-uppercase small text-muted">Total Pending</td>
                                    <td class="text-end font-mono text-danger">₱ {{ number_format($pendingDeductions->sum('amount_employee'), 2) }}</td>
                                    <td class="text-end font-mono text-primary">₱ {{ number_format($pendingDeductions->sum('amount_employer'), 2) }}</td>
                                    <td class="text-end font-mono">₱ {{ number_format($pendingDeductions->sum(fn($d) => $d->total_amount), 2) }}</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <!-- Review Actions (Only when pending items exist) -->
            @if($pendingDeductions->isNotEmpty())
                <div class="card border border-warning shadow-sm">
                    <div class="card-header py-3 bg-body-tertiary">
                        <h5 class="card-title mb-0 h6 text-warning-emphasis">Batch Review Action for Employee</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-4">
                            Approving will activate all <strong>{{ $pendingDeductions->count() }}</strong> pending deduction(s) listed above for {{ $employee->firstname }} {{ $employee->lastname }}. If any deduction is for a type that already has an active record, it will supersede and deactivate the previous record automatically.
                        </p>

                        <div class="d-flex gap-3">
                            <button type="button" class="btn btn-success px-4" id="btn-approve-all">
                                <i class="bi bi-check-circle me-1"></i> Approve All Deductions
                            </button>
                            <button type="button" class="btn btn-danger px-4" id="btn-reject-all">
                                <i class="bi bi-x-circle me-1"></i> Reject All Deductions
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($pendingDeductions->isNotEmpty())
        <script type="module">
            const employeeId = {{ $employee->id }};
            const btnApproveAll = document.getElementById('btn-approve-all');
            const btnRejectAll = document.getElementById('btn-reject-all');

            function setBusy(busy) {
                btnApproveAll.disabled = busy;
                btnRejectAll.disabled = busy;
            }

            btnApproveAll.addEventListener('click', () => {
                $ui.confirm('Are you sure you want to approve and activate all pending deductions for this employee?', 'Approve All Deductions').then(confirmed => {
                    if (!confirmed) return;

                    setBusy(true);
                    $_POST('/api/review/employee-deduction/approve', { employee_id: employeeId }).then(reply => {
                        setBusy(false);
                        if (reply.status <= 0) {
                            $ui.showError(reply);
                            return;
                        }

                        $ui.alert(reply.message || 'Deductions approved successfully.', 'Success').then(() => {
                            $url('/review/employee-deductions');
                        });
                    }).catch(err => {
                        setBusy(false);
                        $ui.showError(err);
                    });
                });
            });

            btnRejectAll.addEventListener('click', () => {
                $ui.confirm('Are you sure you want to reject all pending deductions for this employee?', 'Reject All Deductions').then(confirmed => {
                    if (!confirmed) return;

                    setBusy(true);
                    $_POST('/api/review/employee-deduction/reject', { employee_id: employeeId }).then(reply => {
                        setBusy(false);
                        if (reply.status <= 0) {
                            $ui.showError(reply);
                            return;
                        }

                        $ui.alert(reply.message || 'Deductions rejected successfully.', 'Rejected').then(() => {
                            $url('/review/employee-deductions');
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
