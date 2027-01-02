<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PayrollEntry;
use App\Models\PayrollRecord;
use Illuminate\Support\Facades\Auth;

class PayslipController extends Controller
{
    public function show($id)
    {
        $employee = Auth::guard('employee')->user();

        $payslip = PayrollEntry::where('employee_id', $employee->id)
            ->whereHas('payrollRecord', function ($q) {
                $q->where('status', PayrollRecord::STATUS_APPROVED);
            })
            ->with([
                'payrollRecord',
                'deductions.employeeDeduction.deductionType',
                'employeeCompensation',
            ])
            ->findOrFail((int) $id);

        $record = $payslip->payrollRecord;

        return view('portal.payslip.show', [
            'employee' => $employee,
            'payslip'  => $payslip,
            'record'   => $record,
        ]);
    }

    public function print($id)
    {
        $employee = Auth::guard('employee')->user();

        $payslip = PayrollEntry::where('employee_id', $employee->id)
            ->whereHas('payrollRecord', function ($q) {
                $q->where('status', PayrollRecord::STATUS_APPROVED);
            })
            ->with([
                'payrollRecord',
                'deductions.employeeDeduction.deductionType',
                'employeeCompensation',
            ])
            ->findOrFail((int) $id);

        $record = $payslip->payrollRecord;

        return view('employee.payslip_print', [
            'employee' => $employee,
            'payslip'  => $payslip,
            'record'   => $record,
        ]);
    }
}
