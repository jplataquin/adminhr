<?php

use App\Models\User;
use App\Models\LedgerType;
use App\Models\LedgerAccount;
use App\Models\Ledger;
use App\Models\LedgerEntry;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('authenticated user can view the ledger accounts page and see reports button', function () {
    $response = $this->actingAs($this->user)->get('/ledger/accounts');

    $response->assertStatus(200);
    $response->assertSee('Reports');
    $response->assertSee(route('ledger.reports'));
});

test('authenticated user sees bulk entries button beside reports on ledger accounts page and not in main navbar', function () {
    $response = $this->actingAs($this->user)->get('/ledger/accounts');

    $response->assertStatus(200);
    // Button exists on ledger list view
    $response->assertSee('Bulk Entries');
    $response->assertSee(route('bulk-ledger-entry.list'));
    $response->assertSee('id="bulkEntriesBtn"', false);

    // Verify proximity in card-header: Reports and Bulk Entries are beside each other
    $content = $response->getContent();
    $reportsPos = strpos($content, route('ledger.reports'));
    $bulkPos = strpos($content, route('bulk-ledger-entry.list'));
    expect($reportsPos)->not->toBeFalse();
    expect($bulkPos)->not->toBeFalse();
    expect(abs($reportsPos - $bulkPos))->toBeLessThan(500);

    // Verify Bulk Entries is removed from the navbar
    $navPos = strpos($content, '<nav class="navbar');
    $navEndPos = strpos($content, '</nav>');
    $navbarContent = substr($content, $navPos, $navEndPos - $navPos);
    expect($navbarContent)->not->toContain('Bulk Entries');
    expect($navbarContent)->not->toContain('/bulk-ledger-entries');
});

test('authenticated user can access the ledger reports dashboard', function () {
    $response = $this->actingAs($this->user)->get(route('ledger.reports'));

    $response->assertStatus(200);
    $response->assertSee('Ledger Reporting Dashboard');
    $response->assertSee('Periodic Movement Report');
    $response->assertSee(route('ledger.reports.periodic-movement'));
});

test('authenticated user can view the periodic movement report form page', function () {
    $response = $this->actingAs($this->user)->get(route('ledger.reports.periodic-movement'));

    $response->assertStatus(200);
    $response->assertSee('Periodic Movement Report');
    $response->assertSee('From Date');
    $response->assertSee('To Date');
    $response->assertSee(route('ledger.reports.periodic-movement.generate'));
    $response->assertSee('target="_blank"', false);
    $response->assertSee('name="only_with_employee"', false);
    $response->assertSee('Only accounts with mapped employee ID');
});

