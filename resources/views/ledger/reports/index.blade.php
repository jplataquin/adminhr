<x-ledger-layout>
    <div id="pageDoc" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-bar-chart-line text-primary fs-5"></i>
                <h3 class="h5 mb-0">Ledger Reporting Dashboard</h3>
            </div>
            <div>
                <a href="{{ route('ledger') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back to Accounts
                </a>
            </div>
        </div>

        <div class="card-body">
            <p class="text-secondary small mb-4">
                Select a report to generate summaries and analytical movements for your ledger records.
            </p>

            <div class="row g-4">
                <!-- Periodic Movement Report Card -->
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100 border-0 shadow-sm cursor-pointer hover-shadow">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="rounded-3 p-3 bg-primary-subtle text-primary fs-4 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                        <i class="bi bi-calendar2-range"></i>
                                    </div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Active</span>
                                </div>
                                <h4 class="h5 fw-bold mb-2">Periodic Movement Report</h4>
                                <p class="text-secondary small mb-0">
                                    Track, filter, and inspect movement records across defined time periods.
                                </p>
                            </div>

                            <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                                <a href="{{ route('ledger.reports.periodic-movement') }}" class="btn btn-primary btn-sm" id="btnOpenPeriodicMovement">
                                    Generate Report <i class="bi bi-chevron-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-ledger-layout>
