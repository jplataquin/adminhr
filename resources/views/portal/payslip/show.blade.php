<x-portal-layout :title="'Payslip #' . $payslip->id">
    <div class="row g-4">
        <div class="col-12">
            <div class="card border">
                <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <a href="{{ route('portal.dashboard') }}" class="btn btn-outline-secondary btn-sm me-2">
                            <i class="bi bi-arrow-left"></i> Back to Dashboard
                        </a>
                        <span class="h5 mb-0 align-middle">
                            Payslip #{{ $payslip->id }} &mdash; {{ $record ? ($record->date_from->format('M d, Y') . ' — ' . $record->date_to->format('M d, Y')) : 'N/A' }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('portal.payslip.print', $payslip->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-printer me-1"></i> Print Payslip (1/4 A4)
                        </a>
                        <span class="badge bg-primary-subtle text-primary border border-primary fs-6">{{ $record->pay_type ?? 'Regular' }}</span>
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="row justify-content-center">
                        <div class="col-lg-10 col-xl-8">
                            <div class="card border p-4 shadow-sm">
                                <!-- Payslip Header -->
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                                    <div>
                                        <h4 class="fw-bold mb-1">EMPLOYEE PAYSLIP</h4>
                                        <div class="text-secondary small">
                                            Period: {{ $record ? ($record->date_from->format('M d, Y') . ' — ' . $record->date_to->format('M d, Y')) : 'N/A' }}
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-primary-subtle text-primary border border-primary fs-6">{{ $record->pay_type ?? 'Regular' }}</span>
                                    </div>
                                </div>

                                <!-- 1. Employee Details (Vertical Table) -->
                                <h6 class="text-uppercase text-secondary fw-bold small mb-2">Employee Information</h6>
                                <div class="table-responsive mb-4">
                                    <table class="table table-bordered align-middle mb-0">
                                        <tbody>
                                            <tr>
                                                <th class="bg-body-tertiary" style="width: 35%;">Employee Name</th>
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
                                                <th class="bg-body-tertiary">Rate Type</th>
                                                <td class="text-capitalize">{{ $record ? ($record->employee_rate_type ?: $record->rate_type) : '-' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- 2. Compensation & Earnings (Vertical Table) -->
                                <h6 class="text-uppercase text-secondary fw-bold small mb-2">Earnings &amp; Compensation</h6>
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
                                            <tr class="table-group-divider">
                                                <th class="bg-body-tertiary fw-bold text-primary">Total Gross Pay</th>
                                                <td class="font-mono fw-bold fs-5 text-primary">₱ {{ number_format($payslip->gross_pay, 2) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- 3. Deductions Breakdown (Vertical Table) -->
                                <h6 class="text-uppercase text-secondary fw-bold small mb-2">Itemized Deductions</h6>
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
                                                        <span class="font-mono text-deduction">₱ {{ number_format($ded->amount, 2) }}</span>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <th class="bg-body-tertiary" style="width: 35%;">Deductions</th>
                                                    <td class="text-secondary">No deductions applied for this cutoff.</td>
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
                                <h6 class="text-uppercase text-secondary fw-bold small mb-2">Net Pay Summary</h6>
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
        </div>
    </div>
</x-portal-layout>