test('authenticated user can generate periodic movement report in dedicated layout with correct calculations', function () {
    $type = LedgerType::create(['text' => 'General Fund']);

    $account = new LedgerAccount();
    $account->name = 'Account Alpha';
    $account->type_category = 'Operating';
    $account->status = 'APRV';
    $account->created_by = $this->user->id;
    $account->save();

    $ledger = new Ledger();
    $ledger->name = 'Alpha Ledger';
    $ledger->ledger_account_id = $account->id;
    $ledger->ledger_type_id = $type->id;
    $ledger->status = 'APRV';
    $ledger->created_by = $this->user->id;
    $ledger->save();

    // 1. Entry before period (Previous balance)
    // Credit 500, Debit 100 => Net Prev Balance = 400
    $entry1 = new LedgerEntry();
    $entry1->ledger_id = $ledger->id;
    $entry1->status = 'APRV';
    $entry1->type = 'CRED';
    $entry1->tag = 'REGU';
    $entry1->particular = 'Prev Credit';
    $entry1->quantity = 1;
    $entry1->unit_amount = 500.00;
    $entry1->date = '2026-01-10';
    $entry1->created_by = $this->user->id;
    $entry1->save();

    $entry2 = new LedgerEntry();
    $entry2->ledger_id = $ledger->id;
    $entry2->status = 'APRV';
    $entry2->type = 'DEBI';
    $entry2->tag = 'REGU';
    $entry2->particular = 'Prev Debit';
    $entry2->quantity = 1;
    $entry2->unit_amount = 100.00;
    $entry2->date = '2026-01-12';
    $entry2->created_by = $this->user->id;
    $entry2->save();

    // 2. Entries in period (2026-02-01 to 2026-02-28)
    // Credit 250, Debit 50
    $entry3 = new LedgerEntry();
    $entry3->ledger_id = $ledger->id;
    $entry3->status = 'APRV';
    $entry3->type = 'CRED';
    $entry3->tag = 'REGU';
    $entry3->particular = 'Period Credit';
    $entry3->quantity = 1;
    $entry3->unit_amount = 250.00;
    $entry3->date = '2026-02-05';
    $entry3->created_by = $this->user->id;
    $entry3->save();

    $entry4 = new LedgerEntry();
    $entry4->ledger_id = $ledger->id;
    $entry4->status = 'APRV';
    $entry4->type = 'DEBI';
    $entry4->tag = 'REGU';
    $entry4->particular = 'Period Debit';
    $entry4->quantity = 1;
    $entry4->unit_amount = 50.00;
    $entry4->date = '2026-02-15';
    $entry4->created_by = $this->user->id;
    $entry4->save();

    $accountZero = new LedgerAccount();
    $accountZero->name = 'Account Zero Balance';
    $accountZero->type_category = 'Operating';
    $accountZero->status = 'APRV';
    $accountZero->created_by = $this->user->id;
    $accountZero->save();

    $ledgerZero = new Ledger();
    $ledgerZero->name = 'Zero Ledger';
    $ledgerZero->ledger_account_id = $accountZero->id;
    $ledgerZero->ledger_type_id = $type->id;
    $ledgerZero->status = 'APRV';
    $ledgerZero->created_by = $this->user->id;
    $ledgerZero->save();

    // Total should be: 400 (prev) + 250 (credit) - 50 (debit) = 600

    $response = $this->actingAs($this->user)->get(route('ledger.reports.periodic-movement.generate', [
        'ledger_type_id' => $type->id,
        'date_from' => '2026-02-01',
        'date_to' => '2026-02-28',
    ]));

    $response->assertStatus(200);
    $response->assertSee('Periodic Movement Report');
    $response->assertSee('General Fund');
    $response->assertSee('Account Alpha');
    $response->assertSee('Account Zero Balance');
    $response->assertSee('400.00'); // Previous Balance
    $response->assertSee('Increased this Period');
    $response->assertSee('Decreased this Period');
    $response->assertDontSee('Increased this Period (Credit)');
    $response->assertDontSee('Decreased this Period (Debit)');
    $response->assertSee('+250.00'); // Credit
    $response->assertSee('-50.00'); // Debit
    $response->assertSee('600.00'); // Total
    $response->assertSee(route('ledger.reports.periodic-movement.print', [
        'ledger_type_id' => $type->id,
        'date_from' => '2026-02-01',
        'date_to' => '2026-02-28',
    ]));
    $response->assertSee('id="tablePrintBtn"', false);
    $response->assertSee('id="topPrintBtn"', false);
    $response->assertSee('id="hideZeroBalance"', false);
    $response->assertSee('id="headerAccountsCount"', false);
    $response->assertSee('Hide rows with zero balance');
    $response->assertSee('data-is-zero-balance="0"', false);
    $response->assertSee('data-is-zero-balance="1"', false);
});

