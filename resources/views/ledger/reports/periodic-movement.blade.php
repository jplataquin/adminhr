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
            <!-- Filter Form -->
            <form action="{{ route('ledger.reports.periodic-movement') }}" method="GET" class="card bg-body-tertiary border-0 p-3 mb-4 shadow-sm">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="ledger_type_id" class="form-label small fw-bold">Ledger Type <span class="text-danger">*</span></label>
                        <select name="ledger_type_id" id="ledger_type_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Ledger Type --</option>
                            @foreach($ledgerTypes as $type)
                                <option value="{{ $type->id }}" {{ request('ledger_type_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->text }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="date_from" class="form-label small fw-bold">From Date <span class="text-danger">*</span></label>
                        <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" required>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="date_to" class="form-label small fw-bold">To Date <span class="text-danger">*</span></label>
                        <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" required>
                    </div>

                    <div class="col-12 col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-play-fill me-1"></i>Generate Report
                        </button>
                    </div>
                </div>
            </form>

            <!-- Report Results Table -->
            @if(request()->filled(['ledger_type_id', 'date_from', 'date_to']))
                @if($reportData && $reportData->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th scope="col">Ledger Account Name</th>
                                    <th scope="col" class="text-end">Previous Balance</th>
                                    <th scope="col" class="text-end">Increased this Period (Credit)</th>
                                    <th scope="col" class="text-end">Decreased this Period (Debit)</th>
                                    <th scope="col" class="text-end">Total Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $sumPrev = 0;
                                    $sumCredit = 0;
                                    $sumDebit = 0;
                                    $sumTotal = 0;
                                @endphp
                                @foreach($reportData as $row)
                                    @php
                                        $sumPrev += $row['prev_balance'];
                                        $sumCredit += $row['credit'];
                                        $sumDebit += $row['debit'];
                                        $sumTotal += $row['total'];
                                    @endphp
                                    <tr>
                                        <td class="fw-semibold">{{ $row['account_name'] }}</td>
                                        <td class="text-end">{{ number_format($row['prev_balance'], 2) }}</td>
                                        <td class="text-end text-success">+{{ number_format($row['credit'], 2) }}</td>
                                        <td class="text-end text-danger">-{{ number_format($row['debit'], 2) }}</td>
                                        <td class="text-end fw-bold">{{ number_format($row['total'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-group-divider fw-bold">
                                <tr>
                                    <td>Total</td>
                                    <td class="text-end">{{ number_format($sumPrev, 2) }}</td>
                                    <td class="text-end text-success">+{{ number_format($sumCredit, 2) }}</td>
                                    <td class="text-end text-danger">-{{ number_format($sumDebit, 2) }}</td>
                                    <td class="text-end">{{ number_format($sumTotal, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @else
                    <div class="text-center py-5 text-secondary">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        <p class="mb-0">No records found for the selected ledger type and period.</p>
                    </div>
                @endif
            @else
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-filter-circle fs-2 d-block mb-2"></i>
                    <p class="mb-0">Please select the Ledger Type and Date range, then click "Generate Report" to view the data.</p>
                </div>
            @endif
        </div>
    </div>
</x-ledger-layout>
