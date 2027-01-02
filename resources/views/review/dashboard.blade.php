<x-app-layout>
    @php
        $pendingLedgerAccounts = $pendingLedgerAccounts ?? \App\Models\LedgerAccount::whereIn('status', ['PEND', 'RDEL'])->count();
        $pendingLedgers = $pendingLedgers ?? \App\Models\Ledger::whereIn('status', ['PEND', 'RDEL'])->count();
        $pendingLedgerEntries = $pendingLedgerEntries ?? \App\Models\LedgerEntry::whereIn('status', ['PEND', 'RDEL'])->count();
        $pendingBulkLedgerEntries = $pendingBulkLedgerEntries ?? \App\Models\BulkLedgerEntry::where('status', 'PEND')->count();
        $pendingEmployeeCompensations = $pendingEmployeeCompensations ?? \App\Models\EmployeeCompensation::where('status', \App\Models\EmployeeCompensation::STATUS_PENDING)->count();
        $pendingEmployeeDeductions = $pendingEmployeeDeductions ?? \App\Models\EmployeeDeduction::where('status', \App\Models\EmployeeDeduction::STATUS_PENDING)->count();
        $pendingPayrolls = $pendingPayrolls ?? \App\Models\PayrollRecord::where('status', \App\Models\PayrollRecord::STATUS_PENDING)->count();
        $pendingLeaveRequests = $pendingLeaveRequests ?? \App\Models\LeaveRequest::whereIn('status', [\App\Models\LeaveRequest::STATUS_PENDING_ADMIN, \App\Models\LeaveRequest::STATUS_PENDING_SUPERVISOR])->count();
    @endphp

    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3">
            <h3 class="h5 mb-0">Review Dashboard</h3>
        </div>
        <div class="card-body p-4">
            <div class="list-group">
                <a href="/review/ledger/accounts" class="list-group-item list-group-item-action">Ledger Accounts ({{ $pendingLedgerAccounts }})</a>
                <a href="/review/ledgers" class="list-group-item list-group-item-action">Ledgers ({{ $pendingLedgers }})</a>
                <a href="/review/ledger/entries" class="list-group-item list-group-item-action">Ledger Entries ({{ $pendingLedgerEntries }})</a>
                <a href="/review/bulk-ledger-entries" class="list-group-item list-group-item-action">Bulk Ledger Entries ({{ $pendingBulkLedgerEntries }})</a>
                <a href="/review/employee-compensations" class="list-group-item list-group-item-action">Employee Compensation ({{ $pendingEmployeeCompensations }})</a>
                <a href="/review/employee-deductions" class="list-group-item list-group-item-action">Employee Deductions ({{ $pendingEmployeeDeductions }})</a>
                <a href="/review/leave-requests" class="list-group-item list-group-item-action">Leave Applications ({{ $pendingLeaveRequests }})</a>
                <a href="/review/payrolls" class="list-group-item list-group-item-action">Payroll ({{ $pendingPayrolls }})</a>
            </div>
        </div>
    </div>
</x-app-layout>
