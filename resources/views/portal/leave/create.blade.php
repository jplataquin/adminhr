<x-portal-layout :title="'Apply for Leave'">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border">
                <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 fw-bold"><i class="bi bi-file-earmark-plus me-2 text-primary"></i>Leave Application Form</h5>
                        <small class="text-secondary">Please fill in your leave details accurately.</small>
                    </div>
                    <a href="{{ route('portal.leave.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger mb-4">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="alert alert-secondary mb-4 border d-flex justify-content-between align-items-center">
                        <div>
                            <span class="d-block small text-secondary">Current Leave Credits Available:</span>
                            <span class="fw-bold fs-5 text-primary">{{ $employee->yearly_leave_credits_formatted ?? '0' }} days</span>
                        </div>
                        <div class="text-end">
                            <span class="d-block small text-secondary">Reporting Supervisor:</span>
                            <span class="fw-semibold">{{ $employee->effective_supervisor?->full_name ?? 'Direct Admin Review' }}</span>
                        </div>
                    </div>

                    <form action="{{ route('portal.leave.store') }}" method="POST" x-data="{
                        startDate: '{{ old('start_date', date('Y-m-d')) }}',
                        endDate: '{{ old('end_date', date('Y-m-d')) }}',
                        days: {{ old('days', 1) }},
                        calculateDays() {
                            if (!this.startDate || !this.endDate) return;
                            const start = new Date(this.startDate);
                            const end = new Date(this.endDate);
                            if (end < start) {
                                this.days = 0;
                                return;
                            }
                            let count = 0;
                            let cur = new Date(start);
                            while (cur <= end) {
                                const dayOfWeek = cur.getDay();
                                if (dayOfWeek !== 0 && dayOfWeek !== 6) { // Weekdays
                                    count++;
                                }
                                cur.setDate(cur.getDate() + 1);
                            }
                            this.days = Math.max(count, 1);
                        }
                    }">
                        @csrf

                        <div class="mb-3">
                            <label for="leave_type_id" class="form-label fw-semibold">Leave Type <span class="text-danger">*</span></label>
                            <select name="leave_type_id" id="leave_type_id" class="form-select @error('leave_type_id') is-invalid @enderror" required>
                                <option value="">-- Select Leave Type --</option>
                                @foreach($leaveTypes as $type)
                                    <option value="{{ $type->id }}" {{ old('leave_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }} ({{ $type->code }}) {{ $type->is_paid ? '• Paid' : '• Unpaid' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('leave_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label for="start_date" class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" id="start_date" 
                                    x-model="startDate" 
                                    @change="calculateDays()"
                                    class="form-control @error('start_date') is-invalid @enderror" required>
                                @error('start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-5">
                                <label for="end_date" class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" id="end_date" 
                                    x-model="endDate" 
                                    @change="calculateDays()"
                                    class="form-control @error('end_date') is-invalid @enderror" required>
                                @error('end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-2">
                                <label for="days" class="form-label fw-semibold">Days <span class="text-danger">*</span></label>
                                <input type="number" step="0.5" min="0.5" name="days" id="days" 
                                    x-model="days" 
                                    class="form-control text-center @error('days') is-invalid @enderror" required>
                                @error('days')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="reason" class="form-label fw-semibold">Reason for Leave <span class="text-danger">*</span></label>
                            <textarea name="reason" id="reason" rows="4" 
                                class="form-control @error('reason') is-invalid @enderror" 
                                placeholder="State clearly the reason for this leave request..." required>{{ old('reason') }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('portal.leave.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary d-flex align-items-center gap-2">
                                <i class="bi bi-send"></i>
                                <span>Submit Leave Application</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
