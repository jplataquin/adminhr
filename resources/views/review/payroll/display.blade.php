<x-app-layout>
    <div id="payroll_review_display" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <a href="/review/payrolls" class="btn btn-outline-secondary btn-sm me-2">
                    <i class="bi bi-arrow-left"></i> Back to Review List
                </a>
                <span class="h5 mb-0 align-middle">Review Payroll Record #{{ $record->id }} ({{ $record->pay_type }})</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('payroll.display', $record->id) }}" class="btn btn-outline-primary btn-sm" target="_blank">
                    <i class="bi bi-table me-1"></i> Full Payroll Sheet
                </a>
                <a href="{{ route('payroll.print', $record->id) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                    <i class="bi bi-printer me-1"></i> Print Preview
                </a>
                @if(strtoupper($record->status) === 'APPROVED')
                    <a href="{{ route('payroll.payslips.print', $record->id) }}" class="btn btn-outline-primary btn-sm" target="_blank">
                        <i class="bi bi-grid me-1"></i> Print Payslips (2x2)
                    </a>
                @endif
                @php
                    $statusBadgeClass = match(strtoupper($record->status)) {
                        'DRAFT'    => 'bg-secondary',
                        'PENDING'  => 'bg-warning text-dark',
                        'APPROVED' => 'bg-success',
                        'REJECTED' => 'bg-danger',
                        default    => 'bg-secondary',
                    };
                @endphp
                <span class="badge {{ $statusBadgeClass }} text-uppercase fs-6">{{ $record->status }}</span>
            </div>
        </div>

        @include('payroll.display.partials.record-info')
    </div>

    @include('payroll.display.partials.employees-or-entries')

    <!-- Review Actions Card -->
    <div class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3">
            <h6 class="mb-0 fw-bold"><i class="bi bi-shield-check me-2"></i>Review Actions</h6>
        </div>
        <div class="card-body p-3">
            <x-review-controls :record="$record"></x-review-controls>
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
