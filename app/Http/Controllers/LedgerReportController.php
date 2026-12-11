<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LedgerType;
use Illuminate\Support\Facades\DB;

class LedgerReportController extends Controller
{
    /**
     * Display the reporting dashboard for the ledger module.
     */
    public function index()
    {
        return view('ledger.reports.index');
    }

    /**
     * Display the Periodic Movement Report filter form.
     */
    public function periodicMovement(Request $request)
    {
        $ledgerTypes = LedgerType::orderBy('text', 'asc')->get();

        return view('ledger.reports.periodic-movement', [
            'ledgerTypes' => $ledgerTypes,
        ]);
    }

    /**
     * Query and calculate periodic movement records.
     */
    private function getPeriodicMovementData($ledgerTypeId, $dateFrom, $dateTo, bool $onlyWithEmployee = false)
    {
        $query = DB::table('ledgers')
            ->join('ledger_accounts', 'ledgers.ledger_account_id', '=', 'ledger_accounts.id')
            ->leftJoin('ledger_entries', function ($join) {
                $join->on('ledgers.id', '=', 'ledger_entries.ledger_id')
                     ->where('ledger_entries.status', '=', 'APRV')
                     ->whereNull('ledger_entries.deleted_at');
            })
            ->where('ledgers.ledger_type_id', $ledgerTypeId)
            ->whereNull('ledgers.deleted_at');

        if ($onlyWithEmployee) {
            $query->whereNotNull('ledger_accounts.employee_id')
                  ->where('ledger_accounts.employee_id', '>', 0);
        }

        $stats = $query->select(
                'ledgers.id as ledger_id',
                'ledger_accounts.name as account_name'
            )
            ->selectRaw("SUM(CASE WHEN ledger_entries.date < ? AND ledger_entries.type = 'CRED' THEN ledger_entries.quantity * ledger_entries.unit_amount ELSE 0 END) as prev_credit", [$dateFrom])
            ->selectRaw("SUM(CASE WHEN ledger_entries.date < ? AND ledger_entries.type = 'DEBI' THEN ledger_entries.quantity * ledger_entries.unit_amount ELSE 0 END) as prev_debit", [$dateFrom])
            ->selectRaw("SUM(CASE WHEN ledger_entries.date >= ? AND ledger_entries.date <= ? AND ledger_entries.type = 'CRED' THEN ledger_entries.quantity * ledger_entries.unit_amount ELSE 0 END) as period_credit", [$dateFrom, $dateTo])
            ->selectRaw("SUM(CASE WHEN ledger_entries.date >= ? AND ledger_entries.date <= ? AND ledger_entries.type = 'DEBI' THEN ledger_entries.quantity * ledger_entries.unit_amount ELSE 0 END) as period_debit", [$dateFrom, $dateTo])
            ->groupBy('ledgers.id', 'ledger_accounts.name')
            ->orderByRaw('LOWER(ledger_accounts.name) asc')
            ->get();

        return $stats->map(function ($row) {
            $prevBalance = (float) $row->prev_credit - (float) $row->prev_debit;
            $credit = (float) $row->period_credit;
            $debit = (float) $row->period_debit;
            $total = $prevBalance + $credit - $debit;

            return [
                'account_name' => $row->account_name,
                'prev_balance' => $prevBalance,
                'credit' => $credit,
                'debit' => $debit,
                'total' => $total,
            ];
        })->sortBy('account_name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * Generate the Periodic Movement Report in a dedicated layout page.
     */
    public function generatePeriodicMovement(Request $request)
    {
        $request->validate([
            'ledger_type_id' => 'required|exists:ledger_types,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;
        $ledgerTypeId = $request->ledger_type_id;
        $onlyWithEmployee = $request->boolean('only_with_employee');

        $selectedLedgerType = LedgerType::findOrFail($ledgerTypeId);
        $reportData = $this->getPeriodicMovementData($ledgerTypeId, $dateFrom, $dateTo, $onlyWithEmployee);

        return view('ledger.reports.periodic-movement-report', [
            'selectedLedgerType' => $selectedLedgerType,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'onlyWithEmployee' => $onlyWithEmployee,
            'reportData' => $reportData,
        ]);
    }

    /**
     * Display the dedicated print page for the Periodic Movement Report.
     */
    public function printPeriodicMovement(Request $request)
    {
        $request->validate([
            'ledger_type_id' => 'required|exists:ledger_types,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;
        $ledgerTypeId = $request->ledger_type_id;
        $onlyWithEmployee = $request->boolean('only_with_employee');
        $hideZero = $request->boolean('hide_zero');

        $selectedLedgerType = LedgerType::findOrFail($ledgerTypeId);
        $reportData = $this->getPeriodicMovementData($ledgerTypeId, $dateFrom, $dateTo, $onlyWithEmployee);

        if ($hideZero) {
            $reportData = $reportData->filter(function ($row) {
                return abs($row['total']) >= 0.005;
            });
        }

        return view('ledger.reports.periodic-movement-print', [
            'selectedLedgerType' => $selectedLedgerType,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'onlyWithEmployee' => $onlyWithEmployee,
            'hideZero' => $hideZero,
            'reportData' => $reportData,
        ]);
    }
}
