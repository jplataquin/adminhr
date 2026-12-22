<?php

use App\Models\BulkLedgerEntry;
use App\Models\Employee;
use App\Models\EmployeeCompensation;
use App\Models\Ledger;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerType;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create([
        'is_admin' => true,
    ]);
});

test('review dashboard displays 0 count when no items are pending review', function () {
    $response = $this->actingAs($this->user)->get('/review');

    $response->assertOk();
    $response->assertSee('Ledger Accounts (0)');
    $response->assertSee('Ledgers (0)');
    $response->assertSee('Ledger Entries (0)');
    $response->assertSee('Bulk Ledger Entries (0)');
    $response->assertSee('Employee Compensation (0)');
});

test('review dashboard displays correct pending item counts for each category', function () {
    $employee = new Employee();
    $employee->firstname = 'Jane';
    $employee->lastname = 'Doe';
    $employee->birthdate = '1995-05-15';
    $employee->gender = 'F';
    $employee->marital_status = 'SING';
    $employee->current_address = '123 Main St';
    $employee->permanent_address = '123 Main St';
    $employee->educational_attainment = 'BD';
    $employee->duty_status = 'ONDU';
    $employee->email = 'jane.doe@example.com';
    $employee->employment_status = 'REGU';
    $employee->employment_start_date = '2026-01-01';
    $employee->created_by = $this->user->id;
    $employee->save();

    // The auto-created employee ledger account is marked as APRV so it doesn't affect our pending count
    if ($employee->ledgerAccount) {
        $employee->ledgerAccount->update(['status' => 'APRV']);
    }

    // Create 10 pending employee compensations (as in example "Employee Compensation (10)")
    for ($i = 0; $i < 10; $i++) {
        EmployeeCompensation::create([
            'employee_id' => $employee->id,
            'type' => 'Monthly',
            'basic' => 30000 + ($i * 1000),
            'status' => 'PEND',
            'created_by' => $this->user->id,
        ]);
    }

    // Create 1 active compensation (should NOT be counted)
    EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Daily',
        'basic' => 800,
        'status' => 'ACTV',
        'created_by' => $this->user->id,
    ]);

    // Create 2 pending ledger accounts
    $account1 = LedgerAccount::create([
        'name' => 'Pending Account 1',
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);
    $account2 = LedgerAccount::create([
        'name' => 'Pending Account 2 (RDEL)',
        'status' => 'RDEL',
        'created_by' => $this->user->id,
    ]);
    // 1 approved account (should NOT be counted)
    LedgerAccount::create([
        'name' => 'Approved Account',
        'status' => 'APRV',
        'created_by' => $this->user->id,
    ]);

    // Create 3 pending ledgers
    $ledgerType = LedgerType::create(['text' => 'Operating']);
    $ledger1 = new Ledger();
    $ledger1->name = 'Pending Ledger 1';
    $ledger1->ledger_account_id = $account1->id;
    $ledger1->ledger_type_id = $ledgerType->id;
    $ledger1->status = 'PEND';
    $ledger1->description = 'Test';
    $ledger1->template = 'Standard';
    $ledger1->unit = 'PHP';
    $ledger1->created_by = $this->user->id;
    $ledger1->save();

    $ledger2 = new Ledger();
    $ledger2->name = 'Pending Ledger 2 (RDEL)';
    $ledger2->ledger_account_id = $account1->id;
    $ledger2->ledger_type_id = $ledgerType->id;
    $ledger2->status = 'RDEL';
    $ledger2->description = 'Test';
    $ledger2->template = 'Standard';
    $ledger2->unit = 'PHP';
    $ledger2->created_by = $this->user->id;
    $ledger2->save();

    $ledger3 = new Ledger();
    $ledger3->name = 'Pending Ledger 3';
    $ledger3->ledger_account_id = $account1->id;
    $ledger3->ledger_type_id = $ledgerType->id;
    $ledger3->status = 'PEND';
    $ledger3->description = 'Test';
    $ledger3->template = 'Standard';
    $ledger3->unit = 'PHP';
    $ledger3->created_by = $this->user->id;
    $ledger3->save();

    // 1 approved ledger (should NOT be counted)
    $ledgerApproved = new Ledger();
    $ledgerApproved->name = 'Approved Ledger';
    $ledgerApproved->ledger_account_id = $account1->id;
    $ledgerApproved->ledger_type_id = $ledgerType->id;
    $ledgerApproved->status = 'APRV';
    $ledgerApproved->description = 'Test';
    $ledgerApproved->template = 'Standard';
    $ledgerApproved->unit = 'PHP';
    $ledgerApproved->created_by = $this->user->id;
    $ledgerApproved->save();

    // Create 4 pending ledger entries
    for ($i = 0; $i < 4; $i++) {
        $entry = new LedgerEntry();
        $entry->ledger_id = $ledger1->id;
        $entry->status = $i === 0 ? 'RDEL' : 'PEND';
        $entry->type = 'CRED';
        $entry->tag = 'REGU';
        $entry->particular = "Entry #{$i}";
        $entry->quantity = 1;
        $entry->unit_amount = 100;
        $entry->date = '2026-12-01';
        $entry->created_by = $this->user->id;
        $entry->save();
    }
    // 1 approved entry (should NOT be counted)
    $approvedEntry = new LedgerEntry();
    $approvedEntry->ledger_id = $ledger1->id;
    $approvedEntry->status = 'APRV';
    $approvedEntry->type = 'CRED';
    $approvedEntry->tag = 'REGU';
    $approvedEntry->particular = "Approved Entry";
    $approvedEntry->quantity = 1;
    $approvedEntry->unit_amount = 100;
    $approvedEntry->date = '2026-12-01';
    $approvedEntry->created_by = $this->user->id;
    $approvedEntry->save();

    // Create 1 pending bulk ledger entry
    BulkLedgerEntry::create([
        'status' => 'PEND',
        'description' => 'Pending Batch',
        'created_by' => $this->user->id,
    ]);
    // 1 approved bulk ledger entry (should NOT be counted)
    BulkLedgerEntry::create([
        'status' => 'APRV',
        'description' => 'Approved Batch',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get('/review');

    $response->assertOk();
    $response->assertSee('Employee Compensation (10)');
    $response->assertSee('Ledger Accounts (2)');
    $response->assertSee('Ledgers (3)');
    $response->assertSee('Ledger Entries (4)');
    $response->assertSee('Bulk Ledger Entries (1)');
});

test('review dashboard counts update dynamically when items are approved', function () {
    $employee = new Employee();
    $employee->firstname = 'Jane';
    $employee->lastname = 'Doe';
    $employee->birthdate = '1995-05-15';
    $employee->gender = 'F';
    $employee->marital_status = 'SING';
    $employee->current_address = '123 Main St';
    $employee->permanent_address = '123 Main St';
    $employee->educational_attainment = 'BD';
    $employee->duty_status = 'ONDU';
    $employee->email = 'jane.doe@example.com';
    $employee->employment_status = 'REGU';
    $employee->employment_start_date = '2026-01-01';
    $employee->created_by = $this->user->id;
    $employee->save();

    if ($employee->ledgerAccount) {
        $employee->ledgerAccount->update(['status' => 'APRV']);
    }

    $comp = EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get('/review');
    $response->assertSee('Employee Compensation (1)');

    // Approve compensation
    $comp->update(['status' => 'ACTV']);

    $responseAfter = $this->actingAs($this->user)->get('/review');
    $responseAfter->assertSee('Employee Compensation (0)');
});

test('review dashboard view fallback computes counts when rendered without parameters', function () {
    $this->actingAs($this->user);
    $rendered = view('review.dashboard')->render();

    expect($rendered)->toContain('Ledger Accounts (0)');
    expect($rendered)->toContain('Ledgers (0)');
    expect($rendered)->toContain('Ledger Entries (0)');
    expect($rendered)->toContain('Bulk Ledger Entries (0)');
    expect($rendered)->toContain('Employee Compensation (0)');
});
