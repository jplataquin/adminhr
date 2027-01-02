<x-app-layout>
    <div id="payroll_list_page" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <h3 class="h5 mb-0">Payroll</h3>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createPayrollRecordModal">
                <i class="bi bi-plus-circle me-1"></i> Create Record
            </button>
        </div>

        <div class="card-body p-0">
            @if(isset($records) && $records->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4" style="width: 80px;">#</th>
                                <th>Period Covered</th>
                                <th>Employee Rate Type</th>
                                <th>Pay Type</th>
                                <th>Employment Status</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th class="text-end pe-4" style="width: 120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $record)
                                <tr>
                                    <td class="ps-4 fw-bold font-mono">{{ $record->id }}</td>
                                    <td>
                                        <div class="fw-semibold">
                                            {{ $record->date_from ? $record->date_from->format('M d, Y') : '-' }} &ndash; 
                                            {{ $record->date_to ? $record->date_to->format('M d, Y') : '-' }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-capitalize">{{ $record->employee_rate_type }}</span>
                                        @if(strtolower($record->employee_rate_type) === 'monthly' && $record->calculation_type)
                                            <div class="mt-1"><span class="badge bg-secondary-subtle text-secondary border" style="font-size: 0.72rem;">{{ $record->calculation_type }}</span></div>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $badgeClass = match($record->pay_type) {
                                                '13th Month' => 'bg-info text-dark',
                                                'Separation' => 'bg-warning text-dark',
                                                'Retirement' => 'bg-success',
                                                default      => 'bg-primary',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">{{ $record->pay_type }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $record->employment_status ?? 'All' }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $statusBadgeClass = match(strtoupper($record->status)) {
                                                'DRAFT'    => 'bg-secondary',
                                                'PENDING'  => 'bg-warning text-dark',
                                                'APPROVED' => 'bg-success',
                                                'REJECTED' => 'bg-danger',
                                                default    => 'bg-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $statusBadgeClass }} text-uppercase">{{ $record->status }}</span>
                                    </td>
                                    <td>
                                        <span class="small">{{ $record->createdBy->name ?? 'System' }}</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        @can('payroll.review')
                                            @if(strtoupper($record->status) === 'PENDING')
                                                <a href="/review/payroll/{{ $record->id }}" class="btn btn-outline-warning btn-sm me-1" title="Review Payroll">
                                                    <i class="bi bi-shield-check me-1"></i> Review
                                                </a>
                                            @endif
                                        @endcan
                                        <a href="{{ route('payroll.display', $record->id) }}" class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-eye me-1"></i> View
                                        </a>
                                        @if(strtoupper($record->status) === 'DRAFT')
                                            <button type="button" class="btn btn-outline-danger btn-sm ms-1 btn-delete-payroll" data-id="{{ $record->id }}" title="Delete Draft Record">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-4 text-center text-muted py-5">
                    <div class="py-5">
                        <i class="bi bi-cash-stack display-4 mb-3 d-block text-secondary"></i>
                        <h5 class="fw-semibold">No Payroll Records Found</h5>
                        <p class="small text-muted mb-0">The payroll module is currently empty. Click "Create Record" to start a new payroll run.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Create Payroll Record Modal -->
    <div class="modal fade" id="createPayrollRecordModal" tabindex="-1" aria-labelledby="createPayrollRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createPayrollRecordModalLabel">Create Payroll Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="createPayrollRecordForm">
                        <div class="mb-3">
                            <label for="date_from" class="form-label">Period Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="date_from" name="date_from" required>
                        </div>
                        <div class="mb-3">
                            <label for="date_to" class="form-label">Period End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="date_to" name="date_to" required>
                        </div>
                        <div class="mb-3">
                            <label for="employee_rate_type" class="form-label">Employee Rate Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="employee_rate_type" name="employee_rate_type" required>
                                <option value="daily">Daily</option>
                                <option value="monthly" selected>Monthly</option>
                            </select>
                        </div>
                        <div class="mb-3" id="calculation_type_container">
                            <label for="calculation_type" class="form-label">Calculation Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="calculation_type" name="calculation_type">
                                @foreach($calculation_type_options as $val => $text)
                                    <option value="{{ $val }}" @if($val === 'Bimonthly') selected @endif>{{ $text }}</option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">Bimonthly (half rate), Monthly (full rate), or Pro Rata (daily rate &times; working days).</div>
                        </div>
                        <div class="mb-3">
                            <label for="pay_type" class="form-label">Pay Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="pay_type" name="pay_type" required>
                                @foreach($pay_type_options as $val => $text)
                                    <option value="{{ $val }}" @if($val === 'Regular') selected @endif>{{ $text }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="employment_status" class="form-label">Employment Status <span class="text-muted small">(Optional)</span></label>
                            <select class="form-select" id="employment_status" name="employment_status">
                                <option value="">-- All Employment Statuses (Optional) --</option>
                                @foreach($employment_status_options as $val => $text)
                                    <option value="{{ $val }}">{{ $text }}</option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">Leave empty to include all eligible employees, or filter by specific status.</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" id="submitCreateRecordBtn">
                        <i class="bi bi-check-circle me-1"></i> Create Record
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script type="module">
        const submitBtn = document.getElementById('submitCreateRecordBtn');
        const dateFromInput = document.getElementById('date_from');
        const dateToInput = document.getElementById('date_to');
        const rateTypeInput = document.getElementById('employee_rate_type');
        const calculationTypeContainer = document.getElementById('calculation_type_container');
        const calculationTypeInput = document.getElementById('calculation_type');
        const payTypeInput = document.getElementById('pay_type');
        const employmentStatusInput = document.getElementById('employment_status');

        function toggleCalcType() {
            if (rateTypeInput && calculationTypeContainer) {
                if (rateTypeInput.value === 'monthly') {
                    calculationTypeContainer.style.display = 'block';
                } else {
                    calculationTypeContainer.style.display = 'none';
                }
            }
        }

        if (rateTypeInput) {
            rateTypeInput.addEventListener('change', toggleCalcType);
            toggleCalcType();
        }

        if (submitBtn) {
            submitBtn.addEventListener('click', () => {
                if (!dateFromInput.value || !dateToInput.value) {
                    if (window.$ui && window.$ui.alert) {
                        window.$ui.alert('Please specify both start and end dates.');
                    } else {
                        alert('Please specify both start and end dates.');
                    }
                    return;
                }

                if (window.$ui && window.$ui.blockUI) {
                    window.$ui.blockUI();
                }

                const payload = {
                    date_from: dateFromInput.value,
                    date_to: dateToInput.value,
                    employee_rate_type: rateTypeInput.value,
                    rate_type: rateTypeInput.value,
                    calculation_type: rateTypeInput.value === 'monthly' ? calculationTypeInput.value : null,
                    pay_type: payTypeInput.value,
                    employment_status: employmentStatusInput.value || null
                };

                const postFn = window.$_POST || function(url, data) {
                    return fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify(data)
                    }).then(res => res.json());
                };

                postFn('/api/payroll/create', payload)
                    .then(reply => {
                        if (window.$ui && window.$ui.unblockUI) {
                            window.$ui.unblockUI();
                        }
                        if (reply.status <= 0) {
                            if (window.$ui && window.$ui.showError) {
                                window.$ui.showError(reply);
                            } else {
                                alert(reply.message || 'Error creating payroll record');
                            }
                            return;
                        }

                        window.location.reload();
                    })
                    .catch(err => {
                        if (window.$ui && window.$ui.unblockUI) {
                            window.$ui.unblockUI();
                        }
                        alert('An unexpected error occurred.');
                    });
            });
        }

        document.querySelectorAll('.btn-delete-payroll').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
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

                    postFn('/api/payroll/delete', { id: parseInt(id) })
                        .then(reply => {
                            if (window.$ui && window.$ui.unblockUI) {
                                window.$ui.unblockUI();
                            }
                            if (reply.status <= 0) {
                                if (window.$ui && window.$ui.showError) {
                                    window.$ui.showError(reply);
                                } else {
                                    alert(reply.message || 'Error deleting payroll record');
                                }
                                return;
                            }
                            window.location.reload();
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
        });
    </script>
</x-app-layout>
