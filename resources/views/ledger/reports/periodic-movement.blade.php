<x-ledger-layout>
    <div id="pageDoc" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-calendar2-range text-primary fs-5"></i>
                <h3 class="h5 mb-0">Periodic Movement Report</h3>
            </div>
            <div>
                <a href="{{ route('ledger.reports') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back to Reports
                </a>
            </div>
        </div>

        <div class="card-body">
            <p class="text-secondary small mb-4">
                Configure your criteria below. Clicking <strong>Generate Report</strong> will open the movement calculations in a dedicated report page.
            </p>

            <!-- Filter Form: opens dedicated report page in new tab -->
            <form action="{{ route('ledger.reports.periodic-movement.generate') }}" method="GET" target="_blank" class="card bg-body-tertiary border-0 p-4 mb-4 shadow-sm">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="ledger_type_id" class="form-label small fw-bold">Ledger Type <span class="text-danger">*</span></label>
                        <select name="ledger_type_id" id="ledger_type_id" class="form-select" required>
                            <option value="">-- Select Ledger Type --</option>
                            @foreach($ledgerTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->text }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="date_from" class="form-label small fw-bold">From Date <span class="text-danger">*</span></label>
                        <input type="date" name="date_from" id="date_from" class="form-control" required>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="date_to" class="form-label small fw-bold">To Date <span class="text-danger">*</span></label>
                        <input type="date" name="date_to" id="date_to" class="form-control" required>
                    </div>

                    <div class="col-12 col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Generate Report
                        </button>
                    </div>

                    <div class="col-12 mt-3 pt-2 border-top">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="only_with_employee" id="only_with_employee" value="1">
                            <label class="form-check-label small fw-semibold user-select-none" for="only_with_employee">
                                Only accounts with mapped employee ID
                            </label>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-ledger-layout>