test('can filter periodic movement report to only accounts with mapped employee ID', function () {
    $division = Division::first() ?? Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = Department::first() ?? Department::create(['name' => 'Dept 1', 'code' => 'DP1', 'division_id' => $division->id]);
    $position = Position::first() ?? Position::create(['name' => 'Pos 1', 'code' => 'P1']);

    $employee = new Employee();
    $employee->firstname = 'John';
    $employee->lastname = 'Doe';
    $employee->birthdate = '1990-01-01';
    $employee->gender = 'M';
    $employee->marital_status = 'SING';
    $employee->current_address = 'Address';
    $employee->permanent_address = 'Address';
    $employee->educational_attainment = 'BD';
    $employee->division_id = $division->id;
    $employee->department_id = $department->id;
    $employee->position_id = $position->id;
    $employee->employment_status = 'REGU';
    $employee->duty_status = 'ONDU';
    $employee->employment_start_date = '2020-01-01';
    $employee->created_by = $this->user->id;
    $employee->save();

    $type = LedgerType::create(['text' => 'Employee Accounts']);

    // Account with employee
    $accountWithEmp = new LedgerAccount();
    $accountWithEmp->name = 'Account With Employee';
    $accountWithEmp->employee_id = $employee->id;
    $accountWithEmp->status = 'APRV';
    $accountWithEmp->created_by = $this->user->id;
    $accountWithEmp->save();

    $ledgerWithEmp = new Ledger();
    $ledgerWithEmp->name = 'Ledger With Employee';
    $ledgerWithEmp->ledger_account_id = $accountWithEmp->id;
    $ledgerWithEmp->ledger_type_id = $type->id;
    $ledgerWithEmp->status = 'APRV';
    $ledgerWithEmp->created_by = $this->user->id;
    $ledgerWithEmp->save();

    // Account without employee
    $accountNoEmp = new LedgerAccount();
    $accountNoEmp->name = 'Account Without Employee';
    $accountNoEmp->employee_id = null;
    $accountNoEmp->status = 'APRV';
    $accountNoEmp->created_by = $this->user->id;
    $accountNoEmp->save();

    $ledgerNoEmp = new Ledger();
    $ledgerNoEmp->name = 'Ledger Without Employee';
    $ledgerNoEmp->ledger_account_id = $accountNoEmp->id;
    $ledgerNoEmp->ledger_type_id = $type->id;
    $ledgerNoEmp->status = 'APRV';
    $ledgerNoEmp->created_by = $this->user->id;
    $ledgerNoEmp->save();

    // 1. Without only_with_employee filter: both accounts should be present
    $responseUnfiltered = $this->actingAs($this->user)->get(route('ledger.reports.periodic-movement.generate', [
        'ledger_type_id' => $type->id,
        'date_from' => '2026-01-01',
        'date_to' => '2026-12-31',
    ]));

    $responseUnfiltered->assertStatus(200);
    $responseUnfiltered->assertSee('Account With Employee');
    $responseUnfiltered->assertSee('Account Without Employee');

    // 2. With only_with_employee = 1: only Account With Employee should be present
    $responseFiltered = $this->actingAs($this->user)->get(route('ledger.reports.periodic-movement.generate', [
        'ledger_type_id' => $type->id,
        'date_from' => '2026-01-01',
        'date_to' => '2026-12-31',
        'only_with_employee' => '1',
    ]));

    $responseFiltered->assertStatus(200);
    $responseFiltered->assertSee('Account With Employee');
    $responseFiltered->assertDontSee('Account Without Employee');
    $responseFiltered->assertSee('Mapped Employees Only');
});

