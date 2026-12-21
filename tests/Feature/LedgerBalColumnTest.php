<?php

use App\Models\User;
use App\Models\Ledger;
use App\Models\LedgerAccount;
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
});
