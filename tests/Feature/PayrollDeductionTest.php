<?php

use App\Models\DeductionType;
use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\PayrollDeduction;
use App\Models\PayrollEntry;
use App\Models\PayrollRecord;
use App\Models\Position;
use App\Models\User;

function createDeductionTestEmployee(User $user): Employee
{
    $division = Division::firstOrCreate(
        ['code' => 'ADMNHR'],
        ['name' => 'Admin & HR']
    );

    $department = Department::firstOrCreate(
        ['code' => 'PURCHA'],
        ['division_id' => $division->id, 'name' => 'Purchasing']
    );

    $position = Position::firstOrCreate(
        ['code' => 'ADHRDM'],
        ['department_id' => $department->id, 'name' => 'HR Manager']
    );

    $employee = new Employee();
    $employee->firstname = 'Jane';
    $employee->lastname = 'Doe';
    $employee->birthdate = '1995-05-15';
    $employee->religion = 'None';
    $employee->gender = 'F';
    $employee->marital_status = 'SING';
    $employee->current_address = '456 Avenue';
    $employee->permanent_address = '456 Avenue';
    $employee->educational_attainment = 'GR';
    $employee->division_id = $division->id;
    $employee->department_id = $department->id;
    $employee->position_id = $position->id;
    $employee->employment_status = 'REGU';
    $employee->duty_status = 'ONDU';
    $employee->employment_start_date = '2021-01-01';
    $employee->created_by = $user->id;
    $employee->save();

    return $employee;
}

it('can create a payroll deduction with all fields, cast amount, and relationships', function () {
    $user = User::factory()->create();
    $employee = createDeductionTestEmployee($user);

    $payrollRecord = PayrollRecord::create([
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'daily',
        'status' => 'pending',
        'created_by' => $user->id,
    ]);

    $payrollEntry = PayrollEntry::create([
        'payroll_record_id' => $payrollRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 15000.00,
        'gross_allowance' => 2000.00,
        'days' => 13.00,
        'net_basic' => 14000.00,
        'net_allowance' => 1800.00,
    ]);

    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'SSS Loan'],
        ['description' => 'Social Security System Salary Loan', 'is_active' => true]
    );

    $employeeDeduction = EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'SSS Loan',
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'amount_employee' => 1250.50,
        'amount_employer' => 0.00,
        'created_by' => $user->id,
    ]);

    $payrollDeduction = PayrollDeduction::create([
        'payroll_entry_id' => $payrollEntry->id,
        'employee_deduction_id' => $employeeDeduction->id,
        'amount' => 1250.50,
    ]);

    // Model assertions
    expect($payrollDeduction->exists)->toBeTrue();
    expect($payrollDeduction->amount)->toBe('1250.50');
    expect((float) $payrollDeduction->amount)->toBe(1250.50);

    // BelongsTo relationships
    expect($payrollDeduction->payrollEntry)->not->toBeNull();
    expect($payrollDeduction->payrollEntry->id)->toBe($payrollEntry->id);
    expect($payrollDeduction->employeeDeduction)->not->toBeNull();
    expect($payrollDeduction->employeeDeduction->id)->toBe($employeeDeduction->id);

    // HasMany relationship from PayrollEntry
    expect($payrollEntry->deductions)->toHaveCount(1);
    expect($payrollEntry->deductions->first()->id)->toBe($payrollDeduction->id);
    expect($payrollEntry->deductions->first()->amount)->toBe('1250.50');

    // Database assertion
    $this->assertDatabaseHas('payroll_deductions', [
        'id' => $payrollDeduction->id,
        'payroll_entry_id' => $payrollEntry->id,
        'employee_deduction_id' => $employeeDeduction->id,
        'amount' => 1250.50,
    ]);
});

