<?php

use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\PayrollEntry;
use App\Models\PayrollRecord;
use App\Models\Position;
use App\Models\User;

function createTestEmployee(User $user): Employee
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

it('can create a payroll entry with all fields and relationships', function () {
    $user = User::factory()->create();
    $employee = createTestEmployee($user);

    $payrollRecord = PayrollRecord::create([
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'daily',
        'status' => 'pending',
        'created_by' => $user->id,
    ]);

    $entry = PayrollEntry::create([
        'payroll_record_id' => $payrollRecord->id,
        'employee_id' => $employee->id,
        'employee_compensation_id' => 101,
        'gross_basic' => 15000.50,
        'gross_allowance' => 2000.00,
        'days' => 13.50,
        'net_basic' => 14200.75,
        'net_allowance' => 1900.25,
    ]);

    expect($entry->exists)->toBeTrue();
    expect($entry->payrollRecord->id)->toBe($payrollRecord->id);
    expect($entry->employee->id)->toBe($employee->id);
    expect((float) $entry->gross_basic)->toBe(15000.50);
    expect((float) $entry->gross_allowance)->toBe(2000.00);
    expect((float) $entry->days)->toBe(13.50);
    expect((float) $entry->net_basic)->toBe(14200.75);
    expect((float) $entry->net_allowance)->toBe(1900.25);
    expect($entry->employee_compensation_id)->toBe(101);

    // Test PayrollRecord -> entries relationship
    expect($payrollRecord->entries)->toHaveCount(1);
    expect($payrollRecord->entries->first()->id)->toBe($entry->id);

    $this->assertDatabaseHas('payroll_entries', [
        'id' => $entry->id,
        'payroll_record_id' => $payrollRecord->id,
        'employee_id' => $employee->id,
        'employee_compensation_id' => 101,
        'gross_basic' => 15000.50,
        'days' => 13.50,
    ]);
});

it('cascades delete when parent payroll record is deleted', function () {
    $user = User::factory()->create();
    $employee = createTestEmployee($user);

    $payrollRecord = PayrollRecord::create([
        'date_from' => '2026-04-01',
        'date_to' => '2026-04-15',
        'rate_type' => 'monthly',
        'status' => 'draft',
        'created_by' => $user->id,
    ]);

    $entry = PayrollEntry::create([
        'payroll_record_id' => $payrollRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 20000.00,
        'gross_allowance' => 3000.00,
        'days' => 15.00,
        'net_basic' => 19000.00,
        'net_allowance' => 2800.00,
    ]);

    $payrollRecordId = $payrollRecord->id;
    $entryId = $entry->id;

    $this->assertDatabaseHas('payroll_entries', ['id' => $entryId]);

    $payrollRecord->delete();

    $this->assertDatabaseMissing('payroll_entries', ['id' => $entryId]);
});

it('computes gross_pay attribute as sum of net_basic, net_overtime and net_allowance', function () {
    $entry = new PayrollEntry([
        'net_basic' => 18500.50,
        'net_overtime' => 1000.00,
        'net_allowance' => 2500.25,
    ]);

    expect($entry->gross_pay)->toBe(22000.75);
});

it('computes net_pay attribute as gross_pay minus total employee deductions', function () {
    $entry = new PayrollEntry([
        'net_basic' => 20000.00,
        'net_allowance' => 2000.00,
    ]);
    $entry->id = 999;

    // Simulate entry with deductions (employee amount vs employer amount)
    $entry->setRelation('deductions', collect([
        new \App\Models\PayrollDeduction(['amount' => 1000.00, 'amount_employer' => 1500.00]),
        new \App\Models\PayrollDeduction(['amount' => 500.00, 'amount_employer' => 0.00]),
    ]));

    // Gross Pay = 22,000.00
    // Total Employee Deductions = 1,000 + 500 = 1,500.00 (employer share 1,500 is NOT deducted)
    // Net Pay = 22,000 - 1,500 = 20,500.00
    expect($entry->gross_pay)->toBe(22000.00);
    expect($entry->total_employee_deductions)->toBe(1500.00);
    expect($entry->net_pay)->toBe(20500.00);
});
