<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\DeductionType;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->user = User::factory()->create(['is_admin' => true]);

    Storage::fake('local');
    Storage::fake('public');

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

    $this->employee = new Employee();
    $this->employee->firstname = 'Jane';
    $this->employee->lastname = 'Smith';
    $this->employee->birthdate = '1992-05-10';
    $this->employee->religion = 'None';
    $this->employee->gender = 'F';
    $this->employee->marital_status = 'SING';
    $this->employee->current_address = '456 St';
    $this->employee->permanent_address = '456 St';
    $this->employee->educational_attainment = 'BD';
    $this->employee->position_id = $position->id;
    $this->employee->division_id = $division->id;
    $this->employee->department_id = $department->id;
    $this->employee->employment_status = 'REGU';
    $this->employee->duty_status = 'ONDU';
    $this->employee->employment_start_date = '2021-01-01';
    $this->employee->created_by = $this->user->id;
    $this->employee->save();
});

test('can create employee deduction via model and verify relationships', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'Pag-IBIG Loan'],
        ['description' => 'HDMF Salary Loan', 'is_active' => true]
    );

    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'Pag-IBIG Loan',
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'amount' => 1500.50,
        'description' => 'Monthly loan deduction amortized for 24 months',
        'created_by' => $this->user->id,
    ]);

    expect($deduction->employee->id)->toBe($this->employee->id)
        ->and($deduction->deductionType->id)->toBe($deductionType->id)
        ->and((float)$deduction->amount)->toBe(1500.50)
        ->and($deduction->status)->toBe('Active');

    expect($this->employee->deductions)->toHaveCount(1)
        ->and($this->employee->activeDeductions)->toHaveCount(1);
});

test('can create employee deduction via API with valid data', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'SSS Loan'],
        ['description' => 'SSS Salary Loan', 'is_active' => true]
    );

    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/create', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'SSS Loan',
        'amount' => 2200.00,
        'status' => 'Active',
        'description' => 'Monthly deduction starting January 2027',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Deduction added successfully.',
    ]);

    $this->assertDatabaseHas('employee_deductions', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'SSS Loan',
        'amount' => 2200.00,
        'status' => 'Active',
    ]);
});

test('can create employee deduction using deduction_type_id when type label is omitted', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'Cash Advance'],
        ['description' => 'Advance salary repayment', 'is_active' => true]
    );

    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/create', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'amount' => 1000.00,
        'status' => 'Active',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $this->assertDatabaseHas('employee_deductions', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'Cash Advance',
        'amount' => 1000.00,
    ]);
});

test('validation error when amount is missing or invalid', function () {
    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/create', [
        'employee_id' => $this->employee->id,
        'type' => 'Cash Advance',
        'amount' => -100,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => -2,
    ]);
});

test('can update employee deduction via API', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Uniform',
        'amount' => 500.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'description' => 'PPE deduction batch 1',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/update', [
        'id' => $deduction->id,
        'type' => 'Uniform & Safety Gear',
        'amount' => 750.00,
        'status' => 'Inactive',
        'description' => 'Updated deduction notes',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Deduction updated successfully.',
    ]);

    $deduction->refresh();
    expect($deduction->type)->toBe('Uniform & Safety Gear')
        ->and((float)$deduction->amount)->toBe(750.00)
        ->and($deduction->status)->toBe('Inactive')
        ->and($deduction->description)->toBe('Updated deduction notes');
});

test('can delete employee deduction via API', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Miscellaneous',
        'amount' => 300.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/delete', [
        'id' => $deduction->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Deduction deleted successfully.',
    ]);

    $this->assertSoftDeleted('employee_deductions', [
        'id' => $deduction->id,
    ]);
});

test('can list deductions for an employee via API', function () {
    EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'SSS Loan',
        'amount' => 1200.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'created_by' => $this->user->id,
    ]);

    EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Pag-IBIG Loan',
        'amount' => 800.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->getJson("/api/employee/{$this->employee->id}/deductions");

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);
    expect(count($response->json('data')))->toBe(2);
});

test('employee display view renders Deductions tab and listed deduction details', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'SSS Calamity Loan',
        'amount' => 1500.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'description' => 'Monthly salary deduction',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");

    $response->assertOk();
    $response->assertSee('Deductions');
    $response->assertSee('employee_deductions_display_view');
    $response->assertSee('SSS Calamity Loan');
    $response->assertSee('1,500.00');
    $response->assertSee('Total Active:');
    $response->assertSee('Add Deduction');
});
