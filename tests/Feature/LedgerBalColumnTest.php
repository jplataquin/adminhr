<?php

use App\Models\User;
use App\Models\Ledger;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerType;

it('renders Bal. column after (-) Debit in ledger display table', function () {
    $user = User::factory()->create();

    $account = new LedgerAccount();
    $account->name = 'Operations Account';
    $account->status = 'APRV';
    $account->created_by = $user->id;
    $account->save();

    $ledgerType = LedgerType::create(['text' => 'Operations']);

    $ledger = new Ledger();
    $ledger->name = 'Vehicle Maintenance';
    $ledger->ledger_account_id = $account->id;
    $ledger->ledger_type_id = $ledgerType->id;
    $ledger->status = 'APRV';
    $ledger->description = 'Vehicle Maintenance Ledger';
    $ledger->template = 'Standard';
    $ledger->unit = 'PHP';
    $ledger->created_by = $user->id;
    $ledger->save();

    $response = $this->actingAs($user)->get("/ledger/{$ledger->id}");

    $response->assertOk();
    $content = $response->getContent();

    // Verify Bal. header appears after (-) Debit in the table header
    $debitHeaderPos = strpos($content, '(-) Debit');
    $balHeaderPos = strpos($content, '<th class="text-center">Bal.</th>');
    expect($debitHeaderPos)->not->toBeFalse();
    expect($balHeaderPos)->not->toBeFalse();
    expect($balHeaderPos)->toBeGreaterThan($debitHeaderPos);

    // Verify JS formula Credit - Debit is present
    expect($content)->toContain('balVal = creditVal - debitVal');
    expect($content)->toContain("t.td({class:'text-center fw-bold'},bal)");
    expect($content)->toContain('$numberFormat(item.unit_amount,2)');
});

it('renders Bal. column after (-) Debit in review ledger display table', function () {
    $user = User::factory()->create();

    $account = new LedgerAccount();
    $account->name = 'Review Account';
    $account->status = 'APRV';
    $account->created_by = $user->id;
    $account->save();

    $ledger = new Ledger();
    $ledger->name = 'Review Maintenance';
    $ledger->ledger_account_id = $account->id;
    $ledger->status = 'PEND';
    $ledger->description = 'Review Ledger';
    $ledger->template = 'Standard';
    $ledger->unit = 'PHP';
    $ledger->created_by = $user->id;
    $ledger->save();

    $response = $this->actingAs($user)->get("/review/ledger/{$ledger->id}");

    $response->assertOk();
    $content = $response->getContent();

    // Verify Bal. header appears after (-) Debit in the table header
    $debitHeaderPos = strpos($content, '(-) Debit');
    $balHeaderPos = strpos($content, '<th class="text-center">Bal.</th>');
    expect($debitHeaderPos)->not->toBeFalse();
    expect($balHeaderPos)->not->toBeFalse();
    expect($balHeaderPos)->toBeGreaterThan($debitHeaderPos);

    // Verify JS formula Credit - Debit is present
    expect($content)->toContain('balVal = creditVal - debitVal');
    expect($content)->toContain("t.td({class:'text-center fw-bold'},bal)");
    expect($content)->toContain('$numberFormat(item.unit_amount,2)');
});

it('renders Entries, Credit, Debit, Balance summary cards on ledger display', function () {
    $user = User::factory()->create();

    $account = new LedgerAccount();
    $account->name = 'Finance Account';
    $account->status = 'APRV';
    $account->created_by = $user->id;
    $account->save();

    $ledger = new Ledger();
    $ledger->name = 'Petty Cash Fund';
    $ledger->ledger_account_id = $account->id;
    $ledger->status = 'APRV';
    $ledger->description = 'Petty Cash Ledger';
    $ledger->template = 'General';
    $ledger->unit = 'PHP';
    $ledger->created_by = $user->id;
    $ledger->save();

    // Create 2 approved entries: Credit 500, Debit 150
    $creditEntry = new LedgerEntry();
    $creditEntry->ledger_id = $ledger->id;
    $creditEntry->particular = 'Replenishment';
    $creditEntry->date = '2026-12-01';
    $creditEntry->type = 'CRED';
    $creditEntry->tag = 'General';
    $creditEntry->quantity = 1;
    $creditEntry->unit_amount = 500.00;
    $creditEntry->status = 'APRV';
    $creditEntry->created_by = $user->id;
    $creditEntry->save();

    $debitEntry = new LedgerEntry();
    $debitEntry->ledger_id = $ledger->id;
    $debitEntry->particular = 'Office Supplies';
    $debitEntry->date = '2026-12-02';
    $debitEntry->type = 'DEBI';
    $debitEntry->tag = 'General';
    $debitEntry->quantity = 1;
    $debitEntry->unit_amount = 150.00;
    $debitEntry->status = 'APRV';
    $debitEntry->created_by = $user->id;
    $debitEntry->save();

    $response = $this->actingAs($user)->get("/ledger/{$ledger->id}");
    $response->assertOk();

    $content = $response->getContent();

    // Verify 4 summary card labels
    expect($content)->toContain('Entries');
    expect($content)->toContain('Credit');
    expect($content)->toContain('Debit');
    expect($content)->toContain('Balance');

    // Verify IDs exist
    expect($content)->toContain('id="total_entries"');
    expect($content)->toContain('id="total_credit"');
    expect($content)->toContain('id="total_debit"');
    expect($content)->toContain('id="total_balance"');

    // Verify initial values passed from controller
    $response->assertSee('500.00'); // total_credit
    $response->assertSee('150.00'); // total_debit
    $response->assertSee('350.00'); // total_balance (500 - 150)
});

