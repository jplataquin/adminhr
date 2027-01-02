<x-portal-layout :title="'Leave Request Details'">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <!-- Header card -->
            <div class="card border mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge {{ $leaveRequest->status_badge_class }}">{{ $leaveRequest->status_label }}</span>
                                <h2 class="h4 mb-0">{{ $leaveRequest->leaveType?->name ?? 'Leave Request' }}</h2>
                            </div>
                            <p class="text-secondary mb-0 small">
                                Application Reference #{{ $leaveRequest->id }} &bull; Submitted on {{ $leaveRequest->created_at->format('M d, Y h:i A') }}
                            </p>
                        </div>
                        <div>
                            <a href="{{ route('portal.leave.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Back to History
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Visual Status Tracker / Timeline -->
            <div class="card border mb-4">
                <div class="card-header bg-body py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-diagram-3 me-2 text-primary"></i>Application Lifecycle Progress</h6>
                </div>
                <div class="card-body p-4">
                    @php
                        $isRejected = $leaveRequest->status === \App\Models\LeaveRequest::STATUS_REJECTED;
                        $isCancelled = $leaveRequest->status === \App\Models\LeaveRequest::STATUS_CANCELLED;
                        
                        // Stage progression flags
                        $step1Done = true; // Submitted
                        $step2Done = in_array($leaveRequest->status, [
                            \App\Models\LeaveRequest::STATUS_PENDING_ADMIN,
                            \App\Models\LeaveRequest::STATUS_APPROVED,
                            \App\Models\LeaveRequest::STATUS_ACTUALIZED
                        ]);
                        $step3Done = in_array($leaveRequest->status, [
                            \App\Models\LeaveRequest::STATUS_APPROVED,
                            \App\Models\LeaveRequest::STATUS_ACTUALIZED
                        ]);
                        $step4Done = ($leaveRequest->status === \App\Models\LeaveRequest::STATUS_ACTUALIZED);

                        // Stage active flags (for styling currently active stage)
                        $step1Active = ($leaveRequest->status === \App\Models\LeaveRequest::STATUS_PENDING_SUPERVISOR);
                        $step2Active = ($leaveRequest->status === \App\Models\LeaveRequest::STATUS_PENDING_ADMIN);
                        $step3Active = ($leaveRequest->status === \App\Models\LeaveRequest::STATUS_APPROVED);
                        $step4Active = $step4Done;
                    @endphp

                    @if($isRejected)
                        <div class="alert alert-danger mb-4">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="bi bi-x-circle-fill fs-5"></i>
                                <span class="fw-bold">Leave Application Rejected</span>
                            </div>
                            <p class="mb-0 small">
                                @if($leaveRequest->admin_remarks)
                                    Admin remarks: {{ $leaveRequest->admin_remarks }}
                                @elseif($leaveRequest->supervisor_remarks)
                                    Supervisor remarks: {{ $leaveRequest->supervisor_remarks }}
                                @else
                                    This application was not approved.
                                @endif
                            </p>
                        </div>
                    @endif

                    <div class="d-flex flex-column flex-md-row justify-content-between position-relative gap-4 text-center">
                        <!-- Step 1: Submission / Pending Supervisor -->
                        <div class="flex-fill">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center border mb-2 
                                {{ $step1Done ? ($step1Active ? 'border-warning text-warning bg-body' : 'border-success text-success bg-body') : 'border-secondary text-secondary bg-body' }}" 
                                style="width: 48px; height: 48px;">
                                @if($step2Done || $step3Done || $step4Done)
                                    <i class="bi bi-check-lg fs-4"></i>
                                @elseif($step1Active)
                                    <i class="bi bi-hourglass-split fs-4"></i>
                                @else
                                    <i class="bi bi-file-earmark-check fs-5"></i>
                                @endif
                            </div>
                            <div class="fw-bold small">1. Supervisor Review</div>
                            <div class="text-secondary small">
                                @if($step2Done || $step3Done || $step4Done)
                                    <span class="text-success">Approved</span>
                                @elseif($step1Active)
                                    <span class="text-warning">Pending Review</span>
                                @else
                                    <span>Submitted</span>
                                @endif
                            </div>
                        </div>

                        <!-- Step 2: Pending Admin -->
                        <div class="flex-fill">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center border mb-2 
                                {{ $step2Done ? ($step2Active ? 'border-info text-info bg-body' : 'border-success text-success bg-body') : 'border-secondary text-secondary bg-body opacity-50' }}" 
                                style="width: 48px; height: 48px;">
                                @if($step3Done || $step4Done)
                                    <i class="bi bi-check-lg fs-4"></i>
                                @elseif($step2Active)
                                    <i class="bi bi-hourglass-split fs-4"></i>
                                @else
                                    <i class="bi bi-shield-check fs-5"></i>
                                @endif
                            </div>
                            <div class="fw-bold small">2. Admin Review</div>
                            <div class="text-secondary small">
                                @if($step3Done || $step4Done)
                                    <span class="text-success">Approved</span>
                                @elseif($step2Active)
                                    <span class="text-info">In Review</span>
                                @else
                                    <span>Pending</span>
                                @endif
                            </div>
                        </div>

                        <!-- Step 3: Approved -->
                        <div class="flex-fill">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center border mb-2 
                                {{ $step3Done ? ($step3Active ? 'border-primary text-primary bg-body' : 'border-success text-success bg-body') : 'border-secondary text-secondary bg-body opacity-50' }}" 
                                style="width: 48px; height: 48px;">
                                @if($step4Done)
                                    <i class="bi bi-check-lg fs-4"></i>
                                @elseif($step3Active)
                                    <i class="bi bi-calendar-check fs-4"></i>
                                @else
                                    <i class="bi bi-calendar-check fs-5"></i>
                                @endif
                            </div>
                            <div class="fw-bold small">3. Approved Leave</div>
                            <div class="text-secondary small">
                                @if($step3Done)
                                    <span class="text-primary">Authorized</span>
                                @else
                                    <span>Pending</span>
                                @endif
                            </div>
                        </div>

                        <!-- Step 4: Done / Actualized -->
                        <div class="flex-fill">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center border mb-2 
                                {{ $step4Done ? 'border-success text-success bg-body' : 'border-secondary text-secondary bg-body opacity-50' }}" 
                                style="width: 48px; height: 48px;">
                                @if($step4Done)
                                    <i class="bi bi-check2-all fs-4"></i>
                                @else
                                    <i class="bi bi-check-circle fs-5"></i>
                                @endif
                            </div>
                            <div class="fw-bold small">4. Done (Actualized)</div>
                            <div class="text-secondary small">
                                @if($step4Done)
                                    <span class="text-success">Finalized ({{ (float)$leaveRequest->actualized_days }} days)</span>
                                @else
                                    <span>Awaiting Return</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Leave Card -->
            <div class="card border mb-4">
                <div class="card-header bg-body py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-info-circle me-2 text-primary"></i>Application Summary</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Leave Category:</span>
                            <span class="fw-semibold fs-6">{{ $leaveRequest->leaveType?->name }} ({{ $leaveRequest->leaveType?->code }})</span>
                            <span class="badge {{ $leaveRequest->leaveType?->is_paid ? 'bg-success-subtle text-success border border-success' : 'bg-secondary' }} ms-1">
                                {{ $leaveRequest->leaveType?->is_paid ? 'Paid Leave' : 'Unpaid Leave' }}
                            </span>
                        </div>

                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Requested Days:</span>
                            <span class="fw-bold fs-5 text-primary">{{ (float) $leaveRequest->days }} days</span>
                        </div>

                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Inclusive Dates:</span>
                            <span class="fw-semibold">
                                {{ $leaveRequest->start_date->format('F d, Y') }} &mdash; {{ $leaveRequest->end_date->format('F d, Y') }}
                            </span>
                        </div>

                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Reporting Supervisor:</span>
                            <span class="fw-semibold">{{ $leaveRequest->supervisor?->full_name ?? ($employee->effective_supervisor?->full_name ?? 'Direct Admin Review') }}</span>
                        </div>

                        <div class="col-12">
                            <span class="text-secondary small d-block">Reason for Application:</span>
                            <div class="p-3 border rounded bg-body mt-1">
                                {{ $leaveRequest->reason }}
                            </div>
                        </div>

                        @if($leaveRequest->supervisor_remarks)
                            <div class="col-12">
                                <span class="text-secondary small d-block">Supervisor Remarks:</span>
                                <div class="p-3 border rounded bg-body mt-1 border-warning">
                                    <div class="small fw-semibold text-warning mb-1">
                                        Reviewed by: {{ $leaveRequest->supervisor?->full_name }} 
                                        @if($leaveRequest->supervisor_action_at)
                                            ({{ $leaveRequest->supervisor_action_at->format('M d, Y h:i A') }})
                                        @endif
                                    </div>
                                    <div>{{ $leaveRequest->supervisor_remarks }}</div>
                                </div>
                            </div>
                        @endif

                        @if($leaveRequest->admin_remarks)
                            <div class="col-12">
                                <span class="text-secondary small d-block">Admin Remarks:</span>
                                <div class="p-3 border rounded bg-body mt-1 border-info">
                                    <div class="small fw-semibold text-info mb-1">
                                        Reviewed by: {{ $leaveRequest->admin?->name ?? 'Administrator' }} 
                                        @if($leaveRequest->admin_action_at)
                                            ({{ $leaveRequest->admin_action_at->format('M d, Y h:i A') }})
                                        @endif
                                    </div>
                                    <div>{{ $leaveRequest->admin_remarks }}</div>
                                </div>
                            </div>
                        @endif

                        @if($leaveRequest->status === \App\Models\LeaveRequest::STATUS_ACTUALIZED)
                            <div class="col-12">
                                <span class="text-secondary small d-block">Leave Actualization Details:</span>
                                <div class="p-3 border rounded bg-body mt-1 border-success">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small fw-bold text-success">
                                            Actualized on {{ $leaveRequest->actualized_at?->format('M d, Y h:i A') }}
                                        </span>
                                        <span class="badge bg-success-subtle text-success border border-success">
                                            Final Deducted Days: {{ (float) $leaveRequest->actualized_days }}
                                        </span>
                                    </div>
                                    @if($leaveRequest->actualized_remarks)
                                        <div class="small mt-2">{{ $leaveRequest->actualized_remarks }}</div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
