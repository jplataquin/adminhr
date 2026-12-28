<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h4 font-weight-bold mb-0">
                {{ __('Deduction Types') }}
            </h2>
            <a href="{{ route('admin.deduction-types.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add New Type
            </a>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="container">
            <!-- Breadcrumbs -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.master-data') }}">Master Data</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Deduction Types</li>
                </ol>
            </nav>

            <!-- Success Messages -->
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
                                    <th class="px-4" style="width: 80px;">ID</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th class="text-center" style="width: 100px;">Priority</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th>Employer Share</th>
                                    <th>Created At</th>
                                    <th class="text-end px-4" style="width: 200px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($deductionTypes as $type)
                                    <tr>
                                        <td class="px-4 text-muted">{{ $type->id }}</td>
                                        <td>
                                            <strong>{{ $type->name }}</strong>
                                        </td>
                                        <td>
                                            @if($type->type === 'Statutory')
                                                <span class="badge bg-primary">Statutory</span>
                                            @else
                                                <span class="badge bg-info text-dark">Internal</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $type->priority }}</span>
                                        </td>
                                        <td class="small text-muted">
                                            {{ $type->description ?: '-' }}
                                        </td>
                                        <td>
                                            @if($type->is_active)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($type->disable_employer_share)
                                                <span class="badge bg-secondary-subtle text-secondary border">Disabled</span>
                                            @else
                                                <span class="badge bg-success-subtle text-success border">Enabled</span>
                                            @endif
                                        </td>
                                        <td class="small text-muted">
                                            {{ $type->created_at ? $type->created_at->format('M d, Y H:i') : '-' }}
                                        </td>
                                        <td class="text-end px-4">
                                            <div class="d-flex justify-content-end gap-1">
                                                <a href="{{ route('admin.deduction-types.edit', $type->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <form method="POST" action="{{ route('admin.deduction-types.destroy', $type->id) }}" data-confirm="Are you sure you want to delete this deduction type?" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <div class="fs-4 mb-2"><i class="bi bi-info-circle"></i></div>
                                            No deduction types are configured yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($deductionTypes->hasPages())
                        <div class="card-footer bg-transparent border-0 py-3">
                            {{ $deductionTypes->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
