<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h4 font-weight-bold mb-0">
                {{ __('System Registry') }}
            </h2>
            <a href="{{ route('admin.system-registry.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add New Setting
            </a>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="container">
            <!-- Breadcrumbs -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                    <li class="breadcrumb-item active" aria-current="page">System Registry</li>
                </ol>
            </nav>

            <!-- Alerts -->
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- List Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="px-4" style="width: 80px;">#</th>
                                    <th>Key (ALL_CAPS)</th>
                                    <th>Value</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th class="text-end px-4" style="width: 180px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($registries as $index => $item)
                                    <tr>
                                        <td class="px-4 text-muted">{{ $registries->firstItem() + $index }}</td>
                                        <td>
                                            <code class="fw-bold fs-6">{{ $item->key }}</code>
                                            @if($item->isDefault())
                                                <span class="badge bg-secondary ms-1 small" title="Protected Default Key"><i class="bi bi-lock-fill"></i> Default</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="font-mono">{{ $item->value ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary text-uppercase">{{ $item->type }}</span>
                                        </td>
                                        <td class="text-muted small">
                                            {{ $item->description ?? '-' }}
                                        </td>
                                        <td class="text-end px-4">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="{{ route('admin.system-registry.edit', $item->id) }}" class="btn btn-outline-secondary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                @if($item->isDefault())
                                                    <button type="button" class="btn btn-outline-secondary disabled" title="Default system settings cannot be deleted" disabled>
                                                        <i class="bi bi-lock-fill text-muted"></i>
                                                    </button>
                                                @else
                                                    <form action="{{ route('admin.system-registry.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this setting?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <i class="bi bi-sliders2 fs-1 d-block mb-3 text-secondary"></i>
                                            <h5 class="fw-semibold">No System Registry Settings</h5>
                                            <p class="small mb-3">No key-value settings have been configured in the system registry yet.</p>
                                            <a href="{{ route('admin.system-registry.create') }}" class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i> Add First Setting
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($registries->hasPages())
                    <div class="card-footer bg-transparent border-0 py-3">
                        {{ $registries->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
