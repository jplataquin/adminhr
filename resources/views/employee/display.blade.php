<x-app-layout>
    <div id="employee_record_display" class="card shadow-sm border-0 m-4">

        <div class="card-header bg-body py-3">
            <h3 class="h5 mb-0">
                Employee Record{{ $employee->full_name ? ' - ' . $employee->full_name : '' }}
            </h3>
        </div>

        @php
            $currentTab = $active_tab ?? request('tab', 'data');
            if (!in_array($currentTab, ['data', 'compensation', 'deductions', 'ledgers', 'payslip', 'options'])) {
                $currentTab = 'data';
            }
        @endphp

        <div class="card-header bg-body border-top-0 p-0">
            <x-tab-controls tab_scope=".tabs">
                <ul class="nav nav-tabs px-3 border-bottom-0">
                    <li class="nav-item">
                        <c-tab default tab-id="data" target="#employee_data_display_view" class="nav-link {{ $currentTab === 'data' ? 'active' : '' }}">Data</c-tab>
                    </li>
                    <li class="nav-item">
                        <c-tab tab-id="compensation" target="#employee_compensation_display_view" class="nav-link {{ $currentTab === 'compensation' ? 'active' : '' }}">
                            Compensation
                            @if(isset($compensations) && $compensations->count() > 0)
                                <span class="badge bg-secondary ms-1">{{ $compensations->count() }}</span>
                            @endif
                        </c-tab>
                    </li>
                    <li class="nav-item">
                        <c-tab tab-id="deductions" target="#employee_deductions_display_view" class="nav-link {{ $currentTab === 'deductions' ? 'active' : '' }}">
                            Deductions
                            @if(isset($deductions) && $deductions->count() > 0)
                                <span class="badge bg-secondary ms-1">{{ $deductions->count() }}</span>
                            @endif
                        </c-tab>
                    </li>
                    <li class="nav-item">
                        <c-tab tab-id="ledgers" target="#employee_ledgers_display_view" class="nav-link {{ $currentTab === 'ledgers' ? 'active' : '' }}">
                            Ledgers
                            @if(isset($ledgers) && $ledgers->count() > 0)
                                <span class="badge bg-secondary ms-1">{{ $ledgers->count() }}</span>
                            @endif
                        </c-tab>
                    </li>
                    <li class="nav-item">
                        <c-tab tab-id="payslip" target="#employee_payslip_display_view" class="nav-link {{ $currentTab === 'payslip' ? 'active' : '' }}">
                            Payslip
                            @if(isset($payslips) && $payslips->count() > 0)
                                <span class="badge bg-secondary ms-1">{{ $payslips->count() }}</span>
                            @endif
                        </c-tab>
                    </li>
                    <li class="nav-item">
                        <c-tab tab-id="options" target="#employee_options_display_view" class="nav-link {{ $currentTab === 'options' ? 'active' : '' }}">Options</c-tab>
                    </li>
                </ul>
            </x-tab-controls>
        </div>

        <div class="tabs {{ $currentTab === 'data' ? '' : 'd-none' }}" id="employee_data_display_view">
            {!! $employee_data_display_view !!}
        </div>

        <div class="tabs {{ $currentTab === 'compensation' ? '' : 'd-none' }} p-4" id="employee_compensation_display_view">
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
                    <table class="table table-hover align-middle mb-0 text-nowrap" id="employee-compensations-table" style="width: max-content; min-width: 100%;">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Type</th>
                                <th class="text-end">Basic</th>
                                <th class="text-end">Allowance</th>
                                <th class="text-center">Overtime</th>
                                <th class="text-center">Deductions</th>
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
                                    if ($comp->deductionTypes && $comp->deductionTypes->count() > 0) {
                                        $benefits = $comp->deductionTypes->pluck('name')->toArray();
                                    } else {
                                        if ($comp->overtime) $benefits[] = 'OT';
                                        if ($comp->thirteenth_month) $benefits[] = '13th';
                                        if ($comp->sss) $benefits[] = 'SSS';
                                        if ($comp->philhealth) $benefits[] = 'PH';
                                        if ($comp->pagibig) $benefits[] = 'HDMF';
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $comp->id }}</td>
                                    <td><span class="badge bg-info text-dark">{{ $comp->type }}</span></td>
                                    <td class="text-end fw-semibold text-primary">₱ {{ number_format($comp->basic, 2) }}</td>
                                    <td class="text-end">{{ $comp->allowance !== null ? '₱ ' . number_format($comp->allowance, 2) : '-' }}</td>
                                    <td class="text-center">
                                        @if($comp->overtime)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Yes</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"><i class="bi bi-x-circle me-1"></i>No</span>
                                        @endif
                                    </td>
                                    <td class="text-center"><span class="small text-muted">{{ implode(', ', $benefits) ?: 'None' }}</span></td>
                                    <td><span class="badge {{ $statusBadgeClass }}">{{ $comp->status }}</span></td>
                                    <td>{{ $comp->creator ? $comp->creator->name : '-' }}</td>
                                    <td>{{ $comp->created_at ? $comp->created_at->format('M d, Y') : '-' }}</td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary view-compensation-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editCompensationModal"
                                                data-id="{{ $comp->id }}"
                                                data-type="{{ $comp->type }}"
                                                data-basic="{{ $comp->basic }}"
                                                data-basic-notes="{{ $comp->basic_notes }}"
                                                data-allowance="{{ $comp->allowance }}"
                                                data-allowance-notes="{{ $comp->allowance_notes }}"
                                                data-overtime="{{ $comp->overtime ? '1' : '0' }}"
                                                data-package-notes="{{ $comp->package_notes }}"
                                                data-deduction-types="{{ json_encode($comp->deductionTypes->pluck('id')) }}"
                                                data-status="{{ $comp->status }}">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                            @if($comp->status === 'PEND' || $comp->status === \App\Models\EmployeeCompensation::STATUS_PENDING)
                                                <button type="button" class="btn btn-outline-primary edit-compensation-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editCompensationModal"
                                                    data-id="{{ $comp->id }}"
                                                    data-type="{{ $comp->type }}"
                                                    data-basic="{{ $comp->basic }}"
                                                    data-basic-notes="{{ $comp->basic_notes }}"
                                                    data-allowance="{{ $comp->allowance }}"
                                                    data-allowance-notes="{{ $comp->allowance_notes }}"
                                                    data-overtime="{{ $comp->overtime ? '1' : '0' }}"
                                                    data-package-notes="{{ $comp->package_notes }}"
                                                    data-deduction-types="{{ json_encode($comp->deductionTypes->pluck('id')) }}"
                                                    data-status="{{ $comp->status }}">
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </button>
                                            @endif
                                        </div>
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

        <div class="tabs {{ $currentTab === 'deductions' ? '' : 'd-none' }} p-4" id="employee_deductions_display_view">
            @php
                $allDeductionTypes = $deductionTypes ?? $activeDeductionTypes ?? \App\Models\DeductionType::active()->ordered()->get();
                $matchedDeductionIds = [];
            @endphp
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h5 class="mb-1">Employee Deductions</h5>
                    <div class="text-muted small">Manage recurring and periodic deductions from employee salary.</div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if(isset($deductions) && $deductions->where('status', 'Active')->count() > 0)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle align-self-center px-3 py-2">
                            Total EE: ₱ {{ number_format($deductions->where('status', 'Active')->sum('amount_employee'), 2) }}
                        </span>
                        @if($deductions->where('status', 'Active')->sum('amount_employer') > 0)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle align-self-center px-3 py-2">
                                Total ER: ₱ {{ number_format($deductions->where('status', 'Active')->sum('amount_employer'), 2) }}
                            </span>
                        @endif
                    @endif
                    @if(isset($deductions) && $deductions->where('status', 'Pending')->count() > 0)
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle align-self-center px-3 py-2">
                            {{ $deductions->where('status', 'Pending')->count() }} Pending Review
                        </span>
                    @endif
                    <button type="button" class="btn btn-primary btn-sm" id="create_deduction_btn" data-bs-toggle="modal" data-bs-target="#createDeductionModal">
                        <i class="bi bi-plus-circle me-1"></i> Add Deduction
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap" id="employee-deductions-table" style="width: max-content; min-width: 100%;">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Deduction Type</th>
                            <th class="text-end">EE Share</th>
                            <th class="text-end">ER Share</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                            <th>Description</th>
                            <th>Submitted / Reviewed By</th>
                            <th>Date</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allDeductionTypes as $index => $dt)
                            @php
                                $matchingDeductions = $deductions ? $deductions->filter(fn($d) => $d->deduction_type_id == $dt->id || strtolower($d->type) === strtolower($dt->name)) : collect();
                                foreach ($matchingDeductions as $m) {
                                    $matchedDeductionIds[] = $m->id;
                                }

                                // Prioritize: Latest approved Active, then latest Pending, then latest record
                                $deduction = $matchingDeductions->where('status', 'Active')->sortByDesc('approved_at')->sortByDesc('id')->first()
                                    ?? $matchingDeductions->where('status', 'Pending')->sortByDesc('id')->first()
                                    ?? $matchingDeductions->sortByDesc('id')->first();
                            @endphp
                            @if($deduction)
                                @php
                                    $statusBadgeClass = match($deduction->status) {
                                        'Active', 'ACTV' => 'bg-success',
                                        'Pending', 'PEND' => 'bg-warning text-dark',
                                        'Rejected', 'REJC' => 'bg-danger',
                                        default => 'bg-secondary',
                                    };
                                @endphp
                                <tr id="deduction-row-{{ $deduction->id }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $dt->name }}</div>
                                        @if($dt->type)
                                            <span class="badge bg-secondary-subtle text-secondary small">{{ $dt->type }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-danger">
                                        @if($deduction->auto_calculate_employee_share)
                                            <span class="badge bg-secondary me-1 small" title="Auto calculated in payroll">Auto</span>
                                        @endif
                                        ₱ {{ number_format($deduction->amount_employee, 2) }}
                                    </td>
                                    <td class="text-end fw-semibold text-primary">
                                        @if($deduction->auto_calculate_employer_share)
                                            <span class="badge bg-secondary me-1 small" title="Auto calculated in payroll">Auto</span>
                                        @endif
                                        ₱ {{ number_format($deduction->amount_employer, 2) }}
                                    </td>
                                    <td class="text-end fw-bold">₱ {{ number_format($deduction->total_amount, 2) }}</td>
                                    <td>
                                        <span class="badge {{ $statusBadgeClass }}">
                                            @if($deduction->status === 'Pending' || $deduction->status === 'PEND')
                                                <i class="bi bi-clock me-1"></i>Pending Review
                                            @else
                                                {{ $deduction->status }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="small text-muted">{{ $deduction->description ?: '-' }}</td>
                                    <td>
                                        <div class="small fw-semibold">{{ $deduction->creator ? $deduction->creator->name : '-' }}</div>
                                        @if($deduction->approver && $deduction->status === 'Active')
                                            <div class="text-muted extra-small"><i class="bi bi-check-all text-success me-1"></i>Appr: {{ $deduction->approver->name }}</div>
                                        @elseif($deduction->rejecter && $deduction->status === 'Rejected')
                                            <div class="text-muted extra-small"><i class="bi bi-x-circle text-danger me-1"></i>Rej: {{ $deduction->rejecter->name }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $deduction->created_at ? $deduction->created_at->format('M d, Y') : '-' }}</td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            @if(($deduction->status === 'Pending' || $deduction->status === 'PEND') && auth()->user()?->can('employees.review'))
                                                <a href="/review/employee-deduction/{{ $employee->id }}" class="btn btn-sm btn-outline-warning py-1 px-2" title="Review Deductions">
                                                    <i class="bi bi-shield-check"></i> Review
                                                </a>
                                            @endif
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 edit-deduction-btn" 
                                                data-bs-toggle="modal"
                                                data-bs-target="#editDeductionModal"
                                                data-id="{{ $deduction->id }}"
                                                data-type="{{ $deduction->type }}"
                                                data-deduction-type-id="{{ $deduction->deduction_type_id }}"
                                                data-amount-employee="{{ $deduction->amount_employee }}"
                                                data-amount-employer="{{ $deduction->amount_employer }}"
                                                data-auto-calculate-employee-share="{{ $deduction->auto_calculate_employee_share ? '1' : '0' }}"
                                                data-auto-calculate-employer-share="{{ $deduction->auto_calculate_employer_share ? '1' : '0' }}"
                                                data-status="{{ $deduction->status }}"
                                                data-description="{{ $deduction->description }}">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 delete-deduction-btn" 
                                                data-id="{{ $deduction->id }}"
                                                data-type="{{ $deduction->type }}">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @else
                                <tr class="opacity-75">
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold text-muted">{{ $dt->name }}</div>
                                        @if($dt->type)
                                            <span class="badge bg-secondary-subtle text-secondary small">{{ $dt->type }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-muted font-mono">₱ 0.00</td>
                                    <td class="text-end text-muted font-mono">₱ 0.00</td>
                                    <td class="text-end text-muted font-mono">₱ 0.00</td>
                                    <td><span class="badge bg-secondary-subtle text-secondary border">Not Configured</span></td>
                                    <td class="small text-muted fst-italic">Not assigned</td>
                                    <td class="text-muted">-</td>
                                    <td class="text-muted">-</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 configure-deduction-btn"
                                            data-deduction-type-id="{{ $dt->id }}"
                                            data-type="{{ $dt->name }}">
                                            <i class="bi bi-plus-circle"></i> Configure
                                        </button>
                                    </td>
                                </tr>
                            @endif
                        @endforeach

                        {{-- Render any custom/legacy deductions not mapped to an active master type --}}
                        @if(isset($deductions))
                            @foreach($deductions->whereNotIn('id', $matchedDeductionIds) as $customIndex => $customDed)
                                @php
                                    $statusBadgeClass = match($customDed->status) {
                                        'Active', 'ACTV' => 'bg-success',
                                        'Pending', 'PEND' => 'bg-warning text-dark',
                                        'Rejected', 'REJC' => 'bg-danger',
                                        default => 'bg-secondary',
                                    };
                                @endphp
                                <tr id="deduction-row-{{ $customDed->id }}">
                                    <td>{{ count($allDeductionTypes) + $loop->iteration }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $customDed->type }}</div>
                                        <span class="badge bg-secondary-subtle text-secondary small">Custom</span>
                                    </td>
                                    <td class="text-end fw-semibold text-danger">
                                        @if($customDed->auto_calculate_employee_share)
                                            <span class="badge bg-secondary me-1 small" title="Auto calculated in payroll">Auto</span>
                                        @endif
                                        ₱ {{ number_format($customDed->amount_employee, 2) }}
                                    </td>
                                    <td class="text-end fw-semibold text-primary">
                                        @if($customDed->auto_calculate_employer_share)
                                            <span class="badge bg-secondary me-1 small" title="Auto calculated in payroll">Auto</span>
                                        @endif
                                        ₱ {{ number_format($customDed->amount_employer, 2) }}
                                    </td>
                                    <td class="text-end fw-bold">₱ {{ number_format($customDed->total_amount, 2) }}</td>
                                    <td><span class="badge {{ $statusBadgeClass }}">{{ $customDed->status }}</span></td>
                                    <td class="small text-muted">{{ $customDed->description ?: '-' }}</td>
                                    <td>{{ $customDed->creator ? $customDed->creator->name : '-' }}</td>
                                    <td>{{ $customDed->created_at ? $customDed->created_at->format('M d, Y') : '-' }}</td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            @if(($customDed->status === 'Pending' || $customDed->status === 'PEND') && auth()->user()?->can('employees.review'))
                                                <a href="/review/employee-deduction/{{ $employee->id }}" class="btn btn-sm btn-outline-warning py-1 px-2" title="Review Deductions">
                                                    <i class="bi bi-shield-check"></i> Review
                                                </a>
                                            @endif
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 edit-deduction-btn" 
                                                data-bs-toggle="modal"
                                                data-bs-target="#editDeductionModal"
                                                data-id="{{ $customDed->id }}"
                                                data-type="{{ $customDed->type }}"
                                                data-deduction-type-id="{{ $customDed->deduction_type_id }}"
                                                data-amount-employee="{{ $customDed->amount_employee }}"
                                                data-amount-employer="{{ $customDed->amount_employer }}"
                                                data-auto-calculate-employee-share="{{ $customDed->auto_calculate_employee_share ? '1' : '0' }}"
                                                data-auto-calculate-employer-share="{{ $customDed->auto_calculate_employer_share ? '1' : '0' }}"
                                                data-status="{{ $customDed->status }}"
                                                data-description="{{ $customDed->description }}">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 delete-deduction-btn" 
                                                data-id="{{ $customDed->id }}"
                                                data-type="{{ $customDed->type }}">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tabs {{ $currentTab === 'ledgers' ? '' : 'd-none' }} p-4" id="employee_ledgers_display_view">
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
                    <table class="table table-hover align-middle mb-0 text-nowrap" id="employee-ledgers-table" style="width: max-content; min-width: 100%;">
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

        <div class="tabs {{ $currentTab === 'payslip' ? '' : 'd-none' }} p-4" id="employee_payslip_display_view">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="mb-1">Employee Payslips</h5>
                    <div class="text-muted small">View approved payroll records and issued payslips for this employee.</div>
                </div>
            </div>

            @if(isset($payslips) && $payslips->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 text-nowrap" id="employee-payslips-table" style="width: max-content; min-width: 100%;">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Payroll Period</th>
                                <th>Pay Type</th>
                                <th class="text-end">Gross Pay</th>
                                <th class="text-end">Deductions</th>
                                <th class="text-end">Net Pay</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payslips as $payslip)
                                @php
                                    $record = $payslip->payrollRecord;
                                    $period = $record ? ($record->date_from->format('M d, Y') . ' - ' . $record->date_to->format('M d, Y')) : 'N/A';
                                    $payslipUrl = route('employee.payslip', [$employee->id, $payslip->id]);
                                @endphp
                                <tr class="cursor-pointer" onclick="window.location.href='{{ $payslipUrl }}'">
                                    <td>{{ $payslip->id }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $period }}</div>
                                        @if($record)
                                            <div class="text-muted small">Record #{{ $record->id }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $record->pay_type ?? 'Regular' }}</span>
                                    </td>
                                    <td class="text-end fw-semibold text-primary">₱ {{ number_format($payslip->gross_pay, 2) }}</td>
                                    <td class="text-end text-deduction">₱ {{ number_format($payslip->total_employee_deductions, 2) }}</td>
                                    <td class="text-end fw-bold text-success">₱ {{ number_format($payslip->net_pay, 2) }}</td>
                                    <td class="text-center" onclick="event.stopPropagation()">
                                        <a href="{{ $payslipUrl }}" class="btn btn-sm btn-outline-primary me-1">
                                            <i class="bi bi-file-earmark-text me-1"></i> View Payslip
                                        </a>
                                        @if($record)
                                            <a href="{{ route('payroll.display', $record->id) }}" class="btn btn-sm btn-outline-secondary" title="View Full Payroll Record" target="_blank">
                                                <i class="bi bi-table"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5 text-muted" id="employee-payslips-empty">
                    <i class="bi bi-receipt display-4 text-secondary mb-3 d-block"></i>
                    <h5 class="fw-semibold">No Approved Payslips</h5>
                    <p class="text-muted small">This employee does not have any approved payroll entries yet.</p>
                </div>
            @endif
        </div>

        <div class="tabs {{ $currentTab === 'options' ? '' : 'd-none' }} p-4" id="employee_options_display_view">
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

        <script>
            (function() {
                try {
                    var hash = window.location.hash ? window.location.hash.replace(/^#/, '').toLowerCase() : null;
                    if (!hash) {
                        var q = new URLSearchParams(window.location.search).get('tab');
                        if (q) hash = q.toLowerCase();
                    }
                    if (!hash) {
                        var navEntries = performance?.getEntriesByType?.('navigation');
                        var isReload = (navEntries && navEntries[0]?.type === 'reload') || performance?.navigation?.type === 1;
                        if (isReload) {
                            var stored = sessionStorage.getItem('active_tab_' + window.location.pathname);
                            if (stored) hash = stored.replace(/^#/, '').toLowerCase();
                        }
                    }
                    if (hash) {
                        var tabMap = {
                            'data': 'employee_data_display_view',
                            'employee_data_display_view': 'employee_data_display_view',
                            'compensation': 'employee_compensation_display_view',
                            'employee_compensation_display_view': 'employee_compensation_display_view',
                            'deductions': 'employee_deductions_display_view',
                            'employee_deductions_display_view': 'employee_deductions_display_view',
                            'ledgers': 'employee_ledgers_display_view',
                            'employee_ledgers_display_view': 'employee_ledgers_display_view',
                            'payslip': 'employee_payslip_display_view',
                            'employee_payslip_display_view': 'employee_payslip_display_view',
                            'options': 'employee_options_display_view',
                            'employee_options_display_view': 'employee_options_display_view'
                        };
                        var targetPaneId = tabMap[hash];
                        if (targetPaneId) {
                            var allPanes = document.querySelectorAll('.tabs');
                            for (var i = 0; i < allPanes.length; i++) {
                                if (allPanes[i].id === targetPaneId) {
                                    allPanes[i].classList.remove('d-none');
                                } else {
                                    allPanes[i].classList.add('d-none');
                                }
                            }
                            var allTabs = document.querySelectorAll('c-tab');
                            for (var j = 0; j < allTabs.length; j++) {
                                var tab = allTabs[j];
                                var tid = (tab.getAttribute('tab-id') || '').toLowerCase();
                                var tgt = (tab.getAttribute('target') || '').replace(/^#/, '').toLowerCase();
                                if (tid === hash || tgt === targetPaneId.toLowerCase()) {
                                    tab.classList.add('active');
                                } else {
                                    tab.classList.remove('active');
                                }
                            }
                        }
                    }
                } catch(e) {}
            })();
        </script>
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

        // Total Gross Calculation Handlers
        const compBasicInput = document.getElementById('comp_basic');
        const compAllowanceInput = document.getElementById('comp_allowance');
        const compTotalGrossDisplay = document.getElementById('comp_total_gross');

        function calculateTotalGross(basicVal, allowanceVal) {
            const basic = parseFloat(basicVal) || 0;
            const allowance = parseFloat(allowanceVal) || 0;
            return Math.round((basic + allowance) * 100) / 100;
        }

        function formatAmount(amount) {
            if (window.$numberFormat) {
                return window.$numberFormat(amount, 2);
            }
            return Number(amount || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function updateCreateTotalGross() {
            if (!compTotalGrossDisplay) return;
            const total = calculateTotalGross(compBasicInput ? compBasicInput.value : 0, compAllowanceInput ? compAllowanceInput.value : 0);
            const formatted = formatAmount(total);
            compTotalGrossDisplay.textContent = '₱ ' + formatted;
            compTotalGrossDisplay.value = formatted;
            compTotalGrossDisplay.setAttribute('data-total-gross', total.toFixed(2));
        }

        if (compBasicInput) {
            compBasicInput.addEventListener('input', updateCreateTotalGross);
            compBasicInput.addEventListener('change', updateCreateTotalGross);
        }
        if (compAllowanceInput) {
            compAllowanceInput.addEventListener('input', updateCreateTotalGross);
            compAllowanceInput.addEventListener('change', updateCreateTotalGross);
        }

        const createCompModalEl = document.getElementById('createCompensationModal');
        if (createCompModalEl) {
            createCompModalEl.addEventListener('show.bs.modal', updateCreateTotalGross);
        }

        // Edit Total Gross Calculation Handlers
        const editCompBasicInput = document.getElementById('edit_comp_basic');
        const editCompAllowanceInput = document.getElementById('edit_comp_allowance');
        const editCompTotalGrossDisplay = document.getElementById('edit_comp_total_gross');

        function updateEditTotalGross() {
            if (!editCompTotalGrossDisplay) return;
            const total = calculateTotalGross(editCompBasicInput ? editCompBasicInput.value : 0, editCompAllowanceInput ? editCompAllowanceInput.value : 0);
            const formatted = formatAmount(total);
            editCompTotalGrossDisplay.textContent = '₱ ' + formatted;
            editCompTotalGrossDisplay.value = formatted;
            editCompTotalGrossDisplay.setAttribute('data-total-gross', total.toFixed(2));
        }

        if (editCompBasicInput) {
            editCompBasicInput.addEventListener('input', updateEditTotalGross);
            editCompBasicInput.addEventListener('change', updateEditTotalGross);
        }
        if (editCompAllowanceInput) {
            editCompAllowanceInput.addEventListener('input', updateEditTotalGross);
            editCompAllowanceInput.addEventListener('change', updateEditTotalGross);
        }

        const createCompensationForm = document.getElementById('createCompensationForm');
        if (createCompensationForm) {
            createCompensationForm.onsubmit = (e) => {
                e.preventDefault();

                const selectedDeductionTypeIds = [];
                document.querySelectorAll('.comp-deduction-type-checkbox:checked').forEach(cb => {
                    selectedDeductionTypeIds.push(cb.value);
                });

                const formData = {
                    employee_id: {{ $employee->id }},
                    type: document.getElementById('comp_type').value,
                    basic: document.getElementById('comp_basic').value,
                    basic_notes: document.getElementById('comp_basic_notes').value,
                    allowance: document.getElementById('comp_allowance').value || null,
                    allowance_notes: document.getElementById('comp_allowance_notes').value || null,
                    overtime: document.getElementById('comp_overtime').checked,
                    deduction_type_ids: selectedDeductionTypeIds,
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

                    $ui.alert(reply.message || 'Compensation package submitted for review.').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Submit for Review';
                    $ui.alert('An error occurred while submitting compensation package.', { type: 'error' });
                });
            };
        }

        // Compensation Modal Handlers (View & Edit Modes)
        const editCompensationModalEl = document.getElementById('editCompensationModal');
        const editCompensationModalLabel = document.getElementById('editCompensationModalLabel');
        const saveEditCompensationBtn = document.getElementById('saveEditCompensationBtn');
        const editModalCancelBtn = document.getElementById('editModalCancelBtn');
        const editCompStatusBadge = document.getElementById('edit_comp_status_badge');

        function openCompensationModal(btn, isViewMode = false) {
            const id = btn.getAttribute('data-id');
            const type = btn.getAttribute('data-type');
            const basic = btn.getAttribute('data-basic');
            const basicNotes = btn.getAttribute('data-basic-notes');
            const allowance = btn.getAttribute('data-allowance');
            const allowanceNotes = btn.getAttribute('data-allowance-notes');
            const overtime = btn.getAttribute('data-overtime') === '1';
            const packageNotes = btn.getAttribute('data-package-notes');
            const status = btn.getAttribute('data-status');
            let deductionTypeIds = [];
            try {
                deductionTypeIds = JSON.parse(btn.getAttribute('data-deduction-types') || '[]');
            } catch (e) {
                deductionTypeIds = [];
            }

            document.getElementById('edit_comp_id').value = id;
            document.getElementById('edit_comp_type').value = type;
            document.getElementById('edit_comp_basic').value = basic;
            document.getElementById('edit_comp_basic_notes').value = basicNotes || '';
            document.getElementById('edit_comp_allowance').value = allowance || '';
            document.getElementById('edit_comp_allowance_notes').value = allowanceNotes || '';
            document.getElementById('edit_comp_overtime').checked = overtime;
            document.getElementById('edit_comp_package_notes').value = packageNotes || '';

            document.querySelectorAll('.edit-comp-deduction-type-checkbox').forEach(cb => {
                cb.checked = deductionTypeIds.includes(parseInt(cb.value));
            });

            updateEditTotalGross();

            const formInputs = [
                document.getElementById('edit_comp_type'),
                document.getElementById('edit_comp_basic'),
                document.getElementById('edit_comp_basic_notes'),
                document.getElementById('edit_comp_allowance'),
                document.getElementById('edit_comp_allowance_notes'),
                document.getElementById('edit_comp_overtime'),
                document.getElementById('edit_comp_package_notes'),
            ];
            const deductionCheckboxes = document.querySelectorAll('.edit-comp-deduction-type-checkbox');

            if (isViewMode) {
                if (editCompensationModalLabel) editCompensationModalLabel.textContent = 'View Compensation Package';
                if (saveEditCompensationBtn) saveEditCompensationBtn.classList.add('d-none');
                if (editModalCancelBtn) editModalCancelBtn.textContent = 'Close';
                if (editCompStatusBadge && status) {
                    editCompStatusBadge.textContent = status;
                    let badgeClass = 'bg-secondary';
                    if (status === 'ACTV') badgeClass = 'bg-success';
                    else if (status === 'PEND') badgeClass = 'bg-warning text-dark';
                    else if (status === 'REJC') badgeClass = 'bg-danger';
                    editCompStatusBadge.className = 'badge ms-2 ' + badgeClass;
                    editCompStatusBadge.classList.remove('d-none');
                }
                formInputs.forEach(input => { if (input) input.disabled = true; });
                deductionCheckboxes.forEach(cb => { cb.disabled = true; });
            } else {
                if (editCompensationModalLabel) editCompensationModalLabel.textContent = 'Edit Compensation Package';
                if (saveEditCompensationBtn) saveEditCompensationBtn.classList.remove('d-none');
                if (editModalCancelBtn) editModalCancelBtn.textContent = 'Cancel';
                if (editCompStatusBadge) editCompStatusBadge.classList.add('d-none');
                formInputs.forEach(input => { if (input) input.disabled = false; });
                deductionCheckboxes.forEach(cb => { cb.disabled = false; });
            }

            if (window.bootstrap?.Modal && editCompensationModalEl) {
                window.bootstrap.Modal.getOrCreateInstance(editCompensationModalEl).show();
            }
        }

        document.querySelectorAll('.view-compensation-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                openCompensationModal(this, true);
            });
        });

        document.querySelectorAll('.edit-compensation-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                openCompensationModal(this, false);
            });
        });

        const editCompensationForm = document.getElementById('editCompensationForm');
        if (editCompensationForm) {
            editCompensationForm.onsubmit = (e) => {
                e.preventDefault();

                if (saveEditCompensationBtn && saveEditCompensationBtn.classList.contains('d-none')) {
                    return false;
                }

                const selectedDeductionTypeIds = [];
                document.querySelectorAll('.edit-comp-deduction-type-checkbox:checked').forEach(cb => {
                    selectedDeductionTypeIds.push(cb.value);
                });

                const formData = {
                    id: document.getElementById('edit_comp_id').value,
                    type: document.getElementById('edit_comp_type').value,
                    basic: document.getElementById('edit_comp_basic').value,
                    basic_notes: document.getElementById('edit_comp_basic_notes').value,
                    allowance: document.getElementById('edit_comp_allowance').value || null,
                    allowance_notes: document.getElementById('edit_comp_allowance_notes').value || null,
                    overtime: document.getElementById('edit_comp_overtime').checked,
                    deduction_type_ids: selectedDeductionTypeIds,
                    package_notes: document.getElementById('edit_comp_package_notes').value || null,
                };

                const saveBtn = document.getElementById('saveEditCompensationBtn');
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...';

                $_POST('/api/employee/compensation/update', formData).then(reply => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save Changes';

                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return false;
                    }

                    $ui.alert(reply.message || 'Compensation package updated successfully.').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save Changes';
                    $ui.alert('An error occurred while updating compensation package.', { type: 'error' });
                });
            };
        }

        function handleEmployerShareToggle(selectEl, erInputId, erAutoCalcId) {
            const opt = selectEl.options[selectEl.selectedIndex];
            const disableEr = opt ? opt.getAttribute('data-disable-employer-share') === '1' : false;
            const erInput = document.getElementById(erInputId);
            const erAutoCalc = document.getElementById(erAutoCalcId);
            if (erInput) {
                if (disableEr) {
                    erInput.value = '0.00';
                    erInput.disabled = true;
                } else {
                    erInput.disabled = false;
                }
            }
            if (erAutoCalc) {
                if (disableEr) {
                    erAutoCalc.checked = false;
                    erAutoCalc.disabled = true;
                } else {
                    erAutoCalc.disabled = false;
                }
            }
        }

        // Deduction Type Dropdown Handler (Auto-fill Amounts from Selected Master Data Type)
        const deductionTypeIdSelect = document.getElementById('deduction_type_id');
        if (deductionTypeIdSelect) {
            deductionTypeIdSelect.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                if (opt) {
                    const amountEe = opt.getAttribute('data-amount-employee');
                    const amountEr = opt.getAttribute('data-amount-employer');
                    const empShareInput = document.getElementById('deduction_amount_employee');
                    const erShareInput = document.getElementById('deduction_amount_employer');
                    if (amountEe !== null && amountEe !== undefined && amountEe !== '') {
                        if (empShareInput) empShareInput.value = parseFloat(amountEe).toFixed(2);
                    }
                    if (amountEr !== null && amountEr !== undefined && amountEr !== '') {
                        if (erShareInput) erShareInput.value = parseFloat(amountEr).toFixed(2);
                    }
                }
                handleEmployerShareToggle(this, 'deduction_amount_employer', 'deduction_auto_calculate_employer_share');
            });
        }

        // Create Deduction Form Submission
        const createDeductionForm = document.getElementById('createDeductionForm');
        if (createDeductionForm) {
            createDeductionForm.onsubmit = (e) => {
                e.preventDefault();

                const deductionTypeId = document.getElementById('deduction_type_id').value;
                const selectedOption = deductionTypeIdSelect ? deductionTypeIdSelect.options[deductionTypeIdSelect.selectedIndex] : null;
                const deductionType = selectedOption ? (selectedOption.getAttribute('data-name') || selectedOption.text) : '';

                const formData = {
                    employee_id: {{ $employee->id }},
                    deduction_type_id: deductionTypeId || null,
                    type: deductionType,
                    amount_employee: document.getElementById('deduction_amount_employee').value || 0,
                    auto_calculate_employee_share: document.getElementById('deduction_auto_calculate_employee_share').checked ? 1 : 0,
                    amount_employer: document.getElementById('deduction_amount_employer').value || 0,
                    auto_calculate_employer_share: document.getElementById('deduction_auto_calculate_employer_share').checked ? 1 : 0,
                    status: document.getElementById('deduction_status').value,
                    description: document.getElementById('deduction_description').value || null,
                };

                const saveBtn = document.getElementById('saveDeductionBtn');
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...';

                $_POST('/api/employee/deduction/create', formData).then(reply => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save Deduction';

                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return false;
                    }

                    $ui.alert(reply.message || 'Deduction added successfully.').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save Deduction';
                    $ui.alert('An error occurred while saving the deduction.', { type: 'error' });
                });
            };
        }

        // Edit Deduction Button Clicks
        document.querySelectorAll('.edit-deduction-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const type = this.getAttribute('data-type');
                const deductionTypeId = this.getAttribute('data-deduction-type-id');
                const amountEmployee = this.getAttribute('data-amount-employee');
                const amountEmployer = this.getAttribute('data-amount-employer');
                const autoCalcEe = this.getAttribute('data-auto-calculate-employee-share') === '1';
                const autoCalcEr = this.getAttribute('data-auto-calculate-employer-share') === '1';
                const status = this.getAttribute('data-status');
                const description = this.getAttribute('data-description');

                document.getElementById('edit_deduction_id').value = id;
                document.getElementById('edit_deduction_type').value = type;
                document.getElementById('edit_deduction_amount_employee').value = amountEmployee || '';
                document.getElementById('edit_deduction_amount_employer').value = amountEmployer || '';
                document.getElementById('edit_deduction_auto_calculate_employee_share').checked = autoCalcEe;
                document.getElementById('edit_deduction_auto_calculate_employer_share').checked = autoCalcEr;
                document.getElementById('edit_deduction_status').value = status;
                document.getElementById('edit_deduction_description').value = description || '';

                const editTypeIdSelect = document.getElementById('edit_deduction_type_id');
                if (editTypeIdSelect) {
                    editTypeIdSelect.value = deductionTypeId || '';
                    handleEmployerShareToggle(editTypeIdSelect, 'edit_deduction_amount_employer', 'edit_deduction_auto_calculate_employer_share');
                }

                const editModalEl = document.getElementById('editDeductionModal');
                if (window.bootstrap?.Modal && editModalEl) {
                    window.bootstrap.Modal.getOrCreateInstance(editModalEl).show();
                }
            });
        });

        // Edit Deduction Type Dropdown Sync
        const editTypeIdSelect = document.getElementById('edit_deduction_type_id');
        if (editTypeIdSelect) {
            editTypeIdSelect.addEventListener('change', function() {
                if (this.value) {
                    const opt = this.options[this.selectedIndex];
                    const name = opt.getAttribute('data-name') || opt.text;
                    document.getElementById('edit_deduction_type').value = name;
                }
                handleEmployerShareToggle(this, 'edit_deduction_amount_employer', 'edit_deduction_auto_calculate_employer_share');
            });
        }

        // Edit Deduction Form Submission
        const editDeductionForm = document.getElementById('editDeductionForm');
        if (editDeductionForm) {
            editDeductionForm.onsubmit = (e) => {
                e.preventDefault();

                const formData = {
                    id: document.getElementById('edit_deduction_id').value,
                    deduction_type_id: document.getElementById('edit_deduction_type_id').value || null,
                    type: document.getElementById('edit_deduction_type').value.trim(),
                    amount_employee: document.getElementById('edit_deduction_amount_employee').value || 0,
                    auto_calculate_employee_share: document.getElementById('edit_deduction_auto_calculate_employee_share').checked ? 1 : 0,
                    amount_employer: document.getElementById('edit_deduction_amount_employer').value || 0,
                    auto_calculate_employer_share: document.getElementById('edit_deduction_auto_calculate_employer_share').checked ? 1 : 0,
                    status: document.getElementById('edit_deduction_status').value,
                    description: document.getElementById('edit_deduction_description').value || null,
                };

                const saveBtn = document.getElementById('saveEditDeductionBtn');
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...';

                $_POST('/api/employee/deduction/update', formData).then(reply => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save Changes';

                    if (reply.status <= 0) {
                        $ui.showError(reply);
                        return false;
                    }

                    $ui.alert(reply.message || 'Deduction updated successfully.').then(() => {
                        window.location.reload();
                    });
                }).catch(err => {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save Changes';
                    $ui.alert('An error occurred while updating the deduction.', { type: 'error' });
                });
            };
        }

        // Configure Deduction Button Clicks (for unconfigured deduction rows)
        document.querySelectorAll('.configure-deduction-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const dtId = this.getAttribute('data-deduction-type-id');
                const typeSelect = document.getElementById('deduction_type_id');
                if (typeSelect && dtId) {
                    typeSelect.value = dtId;
                    typeSelect.dispatchEvent(new Event('change'));
                }
                const modalEl = document.getElementById('createDeductionModal');
                if (window.bootstrap?.Modal && modalEl) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            });
        });

        // Delete Deduction Button Clicks
        document.querySelectorAll('.delete-deduction-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const type = this.getAttribute('data-type');

                $ui.confirm(`Are you sure you want to delete the "${type}" deduction for this employee?`).then(result => {
                    if (result.isConfirmed) {
                        $ui.blockUI();
                        $_POST('/api/employee/deduction/delete', { id: id }).then(reply => {
                            $ui.unblockUI();
                            if (reply.status <= 0) {
                                $ui.showError(reply);
                                return false;
                            }
                            $ui.alert(reply.message || 'Deduction deleted successfully.').then(() => {
                                window.location.reload();
                            });
                        }).catch(err => {
                            $ui.unblockUI();
                            $ui.alert('An error occurred while deleting the deduction.', { type: 'error' });
                        });
                    }
                });
            });
        });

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
                                <div class="p-3 bg-body-tertiary rounded border d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold small text-uppercase">Total Gross (Basic + Allowance)</div>
                                        <div class="small text-muted">Calculated automatically from basic rate and allowance</div>
                                    </div>
                                    <div class="text-end">
                                        <span class="fs-4 fw-bold text-primary" id="comp_total_gross">₱ 0.00</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch p-0 pt-2">
                                    <div class="d-flex align-items-center">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="comp_overtime" name="overtime" value="1" checked>
                                        <label class="form-check-label fw-bold small" for="comp_overtime">Eligible for Overtime (OT)</label>
                                    </div>
                                    <div class="form-text small text-muted ms-4">Check if this compensation package is eligible for overtime pay calculation.</div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-bold mb-2">Statutory & Internal Deductions</label>
                                <div class="row g-2">
                                    @if(isset($deductionTypes) && $deductionTypes->count() > 0)
                                        @foreach($deductionTypes as $dt)
                                            <div class="col-md-4">
                                                <div class="form-check">
                                                    <input class="form-check-input comp-deduction-type-checkbox" type="checkbox" id="comp_dt_{{ $dt->id }}" name="deduction_type_ids[]" value="{{ $dt->id }}" checked>
                                                    <label class="form-check-label small" for="comp_dt_{{ $dt->id }}">{{ $dt->name }}</label>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="col-12 text-muted small">
                                            No deduction types configured. Manage them in <a href="{{ route('admin.deduction-types.index') }}" target="_blank">Deduction Types Master Data</a>.
                                        </div>
                                    @endif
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

    <!-- Edit Compensation Modal -->
    <div class="modal fade" id="editCompensationModal" tabindex="-1" aria-labelledby="editCompensationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="d-flex align-items-center">
                        <h5 class="modal-title mb-0" id="editCompensationModalLabel">Edit Compensation Package</h5>
                        <span id="edit_comp_status_badge" class="badge ms-2 d-none"></span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editCompensationForm">
                    <input type="hidden" id="edit_comp_id" name="id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="edit_comp_type" class="form-label small fw-bold">Rate Type <span class="text-danger">*</span></label>
                                <select id="edit_comp_type" name="type" class="form-select" required>
                                    <option value="Daily">Daily</option>
                                    <option value="Monthly">Monthly</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="edit_comp_basic" class="form-label small fw-bold">Basic Rate (₱) <span class="text-danger">*</span></label>
                                <input type="number" id="edit_comp_basic" name="basic" class="form-control" step="0.01" min="0" placeholder="0.00" required>
                            </div>

                            <div class="col-12">
                                <label for="edit_comp_basic_notes" class="form-label small fw-bold">Basic Notes</label>
                                <textarea id="edit_comp_basic_notes" name="basic_notes" class="form-control" rows="2" placeholder="Optional notes regarding the basic rate..."></textarea>
                            </div>

                            <div class="col-md-6">
                                <label for="edit_comp_allowance" class="form-label small fw-bold">Allowance (₱)</label>
                                <input type="number" id="edit_comp_allowance" name="allowance" class="form-control" step="0.01" min="0" placeholder="0.00">
                            </div>

                            <div class="col-md-6">
                                <label for="edit_comp_allowance_notes" class="form-label small fw-bold">Allowance Notes</label>
                                <textarea id="edit_comp_allowance_notes" name="allowance_notes" class="form-control" rows="1" placeholder="Optional notes regarding the allowance..."></textarea>
                            </div>

                            <div class="col-12">
                                <div class="p-3 bg-body-tertiary rounded border d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold small text-uppercase">Total Gross (Basic + Allowance)</div>
                                        <div class="small text-muted">Calculated automatically from basic rate and allowance</div>
                                    </div>
                                    <div class="text-end">
                                        <span class="fs-4 fw-bold text-primary" id="edit_comp_total_gross">₱ 0.00</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch p-0 pt-2">
                                    <div class="d-flex align-items-center">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="edit_comp_overtime" name="overtime" value="1">
                                        <label class="form-check-label fw-bold small" for="edit_comp_overtime">Eligible for Overtime (OT)</label>
                                    </div>
                                    <div class="form-text small text-muted ms-4">Check if this compensation package is eligible for overtime pay calculation.</div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-bold mb-2">Statutory & Internal Deductions</label>
                                <div class="row g-2">
                                    @if(isset($deductionTypes) && $deductionTypes->count() > 0)
                                        @foreach($deductionTypes as $dt)
                                            <div class="col-md-4">
                                                <div class="form-check">
                                                    <input class="form-check-input edit-comp-deduction-type-checkbox" type="checkbox" id="edit_comp_dt_{{ $dt->id }}" name="deduction_type_ids[]" value="{{ $dt->id }}">
                                                    <label class="form-check-label small" for="edit_comp_dt_{{ $dt->id }}">{{ $dt->name }}</label>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="col-12 text-muted small">
                                            No deduction types configured. Manage them in <a href="{{ route('admin.deduction-types.index') }}" target="_blank">Deduction Types Master Data</a>.
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="edit_comp_package_notes" class="form-label small fw-bold">Package Notes</label>
                                <textarea id="edit_comp_package_notes" name="package_notes" class="form-control" rows="2" placeholder="General remarks or notes for this package..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal" id="editModalCancelBtn">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="saveEditCompensationBtn">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Deduction Modal -->
    <div class="modal fade" id="createDeductionModal" tabindex="-1" aria-labelledby="createDeductionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createDeductionModalLabel">Add Employee Deduction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="createDeductionForm">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="deduction_type_id" class="form-label small fw-bold">Deduction Type <span class="text-danger">*</span></label>
                                <select id="deduction_type_id" name="deduction_type_id" class="form-select" required>
                                    <option value="" disabled selected>-- Select Deduction Type --</option>
                                    @php
                                        $activeDeductionTypes = isset($deductionTypes) ? $deductionTypes : \App\Models\DeductionType::active()->ordered()->get();
                                    @endphp
                                    @foreach($activeDeductionTypes as $dt)
                                        <option value="{{ $dt->id }}" 
                                            data-name="{{ $dt->name }}"
                                            data-disable-employer-share="{{ $dt->disable_employer_share ? '1' : '0' }}"
                                            @if(isset($dt->calculated_employee_amount)) data-amount-employee="{{ number_format($dt->calculated_employee_amount, 2, '.', '') }}" @endif
                                            @if(isset($dt->calculated_employer_amount)) data-amount-employer="{{ number_format($dt->calculated_employer_amount, 2, '.', '') }}" @endif>
                                            {{ $dt->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="deduction_amount_employee" class="form-label small fw-bold">Employee Share (₱) <span class="text-danger">*</span></label>
                                <input type="number" id="deduction_amount_employee" name="amount_employee" class="form-control" step="0.01" min="0" placeholder="0.00" required>
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="deduction_auto_calculate_employee_share" name="auto_calculate_employee_share" value="1">
                                    <label class="form-check-label small text-muted" for="deduction_auto_calculate_employee_share">
                                        Auto calculate in payroll
                                    </label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="deduction_amount_employer" class="form-label small fw-bold">Employer Share (₱)</label>
                                <input type="number" id="deduction_amount_employer" name="amount_employer" class="form-control" step="0.01" min="0" placeholder="0.00" value="0.00">
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="deduction_auto_calculate_employer_share" name="auto_calculate_employer_share" value="1">
                                    <label class="form-check-label small text-muted" for="deduction_auto_calculate_employer_share">
                                        Auto calculate in payroll
                                    </label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="deduction_status" class="form-label small fw-bold">Status <span class="text-danger">*</span></label>
                                <select id="deduction_status" name="status" class="form-select" required>
                                    <option value="Pending" selected>Pending Review</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                                <div class="form-text small text-muted">New deductions will be submitted for maker-checker review.</div>
                            </div>

                            <div class="col-12">
                                <label for="deduction_description" class="form-label small fw-bold">Description / Terms</label>
                                <textarea id="deduction_description" name="description" class="form-control" rows="2" placeholder="Optional notes regarding deduction schedule or purpose..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="saveDeductionBtn">Save Deduction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Deduction Modal -->
    <div class="modal fade" id="editDeductionModal" tabindex="-1" aria-labelledby="editDeductionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editDeductionModalLabel">Edit Employee Deduction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editDeductionForm">
                    <input type="hidden" id="edit_deduction_id" name="id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="edit_deduction_type_id" class="form-label small fw-bold">Deduction Type <span class="text-danger">*</span></label>
                                <select id="edit_deduction_type_id" name="deduction_type_id" class="form-select" required>
                                    <option value="" disabled>-- Select Deduction Type --</option>
                                    @foreach($activeDeductionTypes as $dt)
                                        <option value="{{ $dt->id }}" data-name="{{ $dt->name }}" data-disable-employer-share="{{ $dt->disable_employer_share ? '1' : '0' }}">{{ $dt->name }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" id="edit_deduction_type" name="type">
                            </div>

                            <div class="col-12">
                                <label for="edit_deduction_amount_employee" class="form-label small fw-bold">Employee Share (₱) <span class="text-danger">*</span></label>
                                <input type="number" id="edit_deduction_amount_employee" name="amount_employee" class="form-control" step="0.01" min="0" placeholder="0.00" required>
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="edit_deduction_auto_calculate_employee_share" name="auto_calculate_employee_share" value="1">
                                    <label class="form-check-label small text-muted" for="edit_deduction_auto_calculate_employee_share">
                                        Auto calculate in payroll
                                    </label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="edit_deduction_amount_employer" class="form-label small fw-bold">Employer Share (₱)</label>
                                <input type="number" id="edit_deduction_amount_employer" name="amount_employer" class="form-control" step="0.01" min="0" placeholder="0.00">
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="edit_deduction_auto_calculate_employer_share" name="auto_calculate_employer_share" value="1">
                                    <label class="form-check-label small text-muted" for="edit_deduction_auto_calculate_employer_share">
                                        Auto calculate in payroll
                                    </label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="edit_deduction_status" class="form-label small fw-bold">Status <span class="text-danger">*</span></label>
                                <select id="edit_deduction_status" name="status" class="form-select" required>
                                    <option value="Pending">Pending Review</option>
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                                <div class="form-text small text-muted">Saving edits will submit the updated deduction for review.</div>
                            </div>

                            <div class="col-12">
                                <label for="edit_deduction_description" class="form-label small fw-bold">Description / Terms</label>
                                <textarea id="edit_deduction_description" name="description" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="saveEditDeductionBtn">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
