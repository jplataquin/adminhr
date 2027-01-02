<x-portal-layout :title="'Supervisor - Leave Approvals'">
    <div class="row g-4">
        <div class="col-12">
            <div class="card border border-primary border-opacity-25">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-primary">Supervisor Mode</span>
                                <h2 class="h4 mb-0">Leave Approvals & Actualization</h2>
                            </div>
                            <p class="text-secondary mb-0">
                                Review pending leave requests from your subordinates and actualize approved leaves upon employee return.
                            </p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('supervisor.dashboard') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-people me-1"></i> Subordinates
                            </a>
                            <a href="{{ route('portal.dashboard') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Employee Portal
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="col-12">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="col-12">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        <div class="col-12">
            <div class="card border">
                <div class="card-header bg-body py-3 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                    <ul class="nav nav-pills card-header-pills">
                        <li class="nav-item">
                            <a class="nav-link {{ $status === 'all' ? 'active' : '' }}" href="{{ route('supervisor.leave.index', ['status' => 'all']) }}">
                                All
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $status === 'pending' ? 'active' : '' }}" href="{{ route('supervisor.leave.index', ['status' => 'pending']) }}">
                                Pending Approval
                                @if($pendingCount > 0)
                                    <span class="badge bg-warning text-dark ms-1">{{ $pendingCount }}</span>
                                @endif
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $status === 'approved' ? 'active' : '' }}" href="{{ route('supervisor.leave.index', ['status' => 'approved']) }}">
                                Ready to Actualize
                                @if($actualizableCount > 0)
                                    <span class="badge bg-success ms-1">{{ $actualizableCount }}</span>
                                @endif
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $status === 'actualized' ? 'active' : '' }}" href="{{ route('supervisor.leave.index', ['status' => 'actualized']) }}">
                                Actualized (Done)
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    @if($leaveRequests->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 text-nowrap">
                                <thead>
                                    <tr class="text-secondary small">
                                        <th class="ps-4">Employee</th>
                                        <th>Leave Type</th>
                                        <th>Date Range</th>
                                        <th class="text-center">Days</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($leaveRequests as $req)
                                        <tr class="cursor-pointer" onclick="window.location.href='{{ route('supervisor.leave.show', $req->id) }}'">
                                            <td class="ps-4">
                                                <div class="fw-semibold">{{ $req->employee?->full_name }}</div>
                                                <small class="text-secondary">{{ $req->employee?->position?->name ?? 'Employee' }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $req->leaveType?->name }}</div>
                                                <small class="text-secondary">{{ $req->leaveType?->is_paid ? 'Paid' : 'Unpaid' }}</small>
                                            </td>
                                            <td>
                                                {{ $req->start_date->format('M d, Y') }} &mdash; {{ $req->end_date->format('M d, Y') }}
                                            </td>
                                            <td class="text-center fw-bold">{{ (float) $req->days }}</td>
                                            <td>
                                                <span class="badge {{ $req->status_badge_class }}">
                                                    {{ $req->status_label }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-4" onclick="event.stopPropagation()">
                                                <a href="{{ route('supervisor.leave.show', $req->id) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye me-1"></i> Review
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($leaveRequests->hasPages())
                            <div class="p-3 border-top">
                                {{ $leaveRequests->appends(['status' => $status])->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-inbox display-4 text-secondary mb-3 d-block"></i>
                            <h5 class="fw-semibold">No Leave Requests Found</h5>
                            <p class="text-secondary mb-0">No subordinate requests found for the selected filter.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
