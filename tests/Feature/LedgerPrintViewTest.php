<?php

use App\Models\User;
use App\Models\Ledger;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerType;

it('renders matching summary cards and columns on print ledger view', function () {
    $user = User::factory()->create();

    $account = new LedgerAccount();
    $account->name = 'Printing Account';
    $account->status = 'APRV';
    $account->created_by = $user->id;
    $account->save();

    $ledgerType = LedgerType::create(['text' => 'General Operations']);

    $ledger = new Ledger();
    $ledger->name = 'Printing Operations Ledger';
    $ledger->ledger_account_id = $account->id;
    $ledger->ledger_type_id = $ledgerType->id;
    $ledger->status = 'APRV';
    $ledger->description = 'Print View Ledger';
    $ledger->template = 'Standard';
    $ledger->unit = 'PHP';
    $ledger->created_by = $user->id;
    $ledger->save();

    // Entry 1 (oldest): CRED 10 @ 50.00 = 500.00
    $e1 = new LedgerEntry();
    $e1->ledger_id = $ledger->id;
    $e1->particular = 'Initial Deposit';
    $e1->date = '2026-12-01';
    $e1->type = 'CRED';
    $e1->tag = 'General';
    $e1->quantity = 10;
    $e1->unit_amount = 50.00;
    $e1->status = 'APRV';
    $e1->created_by = $user->id;
    $e1->save();

    // Entry 2 (newest): DEBI 2 @ 100.00 = 200.00
    $e2 = new LedgerEntry();
    $e2->ledger_id = $ledger->id;
    $e2->particular = 'Supply Expense';
    $e2->date = '2026-12-02';
    $e2->type = 'DEBI';
    $e2->tag = 'General';
    $e2->quantity = 2;
    $e2->unit_amount = 100.00;
    $e2->status = 'APRV';
    $e2->created_by = $user->id;
    $e2->save();

    $response = $this->actingAs($user)->get("/ledger/print/{$ledger->id}");
    $response->assertOk();

    $content = $response->getContent();

    // Verify Account and Ledger Name fields in details table
    expect($content)->toContain('Account');
    expect($content)->toContain('<th>Ledger Name</th>');

    // Verify 4 summary cards
    expect($content)->toContain('Entries');
    expect($content)->toContain('Credit');
    expect($content)->toContain('Debit');
    expect($content)->toContain('Balance');

    // Values in summary cards: Entries: 2, Credit: 500.00, Debit: 200.00, Balance: 300.00
    $response->assertSee('500.00');
    $response->assertSee('200.00');
    $response->assertSee('300.00');

    // Verify all table column headers matching display view
    expect($content)->toContain('<th class="text-center">Status</th>');
    expect($content)->toContain('<th class="text-center">Tag</th>');
    expect($content)->toContain('<th>Particular</th>');
    expect($content)->toContain('<th class="text-center">Date</th>');
    expect($content)->toContain('<th class="text-center">Quantity</th>');
    expect($content)->toContain('<th class="text-center">Unit Amount</th>');
    expect($content)->toContain('<th class="text-center">(+) Credit</th>');
    expect($content)->toContain('<th class="text-center">(-) Debit</th>');
    expect($content)->toContain('<th class="text-center">Bal.</th>');

    // Verify Status column value is displayed
    expect($content)->toContain('>APRV<');

    // Verify Unit Amount formatting (50.00 and 100.00)
    expect($content)->toContain('50.00');
    expect($content)->toContain('100.00');

    // Verify running balances:
    // Newest row (DEBI 200): row_bal = 300.00
    // Oldest row (CRED 500): row_bal = 500.00
    // Both 300.00 and 500.00 should be present
    expect($content)->toContain('300.00');
    expect($content)->toContain('500.00');
});
