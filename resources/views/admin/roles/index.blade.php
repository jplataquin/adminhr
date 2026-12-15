<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h4 font-weight-bold mb-0">
                {{ __('Role Management') }}
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Roles</li>
                </ol>
            </nav>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="container">
            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill me-2 fs-4"></i>
                        <div>{{ session('status') }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
                        <div>{{ session('error') }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="row">
                <!-- Roles List -->
                <div class="col-lg-7 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-header py-3">
                            <h5 class="mb-0">Roles</h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Role Name</th>
                                        <th>Permissions</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($roles as $role)
                                        <tr>
                                            <td>
                                                <div class="fw-bold">{{ $role->name }}</div>
                                            </td>
                                            <td>
                                                @if($role->name === 'Super Admin')
                                                    <span class="badge bg-primary">All Permissions (Bypass)</span>
                                                @else
                                                    <span class="badge bg-info text-dark">{{ $role->permissions->count() }} permissions</span>
                                                    <div class="small text-muted text-truncate" style="max-width: 250px;" title="{{ $role->permissions->pluck('name')->join(', ') }}">
                                                        {{ $role->permissions->pluck('name')->join(', ') }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                @if($role->name !== 'Super Admin')
                                                    <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editRoleNameModal{{ $role->id }}">
                                                        Edit
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-info me-1" data-bs-toggle="modal" data-bs-target="#editRolePermissionsModal{{ $role->id }}">
                                                        Permissions
                                                    </button>
                                                    <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete role {{ $role->name }}?')">
                                                            Delete
                                                        </button>
                                                    </form>

                                                    <!-- Edit Role Name Modal -->
                                                    <div class="modal fade" id="editRoleNameModal{{ $role->id }}" tabindex="-1" aria-labelledby="editRoleNameModalLabel{{ $role->id }}" aria-hidden="true">
                                                        <div class="modal-dialog text-start">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title" id="editRoleNameModalLabel{{ $role->id }}">Edit Role Name</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <form action="{{ route('admin.roles.update', $role) }}" method="POST">
                                                                    @csrf
                                                                    @method('PUT')
                                                                    <div class="modal-body">
                                                                        <div class="mb-3">
                                                                            <label class="form-label fw-bold">Role Name</label>
                                                                            <input type="text" name="name" class="form-control" value="{{ $role->name }}" required>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                                        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Edit Role Permissions Modal -->
                                                    <div class="modal fade" id="editRolePermissionsModal{{ $role->id }}" tabindex="-1" aria-labelledby="editRolePermissionsModalLabel{{ $role->id }}" aria-hidden="true">
                                                        <div class="modal-dialog modal-lg text-start">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title" id="editRolePermissionsModalLabel{{ $role->id }}">Permissions: {{ $role->name }}</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <form action="{{ route('admin.roles.update', $role) }}" method="POST">
                                                                    @csrf
                                                                    @method('PUT')
                                                                    <input type="hidden" name="update_permissions" value="1">
                                                                    <div class="modal-body">
                                                                        <p class="small text-muted mb-3">Select the permissions to grant to the <strong>{{ $role->name }}</strong> role.</p>
                                                                        <div class="row g-3">
                                                                            @foreach($groupedPermissions as $group => $perms)
                                                                                <div class="col-md-4">
                                                                                    <div class="border rounded p-2 h-100">
                                                                                        <h6 class="border-bottom pb-1 mb-2 text-primary small fw-bold">{{ $group }}</h6>
                                                                                        @foreach($perms as $permission)
                                                                                            <div class="form-check form-check-sm mb-1">
                                                                                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" id="edit_perm_{{ $role->id }}_{{ $permission->id }}" {{ $role->hasPermissionTo($permission->name) ? 'checked' : '' }}>
                                                                                                <label class="form-check-label small" for="edit_perm_{{ $role->id }}_{{ $permission->id }}">
                                                                                                    {{ explode('.', $permission->name)[1] ?? $permission->name }}
                                                                                                </label>
                                                                                            </div>
                                                                                        @endforeach
                                                                                    </div>
                                                                                </div>
                                                                            @endforeach
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                                        <button type="submit" class="btn btn-primary btn-sm">Save Permissions</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @else
                                                    <span class="badge bg-secondary">System Protected</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">No roles found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($roles->hasPages())
                            <div class="card-footer py-3">
                                {{ $roles->links() }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Create Role Form -->
                <div class="col-lg-5">
                    <div class="card shadow-sm border-0">
                        <div class="card-header py-3">
                            <h5 class="mb-0">Create New Role</h5>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('admin.roles.store') }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-bold">Role Name</label>
                                    <input id="name" name="name" type="text" class="form-control" value="{{ old('name') }}" placeholder="e.g. HR Staff, Auditor" required autofocus />
                                    @error('name')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold mb-2">Assign Permissions</label>
                                    <div class="row g-2">
                                        @foreach($groupedPermissions as $group => $perms)
                                            <div class="col-12 mb-2">
                                                <div class="border rounded p-2">
                                                    <div class="d-flex justify-content-between align-items-center border-bottom pb-1 mb-2">
                                                        <h6 class="text-primary small fw-bold mb-0">{{ $group }}</h6>
                                                    </div>
                                                    <div class="row g-1">
                                                        @foreach($perms as $permission)
                                                            <div class="col-6">
                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" id="perm_{{ $permission->id }}" {{ in_array($permission->name, old('permissions', [])) ? 'checked' : '' }}>
                                                                    <label class="form-check-label small" for="perm_{{ $permission->id }}">
                                                                        {{ explode('.', $permission->name)[1] ?? $permission->name }}
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        Create Role
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
