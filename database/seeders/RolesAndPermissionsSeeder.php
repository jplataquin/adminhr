<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $modules = [
            'employees',
            'ledger',
            'alerts',
            'payroll',
        ];

        $actions = [
            'view',
            'create',
            'update',
            'delete',
            'request_delete',
            'review',
        ];

        $allPermissions = [];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $permissionName = "{$module}.{$action}";
                $permission = Permission::firstOrCreate(['name' => $permissionName]);
                $allPermissions[] = $permission;
            }
        }

        // Create Super Admin role and assign all permissions
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin']);
        $superAdminRole->syncPermissions($allPermissions);

        // Assign Super Admin role to users with is_admin = true
        $admins = User::where('is_admin', true)->get();
        foreach ($admins as $admin) {
            if (!$admin->hasRole('Super Admin')) {
                $admin->assignRole($superAdminRole);
            }
        }
    }
}
