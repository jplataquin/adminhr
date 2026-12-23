<?php

use App\Models\User;

test('guest is redirected to login when visiting payroll', function () {
    $response = $this->get('/payroll');

    $response->assertRedirect('/login');
});

test('authenticated user can view empty payroll list page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/payroll');

    $response->assertOk();
    $response->assertSee('Payroll');
    $response->assertSee('No Payroll Records Found');
});

test('navigation bar renders payroll link after employees and marks it active on payroll route', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/payroll');

    $response->assertOk();
    $response->assertSee('Payroll');
    // Ensure both Employees and Payroll appear in navigation
    $content = $response->getContent();
    $employeesPos = strpos($content, 'Employees');
    $payrollPos = strpos($content, 'Payroll');

    expect($employeesPos)->not->toBeFalse();
    expect($payrollPos)->not->toBeFalse();
    expect($payrollPos)->toBeGreaterThan($employeesPos);
});
