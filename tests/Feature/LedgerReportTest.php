<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('authenticated user can view the ledger accounts page and see reports button', function () {
    $response = $this->actingAs($this->user)->get('/ledger/accounts');

    $response->assertStatus(200);
    $response->assertSee('Reports');
    $response->assertSee(route('ledger.reports'));
});

test('authenticated user can access the ledger reports dashboard', function () {
    $response = $this->actingAs($this->user)->get(route('ledger.reports'));

    $response->assertStatus(200);
    $response->assertSee('Ledger Reporting Dashboard');
    $response->assertSee('Periodic Movement Report');
});
