<?php

use App\Models\Employee;
use Database\Seeders\EmployeeSeeder;

it('seeds test employees with Test prefix and expands the dataset', function () {
    $this->seed(EmployeeSeeder::class);

    $employees = Employee::all();
    expect($employees)->not->toBeEmpty();
    expect($employees->count())->toBeGreaterThanOrEqual(15);

    foreach ($employees as $employee) {
        expect($employee->prefix)->toBe('Test');
        expect($employee->full_name)->toStartWith('Test ');
        expect($employee->email)->toStartWith('test.');
    }
});

it('places employees across multiple divisions and departments', function () {
    $this->seed(EmployeeSeeder::class);

    $employees = Employee::with(['division', 'department'])->get();
    expect($employees)->not->toBeEmpty();

    // Verify all employees have division assigned
    foreach ($employees as $employee) {
        expect($employee->division_id)->not->toBeNull();
        if ($employee->department) {
            expect($employee->department->division_id)->toBe($employee->division_id);
        }
    }

    // Verify employees are distributed across more than one division
    $distinctDivisions = $employees->pluck('division_id')->unique();
    expect($distinctDivisions->count())->toBeGreaterThan(1);

    // Verify employees are distributed across more than one department
    $distinctDepartments = $employees->pluck('department_id')->filter()->unique();
    expect($distinctDepartments->count())->toBeGreaterThan(1);
});

it('is idempotent and can run multiple times without duplicating records', function () {
    $this->seed(EmployeeSeeder::class);
    $initialCount = Employee::count();

    $this->seed(EmployeeSeeder::class);
    $secondCount = Employee::count();

    expect($secondCount)->toBe($initialCount);
});

it('creates test employees via factory with Test prefix by default', function () {
    $employee = Employee::factory()->create();

    expect($employee->prefix)->toBe('Test');
    expect($employee->full_name)->toStartWith('Test ');
});
