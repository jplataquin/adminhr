<x-app-layout>
    <div id="payroll_separation_display" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <div>
                <a href="{{ route('payroll') }}" class="btn btn-outline-secondary btn-sm me-2">
                    <i class="bi bi-arrow-left"></i> Back to Payroll
                </a>
                <span class="h5 mb-0 align-middle">Separation Pay #{{ $record->id }}</span>
            </div>
            <div>
                @php
                    $statusBadgeClass = match(strtoupper($record->status)) {
                        'DRAFT'    => 'bg-secondary',
                        'PENDING'  => 'bg-warning text-dark',
                        'APPROVED' => 'bg-success',
                        'REJECTED' => 'bg-danger',
                        default    => 'bg-secondary',
                    };
                @endphp
                <span class="badge {{ $statusBadgeClass }} text-uppercase">{{ $record->status }}</span>
            </div>
        </div>

        @include('payroll.display.partials.record-info')
    </div>

    @include('payroll.display.partials.employees-or-entries')
</x-app-layout>
