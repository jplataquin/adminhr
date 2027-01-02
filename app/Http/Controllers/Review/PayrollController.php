<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\PayrollController as BasePayrollController;
use App\Models\DeductionType;
use App\Models\PayrollRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayrollController extends BasePayrollController
{
    public function list()
    {
        return view('review.payroll.list');
    }

    public function display($id)
    {
        $id = (int) $id;
        $record = PayrollRecord::with(['createdBy', 'approvedBy', 'rejectedBy'])->findOrFail($id);
        $hasEntries = $record->entries()->exists();
        $employeesByDivision = $this->getEligibleEmployeesByDivision($record);
        $employeesByDepartment = $this->getEligibleEmployeesByDepartment($record);
        $entries = $hasEntries
            ? $record->entries()->with([
                'employee.department.division',
                'employee.division',
                'employee.position',
                'deductions.employeeDeduction.deductionType',
            ])->get()
            : collect();
        $entriesByDivision = $hasEntries ? $this->getEntriesByDivision($record, $entries) : [];
        $entriesByDepartment = $hasEntries ? $this->getEntriesByDepartment($record, $entries) : [];
        $conflictingEmployees = !$hasEntries ? $this->getConflictingEmployees($record) : [];

        if ($hasEntries && ($snapshotted = $record->getSnapshotDeductionTypes(onlyToggled: true)) !== null) {
            $activeDeductionTypes = $snapshotted;
        } else {
            $activeDeductionTypes = DeductionType::active()->ordered()->get();
        }

        $excludedEmployees = $record->exclusions()->with(['employee.position', 'excludedBy'])->get();

        return view('review.payroll.display', compact(
            'record',
            'hasEntries',
            'employeesByDivision',
            'employeesByDepartment',
            'entries',
            'activeDeductionTypes',
            'excludedEmployees',
            'entriesByDivision',
            'entriesByDepartment',
            'conflictingEmployees'
        ));
    }

    public function _list(Request $request)
    {
        $page      = (int) $request->input('page', 1);
        $limit     = (int) $request->input('limit', 10);
        $queryText = trim((string) $request->input('query', ''));
        $status    = $request->input('status', PayrollRecord::STATUS_PENDING);

        $query = PayrollRecord::with(['createdBy', 'approvedBy', 'rejectedBy', 'entries.deductions']);

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($queryText !== '') {
            $query->where(function ($q) use ($queryText) {
                if (is_numeric($queryText)) {
                    $q->where('id', (int) $queryText);
                }
                $q->orWhere('employee_rate_type', 'like', "%{$queryText}%")
                  ->orWhere('pay_type', 'like', "%{$queryText}%")
                  ->orWhere('employment_status', 'like', "%{$queryText}%")
                  ->orWhereHas('createdBy', function ($u) use ($queryText) {
                      $u->where('name', 'like', "%{$queryText}%");
                  });
            });
        }

        $totalCount = $query->count();
        $rows = $query->orderBy('id', 'desc')
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get();

        $rows->transform(function ($record) {
            $entriesCount = $record->entries->count();
            $totalGross = (float) $record->entries->sum(fn ($e) => $e->gross_pay);
            $totalDeductions = (float) $record->entries->sum(fn ($e) => $e->total_employee_deductions);
            $totalNet = (float) $record->entries->sum(fn ($e) => $e->net_pay);

            return [
                'id'                 => $record->id,
                'pay_type'           => $record->pay_type,
                'rate_type'          => ucfirst($record->employee_rate_type ?: $record->rate_type),
                'date_from'          => $record->date_from ? $record->date_from->format('M d, Y') : '-',
                'date_to'            => $record->date_to ? $record->date_to->format('M d, Y') : '-',
                'period'             => ($record->date_from && $record->date_to)
                                        ? $record->date_from->format('M d, Y') . ' - ' . $record->date_to->format('M d, Y')
                                        : '-',
                'employment_status'  => $record->employment_status ?: 'All',
                'status'             => $record->status,
                'entries_count'      => $entriesCount,
                'total_gross'        => $totalGross,
                'total_gross_fmt'    => '₱ ' . number_format($totalGross, 2),
                'total_deductions'   => $totalDeductions,
                'total_deductions_fmt' => '₱ ' . number_format($totalDeductions, 2),
                'total_net'          => $totalNet,
                'total_net_fmt'      => '₱ ' . number_format($totalNet, 2),
                'created_by_name'    => $record->createdBy?->name ?? 'System',
                'created_at_fmt'     => $record->created_at ? $record->created_at->format('M d, Y h:i A') : '-',
                'approved_by_name'   => $record->approvedBy?->name ?? '-',
                'approved_at_fmt'    => $record->approved_at ? $record->approved_at->format('M d, Y h:i A') : '-',
                'rejected_by_name'   => $record->rejectedBy?->name ?? '-',
                'rejected_at_fmt'    => $record->rejected_at ? $record->rejected_at->format('M d, Y h:i A') : '-',
            ];
        });

        return response()->json([
            'status'  => 1,
            'message' => '',
            'data'    => [
                'rows'        => $rows,
                'total_count' => $totalCount,
                'page'        => $page,
                'limit'       => $limit,
            ],
        ]);
    }

    public function _approve(Request $request)
    {
        $id = (int) $request->input('id');
        $record = PayrollRecord::find($id);

        if (!$record) {
            return response()->json([
                'status'  => -2,
                'message' => 'Record not found',
                'data'    => ['payroll' => ['Record not found']],
            ]);
        }

        if (strtoupper($record->status) !== strtoupper(PayrollRecord::STATUS_PENDING)) {
            return response()->json([
                'status'  => 0,
                'message' => 'Cannot approve payroll record with status ' . $record->status,
                'data'    => [],
            ]);
        }

        if (!$record->entries()->exists()) {
            return response()->json([
                'status'  => 0,
                'message' => 'Cannot approve a payroll record with no generated entries.',
                'data'    => [],
            ]);
        }

        $record->status      = PayrollRecord::STATUS_APPROVED;
        $record->approved_by = Auth::id();
        $record->approved_at = Carbon::now();
        $record->save();

        return response()->json([
            'status'  => 1,
            'message' => 'Payroll record #' . $record->id . ' approved and finalized successfully.',
            'data'    => $record,
        ]);
    }

    public function _reject(Request $request)
    {
        $id = (int) $request->input('id');
        $record = PayrollRecord::find($id);

        if (!$record) {
            return response()->json([
                'status'  => -2,
                'message' => 'Record not found',
                'data'    => ['payroll' => ['Record not found']],
            ]);
        }

        if (strtoupper($record->status) !== strtoupper(PayrollRecord::STATUS_PENDING)) {
            return response()->json([
                'status'  => 0,
                'message' => 'Cannot reject payroll record with status ' . $record->status,
                'data'    => [],
            ]);
        }

        $record->status      = PayrollRecord::STATUS_REJECTED;
        $record->rejected_by = Auth::id();
        $record->rejected_at = Carbon::now();
        $record->save();

        return response()->json([
            'status'  => 1,
            'message' => 'Payroll record #' . $record->id . ' rejected.',
            'data'    => $record,
        ]);
    }

    public function _revert(Request $request)
    {
        $id = (int) $request->input('id');
        $record = PayrollRecord::find($id);

        if (!$record) {
            return response()->json([
                'status'  => -2,
                'message' => 'Record not found',
                'data'    => ['payroll' => ['Record not found']],
            ]);
        }

        $normalizedStatus = strtoupper($record->status);
        if ($normalizedStatus !== strtoupper(PayrollRecord::STATUS_APPROVED) && $normalizedStatus !== strtoupper(PayrollRecord::STATUS_REJECTED)) {
            return response()->json([
                'status'  => 0,
                'message' => 'Cannot revert payroll record with status ' . $record->status,
                'data'    => [],
            ]);
        }

        $record->status      = PayrollRecord::STATUS_PENDING;
        $record->approved_by = null;
        $record->approved_at = null;
        $record->rejected_by = null;
        $record->rejected_at = null;
        $record->save();

        return response()->json([
            'status'  => 1,
            'message' => 'Payroll record #' . $record->id . ' reverted to Pending status.',
            'data'    => $record,
        ]);
    }
}
