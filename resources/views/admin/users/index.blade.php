<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h4 font-weight-bold mb-0">
                {{ __('User Management') }}
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Users</li>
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

            <div class="row">
                <!-- User List -->
                <div class="col-lg-8 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-header py-3">
                            <h5 class="mb-0">System Users</h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($users as $user)
                                        <tr>
                                            <td>
                                                <div class="fw-bold">{{ $user->name }}</div>
                                            </td>
                                            <td>{{ $user->email }}</td>
                                            <td>
                                                @if ($user->is_admin)
                                                    <span class="badge bg-danger me-1">Admin</span>
                                                @endif
                                                @forelse ($user->roles as $userRole)
                                                    <span class="badge bg-primary me-1">{{ $userRole->name }}</span>
                                                @empty
                                                    @if (!$user->is_admin)
                                                        <span class="badge bg-secondary">No Role</span>
                                                    @endif
                                                @endforelse
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#assignRolesModal{{ $user->id }}">
                                                    Assign Roles
                                                </button>
                                                <form action="{{ route('admin.users.reset-password', $user) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" onclick="return confirm('Are you sure you want to reset the password for {{ $user->name }}?')">
                                                        Reset Password
                                                    </button>
                                                </form>

                                                <!-- Assign Roles Modal -->
                                                <div class="modal fade" id="assignRolesModal{{ $user->id }}" tabindex="-1" aria-labelledby="assignRolesModalLabel{{ $user->id }}" aria-hidden="true">
                                                    <div class="modal-dialog text-start">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title" id="assignRolesModalLabel{{ $user->id }}">Assign Roles for {{ $user->name }}</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form action="{{ route('admin.users.update-roles', $user) }}" method="POST">
                                                                @csrf
                                                                @method('PUT')
                                                                <div class="modal-body">
                                                                    <p class="small text-muted mb-3">Select the roles you wish to assign to this user.</p>
                                                                    @forelse($roles as $role)
                                                                        <div class="form-check mb-2">
                                                                            <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->name }}" id="user_role_{{ $user->id }}_{{ $role->id }}" {{ $user->hasRole($role->name) ? 'checked' : '' }}>
                                                                            <label class="form-check-label" for="user_role_{{ $user->id }}_{{ $role->id }}">
                                                                                <span class="fw-semibold">{{ $role->name }}</span>
                                                                                <span class="text-muted small">({{ $role->permissions->count() }} permissions)</span>
                                                                            </label>
                                                                        </div>
                                                                    @empty
                                                                        <div class="text-muted small">No roles available. Please create roles first.</div>
                                                                    @endforelse
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="btn btn-primary btn-sm">Save Roles</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($users->hasPages())
                            <div class="card-footer py-3">
                                {{ $users->links() }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Create User Form -->
                <div class="col-lg-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-header py-3">
                            <h5 class="mb-0">Create New User</h5>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('admin.users.store') }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <x-input-label for="name" :value="__('Name')" />
                                    <x-text-input id="name" name="name" type="text" class="mt-1 d-block w-100" :value="old('name')" required autofocus />
                                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                                </div>

                                <div class="mb-3">
                                    <x-input-label for="email" :value="__('Email')" />
                                    <x-text-input id="email" name="email" type="email" class="mt-1 d-block w-100" :value="old('email')" required />
                                    <x-input-error class="mt-2" :messages="$errors->get('email')" />
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Assign Roles</label>
                                    @forelse($roles as $role)
                                        <div class="form-check mb-1">
                                            <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->name }}" id="new_role_{{ $role->id }}" {{ in_array($role->name, old('roles', [])) ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="new_role_{{ $role->id }}">
                                                {{ $role->name }}
                                            </label>
                                        </div>
                                    @empty
                                        <div class="text-muted small">No roles created yet.</div>
                                    @endforelse
                                </div>

                                <div class="mb-3 form-check">
                                    <input type="checkbox" name="is_admin" class="form-check-input" id="is_admin" value="1">
                                    <label class="form-check-label" for="is_admin">Grant Admin Access</label>
                                </div>

                                <div class="d-grid">
                                    <x-primary-button>
                                        {{ __('Create User') }}
                                    </x-primary-button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
