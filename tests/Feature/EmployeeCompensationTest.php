<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\EmployeeCompensation;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->user = User::factory()->create();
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
    $this->employee->firstname = 'John';
    $this->employee->lastname = 'Doe';
    $this->employee->birthdate = '1990-01-01';
    $this->employee->religion = 'None';
    $this->employee->gender = 'M';
    $this->employee->marital_status = 'SING';
    $this->employee->current_address = '123 St';
    $this->employee->permanent_address = '123 St';
    $this->employee->educational_attainment = 'BD';
    $this->employee->position_id = $position->id;
    $this->employee->division_id = $division->id;
    $this->employee->department_id = $department->id;
    $this->employee->employment_status = 'REGU';
    $this->employee->duty_status = 'ONDU';
    $this->employee->employment_start_date = '2020-01-01';
    $this->employee->created_by = $this->user->id;
    $this->employee->save();
});

test('can create employee compensation with default boolean values as true', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_MONTHLY,
        'basic' => 30000.00,
        'basic_notes' => 'Starting basic salary',
        'allowance' => 2500.00,
        'allowance_notes' => 'Communication allowance',
        'package_notes' => 'Standard package',
        'created_by' => $this->user->id,
    ]);

    expect($comp->id)->not->toBeNull();
    expect($comp->type)->toBe('Monthly');
    expect((float) $comp->basic)->toBe(30000.00);
    expect($comp->basic_notes)->toBe('Starting basic salary');
    expect((float) $comp->allowance)->toBe(2500.00);
    expect($comp->allowance_notes)->toBe('Communication allowance');
    expect($comp->package_notes)->toBe('Standard package');

    // Default boolean values must be true
    expect($comp->overtime)->toBeTrue();
    expect($comp->thirteenth_month)->toBeTrue();
    expect($comp->sss)->toBeTrue();
    expect($comp->philhealth)->toBeTrue();
    expect($comp->pagibig)->toBeTrue();

    // Default status must be active
    expect($comp->status)->toBe('ACTV');
    expect($comp->created_at)->not->toBeNull();
    expect($comp->updated_at)->not->toBeNull();
    expect($comp->deleted_at)->toBeNull();
});

test('creating a new active compensation automatically deactivates previous active compensation', function () {
    // 1st package: Daily rate 600
    $firstComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_DAILY,
        'basic' => 600.00,
        'status' => 'ACTV',
        'created_by' => $this->user->id,
    ]);

    expect($firstComp->fresh()->status)->toBe('ACTV');

    // 2nd package: Promoted to Monthly 25,000
    $secondComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_MONTHLY,
        'basic' => 25000.00,
        'status' => 'ACTV',
        'created_by' => $this->user->id,
    ]);

    // First package should now be inactive
    expect($firstComp->fresh()->status)->toBe('INAC');
    // Second package should be active
    expect($secondComp->fresh()->status)->toBe('ACTV');

    // 3rd package: Salary increase to 30,000
    $thirdComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_MONTHLY,
        'basic' => 30000.00,
        'status' => 'ACTV',
        'created_by' => $this->user->id,
    ]);

    expect($firstComp->fresh()->status)->toBe('INAC');
    expect($secondComp->fresh()->status)->toBe('INAC');
    expect($thirdComp->fresh()->status)->toBe('ACTV');

    // Historical records are retained
    expect(EmployeeCompensation::where('employee_id', $this->employee->id)->count())->toBe(3);
    expect(EmployeeCompensation::where('employee_id', $this->employee->id)->where('status', 'INAC')->count())->toBe(2);
    expect(EmployeeCompensation::where('employee_id', $this->employee->id)->where('status', 'ACTV')->count())->toBe(1);
});

test('employee relationships return all compensations and active compensation correctly', function () {
    $firstComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_DAILY,
        'basic' => 500.00,
        'created_by' => $this->user->id,
    ]);

    $secondComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_MONTHLY,
        'basic' => 20000.00,
        'created_by' => $this->user->id,
    ]);

    $employee = $this->employee->fresh();

    expect($employee->compensations)->toHaveCount(2);
    expect($employee->activeCompensation->id)->toBe($secondComp->id);
    expect((float) $employee->activeCompensation->basic)->toBe(20000.00);
});

test('can soft delete a compensation package and set deleted_by', function () {
    $this->actingAs($this->user);

    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_DAILY,
        'basic' => 600.00,
    ]);

    $comp->delete();

    expect($comp->trashed())->toBeTrue();
    expect($comp->deleted_at)->not->toBeNull();
    expect($comp->deleted_by)->toBe($this->user->id);

    // Should not appear in default query
    expect(EmployeeCompensation::where('id', $comp->id)->exists())->toBeFalse();
    // Should appear with trashed
    expect(EmployeeCompensation::withTrashed()->where('id', $comp->id)->exists())->toBeTrue();
});

test('can explicitly set boolean fields to false', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_MONTHLY,
        'basic' => 15000.00,
        'overtime' => false,
        'thirteenth_month' => false,
        'sss' => false,
        'philhealth' => false,
        'pagibig' => false,
        'created_by' => $this->user->id,
    ]);

    expect($comp->overtime)->toBeFalse();
    expect($comp->thirteenth_month)->toBeFalse();
    expect($comp->sss)->toBeFalse();
    expect($comp->philhealth)->toBeFalse();
    expect($comp->pagibig)->toBeFalse();
});
