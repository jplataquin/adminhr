@php
    $snapshot = $record->registry_snapshot;
    if (is_array($snapshot) && isset($snapshot['WORKING_DAYS_PER_YEAR'])) {
        $workingDaysPerYear = $snapshot['WORKING_DAYS_PER_YEAR'];
        $nonWorkingDays = $snapshot['NON_WORKING_DAYS'] ?? ['Sunday'];
    } else {
        $workingDaysPerYear = \App\Models\SystemRegistry::get('WORKING_DAYS_PER_YEAR', 313);
        $nonWorkingDays = \App\Models\SystemRegistry::get('NON_WORKING_DAYS', ['Sunday']);
        if (is_string($nonWorkingDays)) {
            $nonWorkingDays = json_decode($nonWorkingDays, true) ?? ['Sunday'];
        }
    }
    $calculatedRegularDays = $record->calculateRegularDays();
@endphp

<div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="text-uppercase text-muted fw-bold small mb-0">Record Information</h6>
        <div class="d-flex gap-2">
            <a href="{{ route('payroll.print', $record->id) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i> Print Sheet
            </a>
            @if(strtoupper($record->status) === 'APPROVED')
                <a href="{{ route('payroll.payslips.print', $record->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-grid me-1"></i> Print Payslips (2x2)
                </a>
            @endif
            @if(!request()->routeIs('review.payroll.display'))
                @can('payroll.review')
                    <a href="/review/payroll/{{ $record->id }}" class="btn btn-outline-warning btn-sm">
                        <i class="bi bi-shield-check me-1"></i> Review
                    </a>
                @endcan
            @endif
            @if(!$hasEntries && strtoupper($record->status) === 'DRAFT')
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editPayrollRecordModal">
                    <i class="bi bi-pencil-square me-1"></i> Edit Filters
                </button>
            @endif
            @if(strtoupper($record->status) === 'DRAFT')
                <button type="button" class="btn btn-outline-danger btn-sm" id="btn-delete-payroll-record">
                    <i class="bi bi-trash me-1"></i> Delete
                </button>
            @endif
        </div>
    </div>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label text-muted small">Period Covered</label>
            <div class="fw-semibold">{{ $record->date_from->format('M d, Y') }} - {{ $record->date_to->format('M d, Y') }}</div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-muted small">Employee Rate Type</label>
            <div class="fw-semibold text-capitalize">{{ $record->employee_rate_type }}</div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-muted small">Calculation Type</label>
            <div>
                @if(strtolower($record->employee_rate_type) === 'monthly' && $record->calculation_type)
                    <span class="badge bg-secondary-subtle text-secondary border fw-semibold">{{ $record->calculation_type }}</span>
                @else
                    <span class="text-muted fw-semibold">&ndash;</span>
                @endif
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-muted small">Pay Type</label>
            <div>
                <span class="badge {{ $record->pay_type === 'Regular' ? 'bg-primary' : ($record->pay_type === '13th Month' ? 'bg-info text-dark' : 'bg-warning text-dark') }}">
                    {{ $record->pay_type }}
                </span>
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-muted small">Created By</label>
            <div class="fw-semibold">{{ $record->createdBy->name ?? 'System' }}</div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-muted small">Employment Status Filter</label>
            <div><span class="badge bg-secondary">{{ $record->employment_status ?? 'All' }}</span></div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-muted small">Working Days / Year</label>
            <div class="fw-semibold">{{ $workingDaysPerYear }}</div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-muted small">Non-Working Days</label>
            <div class="fw-semibold">{{ is_array($nonWorkingDays) ? implode(', ', $nonWorkingDays) : 'None' }}</div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-muted small text-primary fw-bold">Calculated Regular Days</label>
            <div class="fw-bold text-primary">{{ $calculatedRegularDays }} Days</div>
        </div>
        @if(strtoupper($record->status) === 'APPROVED')
            <div class="col-md-3">
                <label class="form-label text-muted small">Approved By</label>
                <div class="fw-semibold text-success">{{ $record->approvedBy?->name ?? '-' }}</div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">Approved At</label>
                <div>{{ $record->approved_at ? $record->approved_at->format('M d, Y h:i A') : '-' }}</div>
            </div>
        @elseif(strtoupper($record->status) === 'REJECTED')
            <div class="col-md-3">
                <label class="form-label text-muted small">Rejected By</label>
                <div class="fw-semibold text-danger">{{ $record->rejectedBy?->name ?? '-' }}</div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">Rejected At</label>
                <div>{{ $record->rejected_at ? $record->rejected_at->format('M d, Y h:i A') : '-' }}</div>
            </div>
        @endif
        @if(is_array($snapshot) && (!empty($snapshot['column_flags']) || !empty($snapshot['deduction_types'])))
            <div class="col-12 border-top pt-2 mt-1">
                <label class="form-label text-muted small mb-1 d-block">Snapshotted Column Deductions &amp; Flags</label>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    @php
                        $snapTypes = $record->getSnapshotDeductionTypes(onlyToggled: false) ?? collect();
                    @endphp
                    @foreach($snapTypes as $st)
                        <span class="badge {{ $st->is_toggled ? 'bg-secondary-subtle text-body border' : 'bg-body-secondary text-muted border text-decoration-line-through' }}" title="Priority: {{ $st->priority }}">
                            {{ $st->name }}
                            @if(!$st->disable_employer_share)
                                <small class="text-primary ms-1">(Dual: EE+ER)</small>
                            @else
                                <small class="text-muted ms-1">(EE Only)</small>
                            @endif
                            @if(!$st->is_toggled)
                                <small class="text-danger ms-1">(Excluded)</small>
                            @endif
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

