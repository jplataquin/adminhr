<x-portal-layout :title="'Employee Dashboard'">
    <div class="row g-4">
        <div class="col-12">
            <div class="card border">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div>
                            <h2 class="h4 mb-1">Welcome back, {{ $employee->full_name }}</h2>
                            <p class="text-secondary mb-0">
                                {{ $employee->position?->name ?? 'Employee' }} &bull; {{ $employee->department?->name ?? 'General' }}
                            </p>
                        </div>
                        @if($isSupervisor)
                            <div>
                                <a href="{{ route('supervisor.dashboard') }}" class="btn btn-primary d-flex align-items-center gap-2">
                                    <i class="bi bi-people-fill"></i>
                                    <span>Supervisor Portal</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Overview Cards -->
        <div class="col-md-4">
            <div class="card border h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle p-3 border bg-body d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="bi bi-calendar2-check text-primary fs-5"></i>
                            </div>
                            <div>
                                <span class="text-secondary small">Leave Credits</span>
                                <h4 class="mb-0 fw-bold">{{ $employee->yearly_leave_credits_formatted ?? '0' }} days</h4>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3 pt-2 border-top">
                        <a href="{{ route('portal.leave.create') }}" class="btn btn-sm btn-outline-primary flex-fill">
                            <i class="bi bi-plus-circle me-1"></i> Apply
                        </a>
                        <a href="{{ route('portal.leave.index') }}" class="btn btn-sm btn-outline-secondary flex-fill">
                            <i class="bi bi-clock-history me-1"></i> History
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle p-3 border bg-body d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-person-check text-success fs-5"></i>
                        </div>
                        <div>
                            <span class="text-secondary small">Employment Status</span>
                            <h4 class="mb-0 fw-bold">{{ \App\Models\Employee::employment_status_options($employee->employment_status) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle p-3 border bg-body d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-clock-history text-info fs-5"></i>
                        </div>
                        <div>
                            <span class="text-secondary small">Tenure</span>
                            <h4 class="mb-0 fw-bold">{{ $employee->tenure_formatted ?? 'N/A' }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Available Payslips Section -->
        <div class="col-12" id="available-payslips">
            <div class="card border">
                <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 fw-bold"><i class="bi bi-receipt me-2 text-primary"></i>Available Payslips</h5>
                        <small class="text-secondary">Official approved payslips for your account</small>
                    </div>
                    @if($payslips->isNotEmpty())
                        <span class="badge bg-primary-subtle text-primary border border-primary">
                            {{ $payslips->count() }} Available
                        </span>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($payslips->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 text-nowrap" style="width: max-content; min-width: 100%;">
                                <thead class="table-dark text-nowrap">
                                    <tr>
                                        <th>Cutoff Period</th>
                                        <th>Pay Type</th>
                                        <th class="text-end">Gross Pay</th>
                                        <th class="text-end">Deductions</th>
                                        <th class="text-end">Net Take-Home Pay</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="text-nowrap">
                                    @foreach($payslips as $payslip)
                                        @php
                                            $record = $payslip->payrollRecord;
                                            $period = $record ? ($record->date_from->format('M d, Y') . ' — ' . $record->date_to->format('M d, Y')) : 'N/A';
                                            $showUrl = route('portal.payslip.show', $payslip->id);
                                            $printUrl = route('portal.payslip.print', $payslip->id);
                                        @endphp
                                        <tr class="cursor-pointer" onclick="window.location.href='{{ $showUrl }}'">
                                            <td>
                                                <div class="fw-semibold">{{ $period }}</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary border border-primary">{{ $record->pay_type ?? 'Regular' }}</span>
                                            </td>
                                            <td class="text-end font-mono text-primary fw-semibold">₱ {{ number_format($payslip->gross_pay, 2) }}</td>
                                            <td class="text-end font-mono text-deduction">₱ {{ number_format($payslip->total_employee_deductions, 2) }}</td>
                                            <td class="text-end font-mono text-success fw-bold fs-6">₱ {{ number_format($payslip->net_pay, 2) }}</td>
                                            <td class="text-center" onclick="event.stopPropagation()">
                                                <a href="{{ $showUrl }}" class="btn btn-sm btn-outline-primary me-1">
                                                    <i class="bi bi-eye me-1"></i> View Payslip
                                                </a>
                                                <a href="{{ $printUrl }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Payslip (1/4 A4)">
                                                    <i class="bi bi-printer"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-receipt display-4 text-secondary mb-3 d-block"></i>
                            <h5 class="fw-semibold">No Payslips Available Yet</h5>
                            <p class="text-secondary mb-0">Your approved payslips will appear here once payroll is processed.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
