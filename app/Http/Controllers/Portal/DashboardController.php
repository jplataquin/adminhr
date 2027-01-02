<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PayrollEntry;
use App\Models\PayrollRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $employee = Auth::guard('employee')->user();

        $payslips = PayrollEntry::where('employee_id', $employee->id)
            ->whereHas('payrollRecord', function ($q) {
                $q->where('status', PayrollRecord::STATUS_APPROVED);
            })
            ->with(['payrollRecord', 'deductions.employeeDeduction.deductionType'])
            ->get()
            ->sortByDesc(function ($entry) {
                return $entry->payrollRecord?->date_from;
            });

        return view('portal.dashboard', [
            'employee'     => $employee,
            'isSupervisor' => $employee->isSupervisor(),
            'payslips'     => $payslips,
        ]);
    }
}