@if(!$hasEntries && strtoupper($record->status) === 'DRAFT')
    <!-- Edit Payroll Record Modal -->
    <div class="modal fade" id="editPayrollRecordModal" tabindex="-1" aria-labelledby="editPayrollRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPayrollRecordModalLabel">
                        <i class="bi bi-pencil-square me-1 text-primary"></i> Edit Payroll Filters (#{{ $record->id }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editPayrollRecordForm">
                        <div class="mb-3">
                            <label for="edit_date_from" class="form-label">Period Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_date_from" name="date_from" value="{{ $record->date_from->format('Y-m-d') }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_date_to" class="form-label">Period End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_date_to" name="date_to" value="{{ $record->date_to->format('Y-m-d') }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_employee_rate_type" class="form-label">Employee Rate Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_employee_rate_type" name="employee_rate_type" required onchange="toggleEditCalcType()">
                                <option value="daily" {{ strtolower($record->employee_rate_type) === 'daily' ? 'selected' : '' }}>Daily</option>
                                <option value="monthly" {{ strtolower($record->employee_rate_type) === 'monthly' ? 'selected' : '' }}>Monthly</option>
                            </select>
                        </div>
                        <div class="mb-3" id="edit_calculation_type_container" style="{{ strtolower($record->employee_rate_type) === 'monthly' ? '' : 'display: none;' }}">
                            <label for="edit_calculation_type" class="form-label">Calculation Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_calculation_type" name="calculation_type">
                                @foreach(\App\Models\PayrollRecord::calculation_types() as $val => $text)
                                    <option value="{{ $val }}" {{ ($record->calculation_type ?? 'Pro Rata') === $val ? 'selected' : '' }}>{{ $text }}</option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">Bimonthly (half rate), Monthly (full rate), or Pro Rata (daily rate &times; working days).</div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_pay_type" class="form-label">Pay Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_pay_type" name="pay_type" required>
                                @foreach(\App\Models\PayrollRecord::pay_type_options() as $val => $text)
                                    <option value="{{ $val }}" {{ $record->pay_type === $val ? 'selected' : '' }}>{{ $text }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_employment_status" class="form-label">Employment Status <span class="text-muted small">(Optional)</span></label>
                            <select class="form-select" id="edit_employment_status" name="employment_status">
                                <option value="">-- All Employment Statuses (Optional) --</option>
                                @foreach(\App\Models\PayrollRecord::allowed_employment_statuses() as $val => $text)
                                    <option value="{{ $val }}" {{ $record->employment_status === $val ? 'selected' : '' }}>{{ $text }}</option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">Leave empty to include all eligible employees, or filter by specific status.</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" id="submitEditRecordBtn" onclick="submitEditPayrollRecord({{ $record->id }})">
                        <i class="bi bi-check-circle me-1"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleEditCalcType() {
            const rateType = document.getElementById('edit_employee_rate_type').value;
            const container = document.getElementById('edit_calculation_type_container');
            if (container) {
                container.style.display = rateType === 'monthly' ? 'block' : 'none';
            }
        }

        function submitEditPayrollRecord(recordId) {
            const dateFrom = document.getElementById('edit_date_from').value;
            const dateTo = document.getElementById('edit_date_to').value;
            const rateType = document.getElementById('edit_employee_rate_type').value;
            const calculationType = rateType === 'monthly' ? document.getElementById('edit_calculation_type').value : null;
            const payType = document.getElementById('edit_pay_type').value;
            const employmentStatus = document.getElementById('edit_employment_status').value;

            if (!dateFrom || !dateTo) {
                alert('Please specify both start and end dates.');
                return;
            }

            if (dateTo < dateFrom) {
                alert('End date must be after or equal to start date.');
                return;
            }

            if (window.$ui && window.$ui.blockUI) {
                window.$ui.blockUI({ message: 'Updating payroll filters...' });
            }

            const postFn = window.$_POST || function(url, data) {
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(data)
                }).then(async res => {
                    const data = await res.json();
                    if (!res.ok) {
                        return Promise.reject(data);
                    }
                    return data;
                });
            };

            postFn(`/api/payroll/${recordId}/update-filters`, {
                date_from: dateFrom,
                date_to: dateTo,
                employee_rate_type: rateType,
                rate_type: rateType,
                calculation_type: calculationType,
                pay_type: payType,
                employment_status: employmentStatus || null,
            })
            .then(reply => {
                if (window.$ui && window.$ui.unblockUI) {
                    window.$ui.unblockUI();
                }
                if (reply.status <= 0) {
                    alert(reply.message || 'Error updating payroll filters');
                    return;
                }
                sessionStorage.removeItem('payroll_state_' + recordId);
                window.location.reload();
            })
            .catch(err => {
                if (window.$ui && window.$ui.unblockUI) {
                    window.$ui.unblockUI();
                }
                let msg = err.message || 'Failed to update payroll filters.';
                if (err.data) {
                    const msgs = Object.values(err.data).flat();
                    if (msgs.length > 0) {
                        msg += "\n" + msgs.join("\n");
                    }
                }
                alert(msg);
            });
        }
    </script>
@endif

@if(strtoupper($record->status) === 'DRAFT')
    <script>
        const btnDeleteRecord = document.getElementById('btn-delete-payroll-record');
        if (btnDeleteRecord) {
            btnDeleteRecord.addEventListener('click', function() {
                const executeDelete = () => {
                    if (window.$ui && window.$ui.blockUI) {
                        window.$ui.blockUI();
                    }
                    const postFn = window.$_POST || function(url, data) {
                        return fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                            },
                            body: JSON.stringify(data)
                        }).then(res => res.json());
                    };

                    postFn('/api/payroll/delete', { id: {{ $record->id }} })
                        .then(reply => {
                            if (window.$ui && window.$ui.unblockUI) {
                                window.$ui.unblockUI();
                            }
                            if (reply.status <= 0) {
                                alert(reply.message || 'Error deleting payroll record');
                                return;
                            }
                            window.location.href = '{{ route('payroll') }}';
                        })
                        .catch(err => {
                            if (window.$ui && window.$ui.unblockUI) {
                                window.$ui.unblockUI();
                            }
                            alert('An unexpected error occurred while deleting the record.');
                        });
                };

                if (window.$ui && typeof window.$ui.confirm === 'function') {
                    window.$ui.confirm('Are you sure you want to delete this DRAFT payroll record? This action cannot be undone.', 'Delete Payroll Record').then(result => {
                        if (result) executeDelete();
                    });
                } else if (confirm('Are you sure you want to delete this DRAFT payroll record? This action cannot be undone.')) {
                    executeDelete();
                }
            });
        }
    </script>
@endif