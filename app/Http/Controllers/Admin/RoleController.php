<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->paginate(10);
        $permissions = Permission::all();

        // Group permissions by module (prefix before the dot)
        $groupedPermissions = $permissions->groupBy(function ($permission) {
            $parts = explode('.', $permission->name);
            return ucfirst($parts[0]);
        });

        return view('admin.roles.index', compact('roles', 'groupedPermissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        $role = Role::create(['name' => $request->name]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->route('admin.roles.index')->with('status', 'Role created successfully.');
    }

    public function update(Request $request, Role $role)
    {
        if ($role->name === 'Super Admin' && $request->filled('name') && $request->name !== 'Super Admin') {
            return redirect()->route('admin.roles.index')->with('error', 'Cannot rename the Super Admin role.');
        }

        $rules = [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ];

        if ($request->has('update_permissions')) {
            $rules['name'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['name'] = ['required', 'string', 'max:255', 'unique:roles,name,' . $role->id];
        }

        $request->validate($rules);

        if ($request->filled('name') && !$request->has('update_permissions')) {
            $role->update(['name' => $request->name]);
        }

        if ($request->has('update_permissions')) {
            $role->syncPermissions($request->permissions ?? []);
        }

        return redirect()->route('admin.roles.index')->with('status', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        if ($role->name === 'Super Admin') {
            return redirect()->route('admin.roles.index')->with('error', 'The Super Admin role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('admin.roles.index')->with('status', 'Role deleted successfully.');
    }
}
