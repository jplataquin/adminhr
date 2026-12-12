<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\LedgerAccount;
use App\Models\Ledger;
use App\Models\LedgerType;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->user = User::factory()->create();
});

function createTestEmployee(array $attributes = []): Employee {
    $division = Division::first() ?? Division::create(['name' => 'Admin Div', 'code' => 'ADMDIV']);
    $department = Department::first() ?? Department::create(['name' => 'HR Dept', 'code' => 'HRDEPT', 'division_id' => $division->id]);
    $position = Position::first() ?? Position::create(['name' => 'Staff', 'code' => 'STAFF']);

    $employee = new Employee();
    $employee->firstname = $attributes['firstname'] ?? 'John';
    $employee->lastname = $attributes['lastname'] ?? 'Doe';
    $employee->birthdate = '1990-01-01';
    $employee->religion = 'None';
    $employee->gender = 'M';
    $employee->marital_status = 'SING';
    $employee->current_address = '123 St';
    $employee->permanent_address = '123 St';
    $employee->educational_attainment = 'BD';
    $employee->position_id = $position->id;
    $employee->division_id = $division->id;
    $employee->department_id = $department->id;
    $employee->employment_status = $attributes['employment_status'] ?? 'REGU';
    $employee->duty_status = 'ONDU';
    $employee->employment_start_date = '2020-01-01';
    $employee->created_by = User::first()->id;

    foreach ($attributes as $key => $val) {
        $employee->$key = $val;
    }

    $employee->save();
    return $employee;
}

it('generates SSS, PhilHealth, and Pag-IBIG ledger types with Accounts Payable prototype', function () {
    // Ensure clean state for target ledger types
    LedgerType::whereIn('text', [
        'SSS Contributions',
        'PhilHealth Contributions',
        'Pag-IBIG Contributions',
    ])->forceDelete();

    $exitCode = Artisan::call('app:setup-employee-ledgers');
    expect($exitCode)->toBe(0);

    $sss = LedgerType::where('text', 'SSS Contributions')->first();
    $philhealth = LedgerType::where('text', 'PhilHealth Contributions')->first();
    $pagibig = LedgerType::where('text', 'Pag-IBIG Contributions')->first();

    expect($sss)->not->toBeNull();
    expect($sss->prototype)->toBe(LedgerType::PROTOTYPE_ACCOUNTS_PAYABLE);

    expect($philhealth)->not->toBeNull();
    expect($philhealth->prototype)->toBe(LedgerType::PROTOTYPE_ACCOUNTS_PAYABLE);

    expect($pagibig)->not->toBeNull();
    expect($pagibig->prototype)->toBe(LedgerType::PROTOTYPE_ACCOUNTS_PAYABLE);
});

it('creates approved ledger account and approved ledgers for eligible employees without ledger account', function () {
    $emp = createTestEmployee([
        'prefix' => 'Engr.',
        'firstname' => 'Juan',
        'middlename' => 'Santos',
        'lastname' => 'Dela Cruz',
        'suffix' => 'Jr.',
        'employment_status' => 'REGU',
    ]);

    // Remove the auto-created ledger account to simulate an employee lacking one
    LedgerAccount::where('employee_id', $emp->id)->forceDelete();
    expect(LedgerAccount::where('employee_id', $emp->id)->first())->toBeNull();

    $exitCode = Artisan::call('app:setup-employee-ledgers');
    expect($exitCode)->toBe(0);

    $account = LedgerAccount::where('employee_id', $emp->id)->first();
    expect($account)->not->toBeNull();
    // Name format: "{prefix} {firstname} {lastname} {suffix}" with trimmed spaces (excluding middlename)
    expect($account->name)->toBe('Engr. Juan Dela Cruz Jr.');
    expect($account->status)->toBe('APRV');
    expect($account->approved_by)->not->toBeNull();

    // Verify 3 ledgers exist under this account and are approved
    $ledgers = Ledger::where('ledger_account_id', $account->id)->get();
    expect($ledgers)->toHaveCount(3);

    $ledgerNames = $ledgers->pluck('name')->toArray();
    expect($ledgerNames)->toContain('SSS Contributions');
    expect($ledgerNames)->toContain('PhilHealth Contributions');
    expect($ledgerNames)->toContain('Pag-IBIG Contributions');

    foreach ($ledgers as $ledger) {
        expect($ledger->status)->toBe('APRV');
        expect($ledger->approved_by)->not->toBeNull();
    }
});

it('adds the 3 ledger types with approved status if employee already has a ledger account', function () {
    $emp = createTestEmployee([
        'prefix' => '',
        'firstname' => 'Maria',
        'middlename' => 'Lourdes',
        'lastname' => 'Clara',
        'suffix' => '',
        'employment_status' => 'PROB',
    ]);

    // An account already exists (created by Employee boot)
    $account = LedgerAccount::where('employee_id', $emp->id)->first();
    expect($account)->not->toBeNull();

    $exitCode = Artisan::call('app:setup-employee-ledgers');
    expect($exitCode)->toBe(0);

    // Ensure ledgers are added under this existing account
    $ledgers = Ledger::where('ledger_account_id', $account->id)->get();
    expect($ledgers)->toHaveCount(3);

    foreach ($ledgers as $ledger) {
        expect($ledger->status)->toBe('APRV');
        expect($ledger->approved_by)->not->toBeNull();
    }
});

it('does not process employees with other employment statuses or soft-deleted employees', function () {
    $resignedEmp = createTestEmployee([
        'firstname' => 'Resigned',
        'lastname' => 'User',
        'employment_status' => 'RSGN',
    ]);
    LedgerAccount::where('employee_id', $resignedEmp->id)->forceDelete();

    $deletedEmp = createTestEmployee([
        'firstname' => 'Deleted',
        'lastname' => 'User',
        'employment_status' => 'REGU',
    ]);
    LedgerAccount::where('employee_id', $deletedEmp->id)->forceDelete();
    $deletedEmp->delete();

    $exitCode = Artisan::call('app:setup-employee-ledgers');
    expect($exitCode)->toBe(0);

    // Neither should have an account created
    expect(LedgerAccount::where('employee_id', $resignedEmp->id)->first())->toBeNull();
    expect(LedgerAccount::where('employee_id', $deletedEmp->id)->first())->toBeNull();
});

it('is idempotent when run multiple times', function () {
    $emp = createTestEmployee([
        'firstname' => 'Idempotent',
        'lastname' => 'Tester',
        'employment_status' => 'REGU',
    ]);

    Artisan::call('app:setup-employee-ledgers');
    $firstRunCount = Ledger::whereHas('Account', fn($q) => $q->where('employee_id', $emp->id))->count();
    expect($firstRunCount)->toBe(3);

    Artisan::call('app:setup-employee-ledgers');
    $secondRunCount = Ledger::whereHas('Account', fn($q) => $q->where('employee_id', $emp->id))->count();
    expect($secondRunCount)->toBe(3);
});