test('authenticated user can view dedicated print page of periodic movement report', function () {
    $type = LedgerType::create(['text' => 'Print Test Fund']);

    $account = new LedgerAccount();
    $account->name = 'Print Account Alpha';
    $account->type_category = 'Operating';
    $account->status = 'APRV';
    $account->created_by = $this->user->id;
    $account->save();

    $ledger = new Ledger();
    $ledger->name = 'Print Ledger Alpha';
    $ledger->ledger_account_id = $account->id;
    $ledger->ledger_type_id = $type->id;
    $ledger->status = 'APRV';
    $ledger->created_by = $this->user->id;
    $ledger->save();

    $entry = new LedgerEntry();
    $entry->ledger_id = $ledger->id;
    $entry->status = 'APRV';
    $entry->type = 'CRED';
    $entry->tag = 'REGU';
    $entry->particular = 'Print Credit';
    $entry->quantity = 1;
    $entry->unit_amount = 300.00;
    $entry->date = '2026-03-05';
    $entry->created_by = $this->user->id;
    $entry->save();

    // Zero balance account
    $accountZero = new LedgerAccount();
    $accountZero->name = 'Print Account Zero';
    $accountZero->type_category = 'Operating';
    $accountZero->status = 'APRV';
    $accountZero->created_by = $this->user->id;
    $accountZero->save();

    $ledgerZero = new Ledger();
    $ledgerZero->name = 'Print Ledger Zero';
    $ledgerZero->ledger_account_id = $accountZero->id;
    $ledgerZero->ledger_type_id = $type->id;
    $ledgerZero->status = 'APRV';
    $ledgerZero->created_by = $this->user->id;
    $ledgerZero->save();

    // 1. Regular print page (includes both)
    $response = $this->actingAs($this->user)->get(route('ledger.reports.periodic-movement.print', [
        'ledger_type_id' => $type->id,
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-31',
    ]));

    $response->assertStatus(200);
    $response->assertSee('Print Preview: Periodic Movement Report');
    $response->assertSee('Print Account Alpha');
    $response->assertSee('Print Account Zero');
    $response->assertSee('+300.00');
    $response->assertSee('window.print()', false);

    // 2. Print page with hide_zero=1
    $responseHideZero = $this->actingAs($this->user)->get(route('ledger.reports.periodic-movement.print', [
        'ledger_type_id' => $type->id,
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-31',
        'hide_zero' => '1',
    ]));

    $responseHideZero->assertStatus(200);
    $responseHideZero->assertSee('Print Account Alpha');
    $responseHideZero->assertDontSee('Print Account Zero');
    $responseHideZero->assertSee('Zero Balances Excluded');
});

test('periodic movement report sorts accounts alphabetically by default', function () {
    $type = LedgerType::create(['text' => 'Alpha Order Test Type']);

    $names = ['Zulu Account', 'Bravo Account', 'Alpha Account'];
    foreach ($names as $name) {
        $acc = new LedgerAccount();
        $acc->name = $name;
        $acc->type_category = 'Operating';
        $acc->status = 'APRV';
        $acc->created_by = $this->user->id;
        $acc->save();

        $led = new Ledger();
        $led->name = 'Ledger ' . $name;
        $led->ledger_account_id = $acc->id;
        $led->ledger_type_id = $type->id;
        $led->status = 'APRV';
        $led->created_by = $this->user->id;
        $led->save();
    }

    $response = $this->actingAs($this->user)->get(route('ledger.reports.periodic-movement.generate', [
        'ledger_type_id' => $type->id,
        'date_from' => '2026-01-01',
        'date_to' => '2026-12-31',
    ]));

    $response->assertStatus(200);
    $html = $response->getContent();

    $posAlpha = strpos($html, 'Alpha Account');
    $posBravo = strpos($html, 'Bravo Account');
    $posZulu = strpos($html, 'Zulu Account');

    expect($posAlpha)->toBeLessThan($posBravo);
    expect($posBravo)->toBeLessThan($posZulu);

    // Also verify on the print page
    $responsePrint = $this->actingAs($this->user)->get(route('ledger.reports.periodic-movement.print', [
        'ledger_type_id' => $type->id,
        'date_from' => '2026-01-01',
        'date_to' => '2026-12-31',
    ]));

    $responsePrint->assertStatus(200);
    $printHtml = $responsePrint->getContent();

    $posAlphaPrint = strpos($printHtml, 'Alpha Account');
    $posBravoPrint = strpos($printHtml, 'Bravo Account');
    $posZuluPrint = strpos($printHtml, 'Zulu Account');

    expect($posAlphaPrint)->toBeLessThan($posBravoPrint);
    expect($posBravoPrint)->toBeLessThan($posZuluPrint);
});
