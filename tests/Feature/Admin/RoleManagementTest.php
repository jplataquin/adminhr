<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create(['is_admin' => true]);
});

test('non-admin cannot access role management', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $response = $this->actingAs($user)->get('/admin/roles');
    $response->assertRedirect('/dashboard');
});

test('admin can view roles index page with grouped permissions and permissions button', function () {
    $response = $this->actingAs($this->admin)->get('/admin/roles');

    $response->assertOk();
    $response->assertSee('Role Management');
    $response->assertSee('Super Admin');
    $response->assertSee('Create New Role');
    $response->assertSee('Permissions');
    $response->assertSee('Employees');
    $response->assertSee('Ledger');
    $response->assertSee('Alerts');
});

test('admin can create a new role with permissions', function () {
    $response = $this->actingAs($this->admin)->post('/admin/roles', [
        'name' => 'HR Specialist',
        'permissions' => [
            'employees.view',
            'employees.create',
            'employees.update',
        ],
    ]);

    $response->assertRedirect('/admin/roles');
    $response->assertSessionHas('status');

    $role = Role::findByName('HR Specialist');
    expect($role)->not->toBeNull();
    expect($role->hasPermissionTo('employees.view'))->toBeTrue();
    expect($role->hasPermissionTo('employees.create'))->toBeTrue();
    expect($role->hasPermissionTo('employees.update'))->toBeTrue();
    expect($role->hasPermissionTo('employees.delete'))->toBeFalse();
});

test('admin can update role name without clearing existing permissions', function () {
    $role = Role::create(['name' => 'Auditor']);
    $role->givePermissionTo('ledger.view');

    $response = $this->actingAs($this->admin)->put("/admin/roles/{$role->id}", [
        'name' => 'Lead Auditor',
    ]);

    $response->assertRedirect('/admin/roles');
    $response->assertSessionHas('status');

    $updatedRole = Role::findById($role->id);
    expect($updatedRole->name)->toBe('Lead Auditor');
    // Ensure permission was retained
    expect($updatedRole->hasPermissionTo('ledger.view'))->toBeTrue();
});

test('admin can update role permissions via dedicated permissions form', function () {
    $role = Role::create(['name' => 'Auditor']);
    $role->givePermissionTo('ledger.view');

    $response = $this->actingAs($this->admin)->put("/admin/roles/{$role->id}", [
        'update_permissions' => 1,
        'permissions' => [
            'ledger.view',
            'ledger.review',
        ],
    ]);

    $response->assertRedirect('/admin/roles');
    $response->assertSessionHas('status');

    $updatedRole = Role::findById($role->id);
    expect($updatedRole->name)->toBe('Auditor');
    expect($updatedRole->hasPermissionTo('ledger.view'))->toBeTrue();
    expect($updatedRole->hasPermissionTo('ledger.review'))->toBeTrue();
});

test('admin cannot delete super admin role', function () {
    $superAdminRole = Role::findByName('Super Admin');

    $response = $this->actingAs($this->admin)->delete("/admin/roles/{$superAdminRole->id}");

    $response->assertRedirect('/admin/roles');
    $response->assertSessionHas('error');
    expect(Role::where('name', 'Super Admin')->exists())->toBeTrue();
});

test('admin can delete a custom role', function () {
    $role = Role::create(['name' => 'Temporary Staff']);

    $response = $this->actingAs($this->admin)->delete("/admin/roles/{$role->id}");

    $response->assertRedirect('/admin/roles');
    $response->assertSessionHas('status');
    expect(Role::where('name', 'Temporary Staff')->exists())->toBeFalse();
});

test('admin can assign roles to a new user upon creation', function () {
    $role = Role::create(['name' => 'Payroll Clerk']);

    $response = $this->actingAs($this->admin)->post('/admin/users', [
        'name' => 'Jane Smith',
        'email' => 'janesmith@example.com',
        'is_admin' => 0,
        'roles' => [$role->name],
    ]);

    $response->assertRedirect();
    $newUser = User::where('email', 'janesmith@example.com')->first();
    expect($newUser)->not->toBeNull();
    expect($newUser->hasRole('Payroll Clerk'))->toBeTrue();
});

test('admin can update an existing users roles', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $role1 = Role::create(['name' => 'Role A']);
    $role2 = Role::create(['name' => 'Role B']);

    $user->assignRole($role1);
    expect($user->hasRole('Role A'))->toBeTrue();

    $response = $this->actingAs($this->admin)->put("/admin/users/{$user->id}/roles", [
        'roles' => [$role2->name],
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status');

    $freshUser = $user->fresh();
    expect($freshUser->hasRole('Role A'))->toBeFalse();
    expect($freshUser->hasRole('Role B'))->toBeTrue();
});
