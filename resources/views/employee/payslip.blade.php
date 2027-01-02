<x-app-layout>
    <style>
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }
            nav, .navbar, .btn, .card-header, header {
                display: none !important;
            }
            #employee_payslip_display {
                border: none !important;
                margin: 0 !important;
                box-shadow: none !important;
            }
            #printable-payslip {
                border: 1px solid #dee2e6 !important;
                box-shadow: none !important;
                padding: 1.5rem !important;
                max-width: 100% !important;
                width: 100% !important;
            }
        }
    </style>

    <div id="employee_payslip_display" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <a href="{{ route('employees.display', $employee->id) }}?tab=payslip" class="btn btn-outline-secondary btn-sm me-2">
                    <i class="bi bi-arrow-left"></i> Back to Employee Record
                </a>
                <span class="h5 mb-0 align-middle">
                    Payslip #{{ $payslip->id }} &mdash; {{ $employee->full_name }}
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('employee.payslip.print', [$employee->id, $payslip->id]) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-printer me-1"></i> Print Payslip
                </a>
                @if($record)
                    <a href="{{ route('payroll.display', $record->id) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                        <i class="bi bi-table me-1"></i> Full Payroll Sheet
                    </a>
                @endif
                @if($record)
                    @php
                        $statusBadgeClass = match(strtoupper($record->status)) {
                            'APPROVED' => 'bg-success',
                            'REJECTED' => 'bg-danger',
                            'DRAFT'    => 'bg-secondary',
                            default    => 'bg-warning text-dark',
                        };
                    @endphp
                    <span class="badge {{ $statusBadgeClass }} text-uppercase fs-6">{{ $record->status }}</span>
                @endif
            </div>
        </div>

        <div class="card-body p-4">
            <div class="row justify-content-center">
                <div class="col-lg-10 col-xl-8">
                    <div class="card border p-4 shadow-sm" id="printable-payslip">
                        <!-- Payslip Header -->
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                            <div>
                                <h4 class="fw-bold mb-1">EMPLOYEE PAYSLIP</h4>
                                <div class="text-muted small">
                                    Period: {{ $record ? ($record->date_from->format('M d, Y') . ' — ' . $record->date_to->format('M d, Y')) : 'N/A' }}
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary-subtle text-primary border border-primary fs-6">{{ $record->pay_type ?? 'Regular' }}</span>
                                <div class="text-muted small mt-1">Payroll Record #{{ $record->id ?? '-' }}</div>
                            </div>
                        </div>

                        <!-- 1. Employee Details (Vertical Table) -->
                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Employee Information</h6>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered align-middle mb-0">
                                <tbody>
                                    <tr>
                                        <th class="bg-body-tertiary" style="width: 35%;">Employee ID</th>
                                        <td>#{{ $employee->id }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-body-tertiary">Employee Name</th>
                                        <td class="fw-semibold">{{ $employee->full_name }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-body-tertiary">Position</th>
                                        <td>{{ $employee->position?->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-body-tertiary">Department</th>
                                        <td>{{ $employee->department?->name ?? '-' }}</td>
                                    </tr>
                                    @if($employee->division)
                                        <tr>
                                            <th class="bg-body-tertiary">Division</th>
                                            <td>{{ $employee->division->name }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <th class="bg-body-tertiary">Employment Status</th>
                                        <td><span class="badge bg-secondary">{{ $employee->employment_status }}</span></td>
                                    </tr>
                                    @if($record)
                                        <tr>
                                            <th class="bg-body-tertiary">Rate Type</th>
                                            <td class="text-capitalize">{{ $record->employee_rate_type ?: $record->rate_type }}</td>
                                        </tr>
                                        @if(strtolower($record->employee_rate_type ?: $record->rate_type) === 'monthly' && $record->calculation_type)
                                            <tr>
                                                <th class="bg-body-tertiary">Calculation Mode</th>
                                                <td>{{ $record->calculation_type }}</td>
                                            </tr>
                                        @endif
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        <!-- 2. Compensation & Earnings (Vertical Table) -->
                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Earnings &amp; Compensation</h6>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered align-middle mb-0">
                                <tbody>
                                    <tr>
                                        <th class="bg-body-tertiary" style="width: 35%;">Rate / Basic Salary</th>
                                        <td class="font-mono">₱ {{ number_format($payslip->gross_basic, 2) }}</td>
                                    </tr>
                                    @if($payslip->half_basic !== null)
                                        <tr>
                                            <th class="bg-body-tertiary">Half Basic (Cutoff)</th>
                                            <td class="font-mono">₱ {{ number_format($payslip->half_basic, 2) }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <th class="bg-body-tertiary">Allowance</th>
                                        <td class="font-mono">₱ {{ number_format($payslip->gross_allowance, 2) }}</td>
                                    </tr>
                                    @if($payslip->half_allowance !== null)
                                        <tr>
                                            <th class="bg-body-tertiary">Half Allowance (Cutoff)</th>
                                            <td class="font-mono">₱ {{ number_format($payslip->half_allowance, 2) }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <th class="bg-body-tertiary">
                                            {{ ($record && strtolower($record->employee_rate_type ?: $record->rate_type) === 'monthly') ? 'Days Absent' : 'Days Worked' }}
                                        </th>
                                        <td class="font-mono">{{ number_format($payslip->days, 1) }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-body-tertiary">Net Basic Pay</th>
                                        <td class="font-mono fw-semibold">₱ {{ number_format($payslip->net_basic, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-body-tertiary">Overtime Pay</th>
                                        <td class="font-mono">₱ {{ number_format($payslip->net_overtime, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-body-tertiary">Net Allowance</th>
                                        <td class="font-mono">₱ {{ number_format($payslip->net_allowance, 2) }}</td>
                                    </tr>
                                    @if($payslip->taxable_income !== null)
                                        <tr>
                                            <th class="bg-body-tertiary">Taxable Income</th>
                                            <td class="font-mono text-secondary">₱ {{ number_format($payslip->taxable_income, 2) }}</td>
                                        </tr>
                                    @endif
                                    <tr class="table-group-divider">
                                        <th class="bg-body-tertiary fw-bold text-primary">Total Gross Pay</th>
                                        <td class="font-mono fw-bold fs-5 text-primary">₱ {{ number_format($payslip->gross_pay, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- 3. Deductions Breakdown (Vertical Table) -->
                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Itemized Deductions</h6>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered align-middle mb-0">
                                <tbody>
                                    @forelse($payslip->deductions as $ded)
                                        @php
                                            $dType = $ded->employeeDeduction?->deductionType;
                                            $dName = $dType?->name ?? 'Deduction #' . $ded->id;
                                        @endphp
                                        <tr>
                                            <th class="bg-body-tertiary" style="width: 35%;">
                                                {{ $dName }}
                                            </th>
                                            <td>
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                                                    <span class="font-mono text-deduction">₱ {{ number_format($ded->amount, 2) }}</span>
                                                    @if((float)$ded->amount_employer > 0)
                                                        <span class="text-muted small">(Employer Share: ₱ {{ number_format($ded->amount_employer, 2) }})</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <th class="bg-body-tertiary" style="width: 35%;">Deductions</th>
                                            <td class="text-muted">No deductions applied for this cutoff.</td>
                                        </tr>
                                    @endforelse
                                    <tr class="table-group-divider">
                                        <th class="bg-body-tertiary fw-bold text-deduction">Total Deductions</th>
                                        <td class="font-mono fw-bold fs-5 text-deduction">₱ {{ number_format($payslip->total_employee_deductions, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- 4. Summary & Net Take-Home Pay (Vertical Table) -->
                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Net Pay Summary</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
                                <tbody>
                                    <tr>
                                        <th class="bg-body-tertiary" style="width: 35%;">Gross Pay</th>
                                        <td class="font-mono fw-semibold text-primary">₱ {{ number_format($payslip->gross_pay, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-body-tertiary">Total Deductions</th>
                                        <td class="font-mono text-deduction">(-) ₱ {{ number_format($payslip->total_employee_deductions, 2) }}</td>
                                    </tr>
                                    <tr class="border-top border-success border-2">
                                        <th class="bg-body-tertiary fw-bold fs-5 text-success">NET TAKE-HOME PAY</th>
                                        <td class="font-mono fw-bold fs-4 text-success">₱ {{ number_format($payslip->net_pay, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
