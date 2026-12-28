<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 font-weight-bold">
            {{ __('Admin Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center p-4">
                            <div class="mb-3 text-primary">
                                <i class="bi bi-people-fill fs-1"></i>
                            </div>
                            <h5 class="card-title mb-3">User Management</h5>
                            <p class="card-text text-muted small">Manage system users, create new accounts, and reset passwords.</p>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-primary w-100 mt-3">
                                Go to Users
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center p-4">
                            <div class="mb-3 text-warning">
                                <i class="bi bi-shield-lock-fill fs-1"></i>
                            </div>
                            <h5 class="card-title mb-3">Role Management</h5>
                            <p class="card-text text-muted small">Create roles and assign granular module permissions.</p>
                            <a href="{{ route('admin.roles.index') }}" class="btn btn-primary w-100 mt-3">
                                Manage Roles
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center p-4">
                            <div class="mb-3 text-secondary">
                                <i class="bi bi-database-fill fs-1"></i>
                            </div>
                            <h5 class="card-title mb-3">Master Data</h5>
                            <p class="card-text text-muted small">Configure and manage system-wide static options and master records.</p>
                            <a href="{{ route('admin.master-data') }}" class="btn btn-primary w-100 mt-3">
                                Go to Master Data
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center p-4">
                            <div class="mb-3 text-success">
                                <i class="bi bi-key-fill fs-1"></i>
                            </div>
                            <h5 class="card-title mb-3">MCP Access Tokens</h5>
                            <p class="card-text text-muted small">Generate and manage bearer tokens for MCP HTTP authentication.</p>
                            <a href="{{ route('admin.tokens.index') }}" class="btn btn-primary w-100 mt-3">
                                Manage Tokens
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center p-4">
                            <div class="mb-3 text-info">
                                <i class="bi bi-person-badge-fill fs-1"></i>
                            </div>
                            <h5 class="card-title mb-3">ID Template Generator</h5>
                            <p class="card-text text-muted small">Manually create and preview employee ID cards with base64 export.</p>
                            <a href="{{ route('admin.id-generator') }}" class="btn btn-primary w-100 mt-3">
                                Open Generator
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center p-4">
                            <div class="mb-3 text-warning">
                                <i class="bi bi-sliders2 fs-1"></i>
                            </div>
                            <h5 class="card-title mb-3">System Registry</h5>
                            <p class="card-text text-muted small">Configure global system parameters, defaults, and calculations (e.g., days in a work month, default leaves).</p>
                            <a href="{{ route('admin.system-registry.index') }}" class="btn btn-primary w-100 mt-3">
                                Manage Registry
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
