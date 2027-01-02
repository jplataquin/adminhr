<x-portal-layout :title="'My Leave Requests'">
    <div class="row g-4">
        <div class="col-12">
            <div class="card border">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div>
                            <h2 class="h4 mb-1">Leave Applications</h2>
                            <p class="text-secondary mb-0">
                                Apply for leaves, track approval progress, and review your leave history.
                            </p>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-md-end">
                                <span class="text-secondary small d-block">Available Balance</span>
                                <span class="fw-bold fs-5 text-primary">{{ $employee->yearly_leave_credits_formatted ?? '0' }} days</span>
                            </div>
                            <a href="{{ route('portal.leave.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                                <i class="bi bi-plus-circle"></i>
                                <span>Apply for Leave</span>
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

        <div class="col-12">
            <div class="card border">
                <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-calendar-range me-2 text-primary"></i>My Leave History</h5>
                    <span class="badge bg-secondary">{{ $leaveRequests->total() }} Applications</span>
                </div>
                <div class="card-body p-0">
                    @if($leaveRequests->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 text-nowrap">
                                <thead>
                                    <tr class="text-secondary small">
                                        <th class="ps-4">Leave Type</th>
                                        <th>Date Range</th>
                                        <th class="text-center">Days</th>
                                        <th>Status</th>
                                        <th>Filed Date</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($leaveRequests as $req)
                                        <tr class="cursor-pointer" onclick="window.location.href='{{ route('portal.leave.show', $req->id) }}'">
                                            <td class="ps-4">
                                                <div class="fw-semibold">{{ $req->leaveType?->name ?? 'Leave' }}</div>
                                                <small class="text-secondary">{{ $req->leaveType?->code }}</small>
                                            </td>
                                            <td>
                                                <i class="bi bi-calendar-event me-1 text-secondary"></i>
                                                {{ $req->start_date->format('M d, Y') }} &mdash; {{ $req->end_date->format('M d, Y') }}
                                            </td>
                                            <td class="text-center fw-bold">{{ (float) $req->days }}</td>
                                            <td>
                                                <span class="badge {{ $req->status_badge_class }}">
                                                    {{ $req->status_label }}
                                                </span>
                                            </td>
                                            <td class="text-secondary small">
                                                {{ $req->created_at->format('M d, Y h:i A') }}
                                            </td>
                                            <td class="text-end pe-4" onclick="event.stopPropagation()">
                                                <a href="{{ route('portal.leave.show', $req->id) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye me-1"></i> Track Status
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($leaveRequests->hasPages())
                            <div class="p-3 border-top">
                                {{ $leaveRequests->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-calendar-x display-4 text-secondary mb-3 d-block"></i>
                            <h5 class="fw-semibold">No Leave Applications Found</h5>
                            <p class="text-secondary mb-3">You have not submitted any leave applications yet.</p>
                            <a href="{{ route('portal.leave.create') }}" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Apply for Leave
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
