<?php

use App\Models\Employee;
use App\Models\EmployeeCompensation;
use Database\Seeders\EmployeeCompensationSeeder;
use Database\Seeders\EmployeeSeeder;

it('seeds both active and pending employee compensations', function () {
    $this->seed(EmployeeCompensationSeeder::class);

    $activeCount = EmployeeCompensation::where('status', EmployeeCompensation::STATUS_ACTIVE)->count();
    $pendingCount = EmployeeCompensation::where('status', EmployeeCompensation::STATUS_PENDING)->count();

    expect($activeCount)->toBeGreaterThanOrEqual(1);
    expect($pendingCount)->toBeGreaterThanOrEqual(1);
});

it('seeds active compensations with maker-checker approval fields', function () {
    $this->seed(EmployeeCompensationSeeder::class);

    $activeCompensations = EmployeeCompensation::where('status', EmployeeCompensation::STATUS_ACTIVE)->get();
    expect($activeCompensations)->not->toBeEmpty();

    foreach ($activeCompensations as $comp) {
        expect($comp->approved_by)->not->toBeNull();
        expect($comp->approved_at)->not->toBeNull();
        expect($comp->basic)->toBeGreaterThan(0);
        expect(in_array($comp->type, [EmployeeCompensation::TYPE_MONTHLY, EmployeeCompensation::TYPE_DAILY]))->toBeTrue();
    }
});

it('seeds pending compensations without approval timestamps', function () {
    $this->seed(EmployeeCompensationSeeder::class);

    $pendingCompensations = EmployeeCompensation::where('status', EmployeeCompensation::STATUS_PENDING)->get();
    expect($pendingCompensations)->not->toBeEmpty();

    foreach ($pendingCompensations as $comp) {
        expect($comp->approved_by)->toBeNull();
        expect($comp->approved_at)->toBeNull();
        expect($comp->basic)->toBeGreaterThan(0);
    }
});

it('is idempotent and can run multiple times without duplicating active or pending records', function () {
    $this->seed(EmployeeCompensationSeeder::class);
    $initialTotal = EmployeeCompensation::count();
    $initialActive = EmployeeCompensation::where('status', EmployeeCompensation::STATUS_ACTIVE)->count();
    $initialPending = EmployeeCompensation::where('status', EmployeeCompensation::STATUS_PENDING)->count();

    // Run again
    $this->seed(EmployeeCompensationSeeder::class);

    expect(EmployeeCompensation::count())->toBe($initialTotal);
    expect(EmployeeCompensation::where('status', EmployeeCompensation::STATUS_ACTIVE)->count())->toBe($initialActive);
    expect(EmployeeCompensation::where('status', EmployeeCompensation::STATUS_PENDING)->count())->toBe($initialPending);
});

it('seeds compensations with attached deduction types when available', function () {
    $this->seed(EmployeeCompensationSeeder::class);

    $compensationsWithDeductions = EmployeeCompensation::has('deductionTypes')->get();
    expect($compensationsWithDeductions)->not->toBeEmpty();
});
