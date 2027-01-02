<x-app-layout>
    @php
        $statusClass = match(strtoupper($record->status)) {
            'APPROVED' => 'bg-success',
            'REJECTED' => 'bg-danger',
            'DRAFT'    => 'bg-secondary',
            default    => 'bg-warning text-dark',
        };

        $totalGross = (float) $record->entries->sum(fn ($e) => $e->gross_pay);
        $totalBasic = (float) $record->entries->sum('net_basic');
        $totalOvertime = (float) $record->entries->sum('net_overtime');
        $totalAllowance = (float) $record->entries->sum('net_allowance');
        $totalDeductions = (float) $record->entries->sum(fn ($e) => $e->total_employee_deductions);
        $totalNetPay = (float) $record->entries->sum(fn ($e) => $e->net_pay);
        $isMonthly = strtolower($record->employee_rate_type ?: $record->rate_type) === 'monthly';
    @endphp

    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h3 class="h5 mb-0">Review Payroll Record #{{ $record->id }}</h3>
                <span class="badge {{ $statusClass }} fs-6">{{ $record->status }}</span>
                <span class="badge bg-primary-subtle text-primary border border-primary fs-6">{{ $record->pay_type }}</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('payroll.display', $record->id) }}" class="btn btn-outline-primary btn-sm" target="_blank">
                    <i class="bi bi-table me-1"></i> Full Payroll Sheet
                </a>
                <a href="{{ route('payroll.print', $record->id) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                    <i class="bi bi-printer me-1"></i> Print Preview
                </a>
                <a href="/review/payrolls" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Review List
                </a>
            </div>
        </div>

        <div class="card-body p-4">
            <!-- Metadata Details -->
            <div class="p-3 bg-body-tertiary rounded border mb-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="text-muted small">Payroll Period</div>
                        <div class="fw-semibold">
                            {{ $record->date_from ? $record->date_from->format('M d, Y') : '-' }} &mdash; {{ $record->date_to ? $record->date_to->format('M d, Y') : '-' }}
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-muted small">Rate Type</div>
                        <div class="fw-semibold">{{ ucfirst($record->employee_rate_type ?: $record->rate_type) }}</div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-muted small">Calculation Type</div>
                        <div class="fw-semibold">{{ $record->calculation_type ?: 'Standard' }}</div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-muted small">Employment Status</div>
                        <div><span class="badge bg-secondary">{{ $record->employment_status ?: 'All Statuses' }}</span></div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">Total Employees</div>
                        <div class="fw-bold fs-5 text-primary">{{ $record->entries->count() }} employees</div>
                    </div>

                    <div class="col-md-3">
                        <div class="text-muted small">Submitted By</div>
                        <div class="fw-semibold">{{ $record->createdBy ? $record->createdBy->name : 'System' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">Submitted At</div>
                        <div>{{ $record->created_at ? $record->created_at->format('M d, Y h:i A') : '-' }}</div>
                    </div>

                    @if(strtoupper($record->status) === 'APPROVED')
                        <div class="col-md-3">
                            <div class="text-muted small">Approved By</div>
                            <div class="fw-semibold text-success">{{ $record->approvedBy ? $record->approvedBy->name : '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">Approved At</div>
                            <div>{{ $record->approved_at ? $record->approved_at->format('M d, Y h:i A') : '-' }}</div>
                        </div>
                    @elseif(strtoupper($record->status) === 'REJECTED')
                        <div class="col-md-3">
                            <div class="text-muted small">Rejected By</div>
                            <div class="fw-semibold text-danger">{{ $record->rejectedBy ? $record->rejectedBy->name : '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">Rejected At</div>
                            <div>{{ $record->rejected_at ? $record->rejected_at->format('M d, Y h:i A') : '-' }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Financial Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="p-3 bg-body-tertiary rounded border text-center">
                        <div class="text-muted small">Total Basic Pay</div>
                        <div class="fs-5 fw-bold font-mono">₱ {{ number_format($totalBasic, 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 bg-body-tertiary rounded border text-center">
                        <div class="text-muted small">Total Gross Pay</div>
                        <div class="fs-5 fw-bold font-mono text-primary">₱ {{ number_format($totalGross, 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 bg-body-tertiary rounded border text-center">
                        <div class="text-muted small">Total Deductions</div>
                        <div class="fs-5 fw-bold font-mono text-danger">₱ {{ number_format($totalDeductions, 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 bg-body-tertiary rounded border text-center">
                        <div class="text-muted small">Total Net Pay</div>
                        <div class="fs-5 fw-bold font-mono text-success">₱ {{ number_format($totalNetPay, 2) }}</div>
                    </div>
                </div>
            </div>

            <!-- Generated Entries Breakdown -->
            <div class="card border mb-4">
                <div class="card-header py-3 bg-body-tertiary d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 h6">Generated Payroll Entries ({{ $record->entries->count() }})</h5>
                    <div class="text-muted small">Individual compensation and deductions breakdown per employee.</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 text-nowrap" id="review-payroll-entries-table" style="width: max-content; min-width: 100%;">
                        <thead class="table-dark text-nowrap">
                            <tr>
                                <th>#</th>
                                <th>Employee Name</th>
                                <th>Position</th>
                                <th>Department</th>
                                <th class="text-center">{{ $isMonthly ? 'Days Absent' : 'Days Worked' }}</th>
                                <th class="text-end">Net Basic</th>
                                <th class="text-end">Overtime</th>
                                <th class="text-end">Allowance</th>
                                <th class="text-end">Gross Pay</th>
                                <th class="text-end">Deductions</th>
                                <th class="text-end">Net Pay</th>
                            </tr>
                        </thead>
                        <tbody class="text-nowrap">
                            @forelse($record->entries as $index => $entry)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        @if($entry->employee)
                                            <a href="/employee/{{ $entry->employee->id }}" class="text-decoration-none fw-semibold" target="_blank">
                                                {{ $entry->employee->firstname }} {{ $entry->employee->lastname }}
                                            </a>
                                            <span class="badge bg-secondary-subtle text-secondary small ms-1">#{{ $entry->employee->id }}</span>
                                        @else
                                            <span class="text-muted">Employee #{{ $entry->employee_id }}</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $entry->employee?->position?->name ?? '-' }}</td>
                                    <td class="small">{{ $entry->employee?->department?->name ?? '-' }}</td>
                                    <td class="text-center font-mono">{{ number_format($entry->days, 1) }}</td>
                                    <td class="text-end font-mono">₱ {{ number_format($entry->net_basic, 2) }}</td>
                                    <td class="text-end font-mono">₱ {{ number_format($entry->net_overtime, 2) }}</td>
                                    <td class="text-end font-mono">₱ {{ number_format($entry->net_allowance, 2) }}</td>
                                    <td class="text-end font-mono fw-bold text-primary">₱ {{ number_format($entry->gross_pay, 2) }}</td>
                                    <td class="text-end font-mono text-danger">₱ {{ number_format($entry->total_employee_deductions, 2) }}</td>
                                    <td class="text-end font-mono fw-bold text-success">₱ {{ number_format($entry->net_pay, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">No payroll entries generated for this record.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($record->entries->isNotEmpty())
                            <tfoot class="table-group-divider fw-bold bg-body-tertiary text-nowrap">
                                <tr>
                                    <td colspan="5" class="text-uppercase small text-muted">Grand Total</td>
                                    <td class="text-end font-mono">₱ {{ number_format($totalBasic, 2) }}</td>
                                    <td class="text-end font-mono">₱ {{ number_format($totalOvertime, 2) }}</td>
                                    <td class="text-end font-mono">₱ {{ number_format($totalAllowance, 2) }}</td>
                                    <td class="text-end font-mono text-primary">₱ {{ number_format($totalGross, 2) }}</td>
                                    <td class="text-end font-mono text-danger">₱ {{ number_format($totalDeductions, 2) }}</td>
                                    <td class="text-end font-mono text-success">₱ {{ number_format($totalNetPay, 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <!-- Review Actions Card Footer -->
            <div class="card-footer bg-body py-3 border rounded">
                <x-review-controls :record="$record"></x-review-controls>
            </div>
        </div>
    </div>

    <script type="module">
        const recordId = {{ $record->id }};

        controls.onApproveClick = () => {
            $ui.confirm('Are you sure you want to approve and finalize this payroll record? Once approved, payslips will become accessible to employees.', 'Approve Payroll').then(result => {
                if (!result.isConfirmed) {
                    return;
                }

                $_POST('/api/review/payroll/approve', {
                    id: recordId
                }).then(reply => {
                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return;
                    }
                    $ui.alert(reply.message || 'Payroll record approved successfully.', 'Success').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    $ui.showError(err);
                });
            });
        };

        controls.onRejectClick = () => {
            $ui.confirm('Are you sure you want to reject this payroll record?', 'Reject Payroll').then(result => {
                if (!result.isConfirmed) {
                    return;
                }

                $_POST('/api/review/payroll/reject', {
                    id: recordId
                }).then(reply => {
                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return;
                    }
                    $ui.alert(reply.message || 'Payroll record rejected.', 'Rejected').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    $ui.showError(err);
                });
            });
        };

        controls.onRevertClick = () => {
            $ui.confirm('Are you sure you want to revert this payroll record back to Pending review?', 'Revert Payroll').then(result => {
                if (!result.isConfirmed) {
                    return;
                }

                $_POST('/api/review/payroll/revert', {
                    id: recordId
                }).then(reply => {
                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return;
                    }
                    $ui.alert(reply.message || 'Payroll record reverted to Pending status.', 'Reverted').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    $ui.showError(err);
                });
            });
        };

        controls.onCancelClick = () => {
            $url('/review/payrolls');
        };
    </script>
</x-app-layout>
