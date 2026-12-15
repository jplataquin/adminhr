<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('super admin has access to all actions across modules', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->assignRole('Super Admin');

    expect($admin->can('employees.view'))->toBeTrue();
    expect($admin->can('employees.create'))->toBeTrue();
    expect($admin->can('employees.update'))->toBeTrue();
    expect($admin->can('employees.delete'))->toBeTrue();
    expect($admin->can('employees.request_delete'))->toBeTrue();
    expect($admin->can('employees.review'))->toBeTrue();

    expect($admin->can('ledger.view'))->toBeTrue();
    expect($admin->can('ledger.create'))->toBeTrue();
    expect($admin->can('ledger.update'))->toBeTrue();
    expect($admin->can('ledger.delete'))->toBeTrue();
    expect($admin->can('ledger.request_delete'))->toBeTrue();
    expect($admin->can('ledger.review'))->toBeTrue();

    expect($admin->can('alerts.view'))->toBeTrue();
    expect($admin->can('alerts.create'))->toBeTrue();
    expect($admin->can('alerts.update'))->toBeTrue();
    expect($admin->can('alerts.delete'))->toBeTrue();
    expect($admin->can('alerts.request_delete'))->toBeTrue();
    expect($admin->can('alerts.review'))->toBeTrue();
});

test('user without permissions cannot access protected routes and receives 403', function () {
    $regularUser = User::factory()->create(['is_admin' => false]);

    // Attempt to access employees list
    $response = $this->actingAs($regularUser)->get('/employees');
    $response->assertForbidden();

    // Attempt to access alerts
    $response = $this->actingAs($regularUser)->get('/alerts');
    $response->assertForbidden();

    // Attempt to access ledger accounts
    $response = $this->actingAs($regularUser)->get('/ledger/accounts');
    $response->assertForbidden();

    // Attempt to access review dashboard
    $response = $this->actingAs($regularUser)->get('/review');
    $response->assertForbidden();
});

test('user with specific permission can access only allowed endpoints', function () {
    $employeeViewer = User::factory()->create(['is_admin' => false]);
    $employeeViewer->givePermissionTo('employees.view');

    // Should be able to view employees
    $response = $this->actingAs($employeeViewer)->get('/employees');
    $response->assertOk();

    // Should NOT be able to view alerts
    $response = $this->actingAs($employeeViewer)->get('/alerts');
    $response->assertForbidden();

    // Should NOT be able to access create employee page
    $response = $this->actingAs($employeeViewer)->get('/employee/create');
    $response->assertForbidden();

    // Give employee.create permission
    $employeeViewer->givePermissionTo('employees.create');

    // Should now be able to access create employee page
    $response = $this->actingAs($employeeViewer)->get('/employee/create');
    $response->assertOk();
});

test('user with ledger review permission can access review ledger pages', function () {
    $reviewer = User::factory()->create(['is_admin' => false]);
    $reviewer->givePermissionTo('ledger.review');

    $response = $this->actingAs($reviewer)->get('/review');
    $response->assertOk();

    $response = $this->actingAs($reviewer)->get('/review/ledgers');
    $response->assertOk();

    // Should not be able to review employee compensations without employees.review
    $response = $this->actingAs($reviewer)->get('/review/employee-compensations');
    $response->assertForbidden();
});