it('supports multiple deductions for a single payroll entry', function () {
    $user = User::factory()->create();
    $employee = createDeductionTestEmployee($user);

    $payrollRecord = PayrollRecord::create([
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'daily',
        'status' => 'pending',
        'created_by' => $user->id,
    ]);

    $payrollEntry = PayrollEntry::create([
        'payroll_record_id' => $payrollRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 20000.00,
        'gross_allowance' => 2000.00,
        'days' => 15.00,
        'net_basic' => 18000.00,
        'net_allowance' => 1800.00,
    ]);

    $deductionType1 = DeductionType::firstOrCreate(
        ['name' => 'Tax'],
        ['description' => 'Withholding Tax', 'is_active' => true]
    );

    $deductionType2 = DeductionType::firstOrCreate(
        ['name' => 'Health Insurance'],
        ['description' => 'PhilHealth Contribution', 'is_active' => true]
    );

    $empDeduction1 = EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $deductionType1->id,
        'type' => 'Tax',
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'amount_employee' => 1500.00,
        'amount_employer' => 0.00,
        'created_by' => $user->id,
    ]);

    $empDeduction2 = EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $deductionType2->id,
        'type' => 'Health Insurance',
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'amount_employee' => 500.00,
        'amount_employer' => 500.00,
        'created_by' => $user->id,
    ]);

    $payrollDeduction1 = PayrollDeduction::create([
        'payroll_entry_id' => $payrollEntry->id,
        'employee_deduction_id' => $empDeduction1->id,
        'amount' => 1500.00,
    ]);

    $payrollDeduction2 = PayrollDeduction::create([
        'payroll_entry_id' => $payrollEntry->id,
        'employee_deduction_id' => $empDeduction2->id,
        'amount' => 500.00,
    ]);

    $payrollEntry->refresh();

    expect($payrollEntry->deductions)->toHaveCount(2);
    expect($payrollEntry->deductions->pluck('id')->all())->toEqualCanonicalizing([
        $payrollDeduction1->id,
        $payrollDeduction2->id,
    ]);
});

it('cascades delete when parent payroll entry is deleted', function () {
    $user = User::factory()->create();
    $employee = createDeductionTestEmployee($user);

    $payrollRecord = PayrollRecord::create([
        'date_from' => '2026-04-01',
        'date_to' => '2026-04-15',
        'rate_type' => 'monthly',
        'status' => 'draft',
        'created_by' => $user->id,
    ]);

    $payrollEntry = PayrollEntry::create([
        'payroll_record_id' => $payrollRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 20000.00,
        'gross_allowance' => 3000.00,
        'days' => 15.00,
        'net_basic' => 19000.00,
        'net_allowance' => 2800.00,
    ]);

    $empDeduction = EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'type' => 'Cash Advance',
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'amount_employee' => 1000.00,
        'amount_employer' => 0.00,
        'created_by' => $user->id,
    ]);

    $payrollDeduction = PayrollDeduction::create([
        'payroll_entry_id' => $payrollEntry->id,
        'employee_deduction_id' => $empDeduction->id,
        'amount' => 1000.00,
    ]);

    $deductionId = $payrollDeduction->id;
    $this->assertDatabaseHas('payroll_deductions', ['id' => $deductionId]);

    $payrollEntry->delete();

    $this->assertDatabaseMissing('payroll_deductions', ['id' => $deductionId]);
});

it('cascades delete when referenced employee deduction is deleted', function () {
    $user = User::factory()->create();
    $employee = createDeductionTestEmployee($user);

    $payrollRecord = PayrollRecord::create([
        'date_from' => '2026-04-01',
        'date_to' => '2026-04-15',
        'rate_type' => 'monthly',
        'status' => 'draft',
        'created_by' => $user->id,
    ]);

    $payrollEntry = PayrollEntry::create([
        'payroll_record_id' => $payrollRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 20000.00,
        'gross_allowance' => 3000.00,
        'days' => 15.00,
        'net_basic' => 19000.00,
        'net_allowance' => 2800.00,
    ]);

    $empDeduction = EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'type' => 'Cash Advance',
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'amount_employee' => 1000.00,
        'amount_employer' => 0.00,
        'created_by' => $user->id,
    ]);

    $payrollDeduction = PayrollDeduction::create([
        'payroll_entry_id' => $payrollEntry->id,
        'employee_deduction_id' => $empDeduction->id,
        'amount' => 1000.00,
    ]);

    $deductionId = $payrollDeduction->id;
    $this->assertDatabaseHas('payroll_deductions', ['id' => $deductionId]);

    // Force delete to trigger database-level cascade on delete
    $empDeduction->forceDelete();

    $this->assertDatabaseMissing('payroll_deductions', ['id' => $deductionId]);
});
