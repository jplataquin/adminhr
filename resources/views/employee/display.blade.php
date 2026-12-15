<x-app-layout>
    <div id="employee_record_display" class="card shadow-sm border-0 m-4">

        <div class="card-header bg-body py-3">
            <h3 class="h5 mb-0">
                Employee Record
            </h3>
        </div>

        <div class="card-header bg-body border-top-0 p-0">
            <x-tab-controls tab_scope=".tabs">
                <ul class="nav nav-tabs px-3 border-bottom-0">
                    <li class="nav-item">
                        <c-tab default target="#employee_data_display_view" class="nav-link active">Data</c-tab>
                    </li>
                    <li class="nav-item">
                        <c-tab target="#employee_compensation_display_view" class="nav-link">Compensation</c-tab>
                    </li>
                    <li class="nav-item">
                        <c-tab target="#employee_ledgers_display_view" class="nav-link">
                            Ledgers
                            @if(isset($ledgers) && $ledgers->count() > 0)
                                <span class="badge bg-secondary ms-1">{{ $ledgers->count() }}</span>
                            @endif
                        </c-tab>
                    </li>
                    <li class="nav-item">
                        <c-tab target="#employee_options_display_view" class="nav-link">Options</c-tab>
                    </li>
                </ul>
            </x-tab-controls>
        </div>

        <div class="tabs" id="employee_data_display_view">
            {!! $employee_data_display_view !!}
        </div>

        <div class="tabs d-none p-4" id="employee_compensation_display_view">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="mb-1">Compensation Packages</h5>
                    <div class="text-muted small">Manage current and historical compensation records.</div>
                </div>
                <button type="button" class="btn btn-primary btn-sm" id="create_compensation_btn" data-bs-toggle="modal" data-bs-target="#createCompensationModal">
                    <i class="bi bi-plus-circle me-1"></i> Create New Compensation
                </button>
            </div>

            @if(isset($compensations) && $compensations->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="employee-compensations-table">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Type</th>
                                <th class="text-end">Basic</th>
                                <th class="text-end">Allowance</th>
                                <th class="text-center">Benefits</th>
                                <th>Status</th>
                                <th>Submitted By</th>
                                <th>Date</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($compensations as $comp)
                                @php
                                    $statusBadgeClass = match($comp->status) {
                                        'ACTV' => 'bg-success',
                                        'PEND' => 'bg-warning text-dark',
                                        'REJC' => 'bg-danger',
                                        default => 'bg-secondary',
                                    };

                                    $benefits = [];
                                    if ($comp->overtime) $benefits[] = 'OT';
                                    if ($comp->thirteenth_month) $benefits[] = '13th';
                                    if ($comp->sss) $benefits[] = 'SSS';
                                    if ($comp->philhealth) $benefits[] = 'PH';
                                    if ($comp->pagibig) $benefits[] = 'HDMF';
                                @endphp
                                <tr>
                                    <td>{{ $comp->id }}</td>
                                    <td><span class="badge bg-info text-dark">{{ $comp->type }}</span></td>
                                    <td class="text-end fw-semibold text-primary">₱ {{ number_format($comp->basic, 2) }}</td>
                                    <td class="text-end">{{ $comp->allowance !== null ? '₱ ' . number_format($comp->allowance, 2) : '-' }}</td>
                                    <td class="text-center"><span class="small text-muted">{{ implode(', ', $benefits) ?: 'None' }}</span></td>
                                    <td><span class="badge {{ $statusBadgeClass }}">{{ $comp->status }}</span></td>
                                    <td>{{ $comp->creator ? $comp->creator->name : '-' }}</td>
                                    <td>{{ $comp->created_at ? $comp->created_at->format('M d, Y') : '-' }}</td>
                                    <td class="text-center">
                                        <a href="/review/employee-compensation/{{ $comp->id }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="card bg-body-tertiary">
                    <div class="card-body">
                        <div class="text-center py-5 text-muted" id="employee-compensation-placeholder">
                            <i class="bi bi-cash-stack fs-1 d-block mb-2"></i>
                            <p class="mb-3">No compensation records found for this employee.</p>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createCompensationModal">
                                <i class="bi bi-plus-circle me-1"></i> Create New Compensation
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="tabs d-none p-4" id="employee_ledgers_display_view">
            @if(isset($ledger_account) && $ledger_account)
                <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-body-tertiary rounded border">
                    <div>
                        <div class="text-muted small">Linked Account Ledger</div>
                        <div class="fw-bold fs-6">{{ $ledger_account->name }}</div>
                        @if($ledger_account->type_category)
                            <span class="badge bg-info text-dark mt-1">{{ $ledger_account->type_category }}</span>
                        @endif
                    </div>
                    <div>
                        <a href="/ledger/account/{{ $ledger_account->id }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-folder2-open me-1"></i> Open Account
                        </a>
                    </div>
                </div>
            @endif

            @if(isset($ledgers) && $ledgers->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="employee-ledgers-table">
                        <thead class="table-dark">
                            <tr>
                                <th>Ledger Name</th>
                                <th>Ledger Type</th>
                                <th>Account</th>
                                <th>Unit</th>
                                <th>Status</th>
                                <th class="text-end">Total Amount</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ledgers as $ledger)
                                <tr class="cursor-pointer" onclick="if(event.ctrlKey || event.metaKey){ window.open('/ledger/{{ $ledger->id }}', '_blank'); } else { window.location.href = '/ledger/{{ $ledger->id }}'; }">
                                    <td>
                                        <a href="/ledger/{{ $ledger->id }}" class="fw-semibold text-decoration-none text-light" onclick="event.stopPropagation();">
                                            {{ $ledger->name }}
                                        </a>
                                        @if($ledger->description)
                                            <div class="text-muted small text-truncate" style="max-width: 250px;">{{ $ledger->description }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($ledger->LedgerType)
                                            <span class="badge bg-secondary">{{ $ledger->LedgerType->text }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($ledger->Account)
                                            <a href="/ledger/account/{{ $ledger->Account->id }}" class="text-decoration-none text-muted small" onclick="event.stopPropagation();">
                                                {{ $ledger->Account->name }}
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $ledger->unit }}</td>
                                    <td>
                                        @php
                                            $statusClass = match($ledger->status) {
                                                'APRV' => 'bg-success',
                                                'PEND' => 'bg-warning text-dark',
                                                'REJC' => 'bg-danger',
                                                'CLSD' => 'bg-secondary',
                                                default => 'bg-info text-dark',
                                            };
                                        @endphp
                                        <span class="badge {{ $statusClass }}">{{ $ledger->status }}</span>
                                    </td>
                                    <td class="text-end fw-bold text-primary">
                                        {{ $ledger->total_amount_formatted }}
                                    </td>
                                    <td class="text-center" onclick="event.stopPropagation();">
                                        <a href="/ledger/{{ $ledger->id }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5 text-muted" id="employee-ledgers-empty">
                    <i class="bi bi-journal-x fs-1 d-block mb-2"></i>
                    <p class="mb-0">No ledgers found for this employee.</p>
                    @if(isset($ledger_account) && $ledger_account)
                        <a href="/ledger/account/{{ $ledger_account->id }}" class="btn btn-sm btn-outline-primary mt-3">
                            <i class="bi bi-plus-circle me-1"></i> Add Ledger in Account
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <div class="tabs d-none p-4" id="employee_options_display_view">
            <div class="card bg-body-tertiary">
                <div class="card-body">
                    <h5 class="card-title">Administrative Actions</h5>
                    <div class="mt-3 d-flex gap-2">
                        <x-primary-button id="generate_id_btn">Generate ID</x-primary-button>
                        <x-danger-button type="button" id="delete_employee_btn"><i class="bi bi-trash me-1"></i> Delete Record</x-danger-button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script type="module">
        import Technologia from '/technologia.js';
        import {$q} from '/adarna.js';

        const employee_record_display = $q('#employee_record_display').first();
        const generate_id_btn         = $q('#generate_id_btn').first();
        const delete_employee_btn     = $q('#delete_employee_btn').first();
        
        Technologia.init(employee_record_display);

        generate_id_btn.onclick = (e)=>{
            window.$tab('/employee/template_id/{{$employee->id}}','Company ID');
        }

        if (delete_employee_btn) {
            delete_employee_btn.onclick = (e) => {
                $ui.confirm('Are you sure you want to delete this employee record?').then(result => {
                    if (result.isConfirmed) {
                        $ui.blockUI();
                        $_POST('/api/employee/delete', {
                            id: '{{$employee->id}}'
                        }).then(reply => {
                            $ui.unblockUI();
                            if (reply.status <= 0) {
                                $ui.showError(reply);
                                return false;
                            }
                            window.$url('/employees');
                        });
                    }
                });
            };
        }

        const createCompensationForm = document.getElementById('createCompensationForm');
        if (createCompensationForm) {
            createCompensationForm.onsubmit = (e) => {
                e.preventDefault();

                const formData = {
                    employee_id: {{ $employee->id }},
                    type: document.getElementById('comp_type').value,
                    basic: document.getElementById('comp_basic').value,
                    basic_notes: document.getElementById('comp_basic_notes').value,
                    allowance: document.getElementById('comp_allowance').value || null,
                    allowance_notes: document.getElementById('comp_allowance_notes').value || null,
                    overtime: document.getElementById('comp_overtime').checked ? 1 : 0,
                    thirteenth_month: document.getElementById('comp_13th_month').checked ? 1 : 0,
                    sss: document.getElementById('comp_sss').checked ? 1 : 0,
                    philhealth: document.getElementById('comp_philhealth').checked ? 1 : 0,
                    pagibig: document.getElementById('comp_pagibig').checked ? 1 : 0,
                    package_notes: document.getElementById('comp_package_notes').value || null,
                };

                const saveBtn = document.getElementById('saveCompensationBtn');
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Submitting...';

                $_POST('/api/employee/compensation/create', formData).then(reply => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Submit for Review';

                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return false;
                    }

                    alert(reply.message || 'Compensation package submitted for review.');
                    window.location.reload();
                }).catch(err => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Submit for Review';
                    alert('An error occurred while submitting compensation package.');
                });
            };
        }

    </script>

    <!-- Create Compensation Modal -->
    <div class="modal fade" id="createCompensationModal" tabindex="-1" aria-labelledby="createCompensationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createCompensationModalLabel">Create New Compensation Package</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="createCompensationForm">
                    <div class="modal-body p-4">
                        <input type="hidden" name="employee_id" value="{{ $employee->id }}">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="comp_type" class="form-label small fw-bold">Rate Type <span class="text-danger">*</span></label>
                                <select id="comp_type" name="type" class="form-select" required>
                                    <option value="Daily">Daily</option>
                                    <option value="Monthly" selected>Monthly</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="comp_basic" class="form-label small fw-bold">Basic Rate (₱) <span class="text-danger">*</span></label>
                                <input type="number" id="comp_basic" name="basic" class="form-control" step="0.01" min="0" placeholder="0.00" required>
                            </div>

                            <div class="col-12">
                                <label for="comp_basic_notes" class="form-label small fw-bold">Basic Notes</label>
                                <textarea id="comp_basic_notes" name="basic_notes" class="form-control" rows="2" placeholder="Optional notes regarding the basic rate..."></textarea>
                            </div>

                            <div class="col-md-6">
                                <label for="comp_allowance" class="form-label small fw-bold">Allowance (₱)</label>
                                <input type="number" id="comp_allowance" name="allowance" class="form-control" step="0.01" min="0" placeholder="0.00">
                            </div>

                            <div class="col-md-6">
                                <label for="comp_allowance_notes" class="form-label small fw-bold">Allowance Notes</label>
                                <textarea id="comp_allowance_notes" name="allowance_notes" class="form-control" rows="1" placeholder="Optional notes regarding the allowance..."></textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-bold mb-2">Statutory Benefits & Entitlements</label>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="comp_overtime" name="overtime" value="1" checked>
                                            <label class="form-check-label small" for="comp_overtime">Overtime (OT)</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="comp_13th_month" name="thirteenth_month" value="1" checked>
                                            <label class="form-check-label small" for="comp_13th_month">13th Month Pay</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="comp_sss" name="sss" value="1" checked>
                                            <label class="form-check-label small" for="comp_sss">SSS</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="comp_philhealth" name="philhealth" value="1" checked>
                                            <label class="form-check-label small" for="comp_philhealth">PhilHealth</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="comp_pagibig" name="pagibig" value="1" checked>
                                            <label class="form-check-label small" for="comp_pagibig">Pag-IBIG</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="comp_package_notes" class="form-label small fw-bold">Package Notes</label>
                                <textarea id="comp_package_notes" name="package_notes" class="form-control" rows="2" placeholder="General remarks or notes for this package..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="saveCompensationBtn">Submit for Review</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