it('returns total_entries and total_balance in entries api response', function () {
    $user = User::factory()->create();

    $account = new LedgerAccount();
    $account->name = 'API Test Account';
    $account->status = 'APRV';
    $account->created_by = $user->id;
    $account->save();

    $ledger = new Ledger();
    $ledger->name = 'API Test Ledger';
    $ledger->ledger_account_id = $account->id;
    $ledger->status = 'APRV';
    $ledger->description = 'API Test';
    $ledger->template = 'Test';
    $ledger->unit = 'PHP';
    $ledger->created_by = $user->id;
    $ledger->save();

    // 1 Credit (1000), 1 Debit (250)
    $c = new LedgerEntry();
    $c->ledger_id = $ledger->id;
    $c->particular = 'Deposit';
    $c->date = '2026-12-01';
    $c->type = 'CRED';
    $c->tag = 'General';
    $c->quantity = 10;
    $c->unit_amount = 100.00; // 1,000.00
    $c->status = 'APRV';
    $c->created_by = $user->id;
    $c->save();

    $d = new LedgerEntry();
    $d->ledger_id = $ledger->id;
    $d->particular = 'Withdrawal';
    $d->date = '2026-12-02';
    $d->type = 'DEBI';
    $d->tag = 'General';
    $d->quantity = 5;
    $d->unit_amount = 50.00; // 250.00
    $d->status = 'APRV';
    $d->created_by = $user->id;
    $d->save();

    $response = $this->actingAs($user)->getJson("/api/ledger/{$ledger->id}/entries");
    $response->assertOk();

    $data = $response->json('data');
    expect($data['total_entries'])->toBe(2);
    expect((float) $data['total_credit'])->toEqual(1000.00);
    expect((float) $data['total_debit'])->toEqual(250.00);
    expect((float) $data['total_balance'])->toEqual(750.00); // 1000 - 250
});

it('renders Entries, Credit, Debit, Balance summary cards on review ledger display', function () {
    $user = User::factory()->create();

    $account = new LedgerAccount();
    $account->name = 'Review Summary Account';
    $account->status = 'APRV';
    $account->created_by = $user->id;
    $account->save();

    $ledger = new Ledger();
    $ledger->name = 'Review Summary Ledger';
    $ledger->ledger_account_id = $account->id;
    $ledger->status = 'PEND';
    $ledger->description = 'Review Ledger';
    $ledger->template = 'General';
    $ledger->unit = 'PHP';
    $ledger->created_by = $user->id;
    $ledger->save();

    $creditEntry = new LedgerEntry();
    $creditEntry->ledger_id = $ledger->id;
    $creditEntry->particular = 'Credit Item';
    $creditEntry->date = '2026-12-01';
    $creditEntry->type = 'CRED';
    $creditEntry->tag = 'General';
    $creditEntry->quantity = 2;
    $creditEntry->unit_amount = 300.00; // 600.00
    $creditEntry->status = 'APRV';
    $creditEntry->created_by = $user->id;
    $creditEntry->save();

    $response = $this->actingAs($user)->get("/review/ledger/{$ledger->id}");
    $response->assertOk();

    $content = $response->getContent();
    expect($content)->toContain('Entries');
    expect($content)->toContain('Credit');
    expect($content)->toContain('Debit');
    expect($content)->toContain('Balance');
    expect($content)->toContain('id="total_entries"');
    expect($content)->toContain('id="total_balance"');
    $response->assertSee('600.00'); // total_credit and total_balance
});

it('returns valid data structure even when ledger does not exist in entries api response', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson('/api/ledger/999999/entries');
    $response->assertOk();

    $json = $response->json();
    expect($json['status'])->toBe(1);
    expect($json['data'])->toBeArray();
    expect($json['data']['rows'])->toBeArray();
    expect($json['data']['total_entries'])->toBe(0);
    expect((float) $json['data']['total_credit'])->toEqual(0.00);
    expect((float) $json['data']['total_debit'])->toEqual(0.00);
    expect((float) $json['data']['total_balance'])->toEqual(0.00);
});

