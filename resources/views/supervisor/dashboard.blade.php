<x-portal-layout :title="'Supervisor Dashboard'">
    <div class="row g-4">
        <div class="col-12">
            <div class="card border border-primary border-opacity-25">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-primary">Supervisor Mode</span>
                                <h2 class="h4 mb-0">Supervisor Portal</h2>
                            </div>
                            <p class="text-secondary mb-0">
                                Logged in as: <span class="fw-semibold">{{ $supervisor->full_name }}</span> &bull; 
                                Subordinates under supervision: <span class="badge bg-secondary">{{ $subordinates->count() }}</span>
                            </p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('supervisor.leave.index') }}" class="btn btn-primary d-flex align-items-center gap-2">
                                <i class="bi bi-calendar-check"></i>
                                <span>Leave Approvals</span>
                            </a>
                            <a href="{{ route('portal.dashboard') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                                <i class="bi bi-arrow-left"></i>
                                <span>Switch to Employee View</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Subordinates Section -->
        <div class="col-12">
            <div class="card border">
                <div class="card-header border-bottom bg-body py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 h6 fw-bold">
                        <i class="bi bi-people me-2"></i>My Subordinates
                    </h5>
                    <span class="badge bg-body-secondary text-secondary-emphasis">{{ $subordinates->count() }} Subordinates</span>
                </div>
                <div class="card-body p-0">
                    @if($subordinates->isEmpty())
                        <div class="p-5 text-center text-secondary">
                            <i class="bi bi-person-x display-5 d-block mb-2"></i>
                            <p class="mb-0">You currently do not have any subordinates assigned to you.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr class="text-secondary small">
                                        <th class="ps-4">Employee</th>
                                        <th>Position</th>
                                        <th>Department</th>
                                        <th>Duty Status</th>
                                        <th>Employment Status</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($subordinates as $subordinate)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rounded-circle border bg-body d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                                        <i class="bi bi-person text-secondary"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold">{{ $subordinate->full_name }}</div>
                                                        <div class="text-secondary small">{{ $subordinate->email ?? 'No email' }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ $subordinate->position?->name ?? 'N/A' }}</td>
                                            <td>{{ $subordinate->department?->name ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-body-secondary text-secondary-emphasis">
                                                    {{ \App\Models\Employee::duty_status_options($subordinate->duty_status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-body-secondary text-secondary-emphasis">
                                                    {{ \App\Models\Employee::employment_status_options($subordinate->employment_status) }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-sm btn-outline-secondary" disabled title="Dedicated Subordinate Actions Coming Soon">
                                                    <i class="bi bi-three-dots"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
