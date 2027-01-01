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

        <div class="col-12">
            <div class="card border">
                <div class="card-body p-4 text-center py-5">
                    <i class="bi bi-hourglass-split display-4 text-secondary mb-3"></i>
                    <h5>Upcoming Employee Services</h5>
                    <p class="text-secondary mb-0">Viewing payslips, submitting leave requests, and more will be available soon.</p>
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
