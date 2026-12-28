<?php

use App\Models\AlertDocumentType;
use App\Models\Employee;
use App\Models\EmployeeCompensation;
use App\Models\Ledger;
use App\Models\LedgerType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LocalDevelopmentSeeder;
use Illuminate\Support\Facades\App;

it('runs local development seeder and sets up complete local environment', function () {
    $this->seed(LocalDevelopmentSeeder::class);

    // 1. Verify admin user created with Super Admin role
    $admin = User::where('email', 'admin@example.com')->first();
    expect($admin)->not->toBeNull();
    expect($admin->is_admin)->toBeTrue();
    expect($admin->hasRole('Super Admin'))->toBeTrue();

    // 2. Verify alert document types populated
    expect(AlertDocumentType::where('name', 'Passport')->exists())->toBeTrue();
    expect(AlertDocumentType::where('name', "Driver's License")->exists())->toBeTrue();

    // 3. Verify test employees created with Test prefix
    $employees = Employee::all();
    expect($employees)->not->toBeEmpty();
    foreach ($employees as $employee) {
        expect($employee->prefix)->toBe('Test');
        expect($employee->full_name)->toStartWith('Test ');
    }

    // 4. Verify employee contribution ledgers setup
    expect(LedgerType::where('text', 'SSS Contributions')->exists())->toBeTrue();
    expect(LedgerType::where('text', 'PhilHealth Contributions')->exists())->toBeTrue();
    expect(LedgerType::where('text', 'Pag-IBIG Contributions')->exists())->toBeTrue();

    $eligibleEmployees = Employee::whereIn('employment_status', ['REGU', 'PROB'])->get();
    foreach ($eligibleEmployees as $employee) {
        $ledgerCount = Ledger::where('ledger_account_id', $employee->ledgerAccount->id)->count();
        expect($ledgerCount)->toBeGreaterThanOrEqual(3);
    }

    // 5. Verify employee compensation packages (active and pending)
    expect(EmployeeCompensation::where('status', EmployeeCompensation::STATUS_ACTIVE)->count())->toBeGreaterThanOrEqual(1);
    expect(EmployeeCompensation::where('status', EmployeeCompensation::STATUS_PENDING)->count())->toBeGreaterThanOrEqual(1);
});

it('aborts and does not seed when running in production environment', function () {
    App::detectEnvironment(fn () => 'production');

    expect(app()->isProduction())->toBeTrue();

    $this->seed(LocalDevelopmentSeeder::class);

    // Admin user and employees should NOT have been created by LocalDevelopmentSeeder
    expect(User::where('email', 'admin@example.com')->exists())->toBeFalse();
    expect(Employee::where('email', 'test.juan.delacruz@example.com')->exists())->toBeFalse();
});

it('aborts and does not seed when running in staging environment', function () {
    App::detectEnvironment(fn () => 'staging');

    expect(app()->environment('local'))->toBeFalse();

    $this->seed(LocalDevelopmentSeeder::class);

    // Admin user and employees should NOT have been created by LocalDevelopmentSeeder
    expect(User::where('email', 'admin@example.com')->exists())->toBeFalse();
    expect(Employee::where('email', 'test.juan.delacruz@example.com')->exists())->toBeFalse();
});

it('ensures default DatabaseSeeder does not seed test employees', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Employee::count())->toBe(0);
});
