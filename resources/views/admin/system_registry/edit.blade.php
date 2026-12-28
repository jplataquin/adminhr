<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h4 font-weight-bold mb-0">
                {{ __('Edit System Registry Setting') }}
            </h2>
            <a href="{{ route('admin.system-registry.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to List
            </a>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="container" style="max-width: 700px;">
            <!-- Breadcrumbs -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.system-registry.index') }}">System Registry</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit Setting</li>
                </ol>
            </nav>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form action="{{ route('admin.system-registry.update', $systemRegistry->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Key</label>
                            <input type="text" 
                                   class="form-control font-monospace text-uppercase" 
                                   value="{{ $systemRegistry->key }}" 
                                   disabled>
                            <div class="form-text">System Registry keys cannot be changed once created to avoid breaking dependencies.</div>
                        </div>

                        <div class="mb-3">
                            <label for="type" class="form-label fw-semibold">Data Type <span class="text-danger">*</span></label>
                            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                <option value="string" {{ old('type', $systemRegistry->type) === 'string' ? 'selected' : '' }}>String (Text)</option>
                                <option value="integer" {{ old('type', $systemRegistry->type) === 'integer' ? 'selected' : '' }}>Integer (Whole Number)</option>
                                <option value="float" {{ old('type', $systemRegistry->type) === 'float' ? 'selected' : '' }}>Float / Decimal</option>
                                <option value="boolean" {{ old('type', $systemRegistry->type) === 'boolean' ? 'selected' : '' }}>Boolean (True / False)</option>
                                <option value="json" {{ old('type', $systemRegistry->type) === 'json' ? 'selected' : '' }}>JSON / Array</option>
                            </select>
                            @error('type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="value" class="form-label fw-semibold">Value</label>
                            <textarea class="form-control font-mono @error('value') is-invalid @enderror" 
                                      id="value" 
                                      name="value" 
                                      rows="3" 
                                      placeholder="Value for this setting">{{ old('value', $systemRegistry->value) }}</textarea>
                            @error('value')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      id="description" 
                                      name="description" 
                                      rows="2" 
                                      placeholder="Optional explanation of what this setting controls">{{ old('description', $systemRegistry->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.system-registry.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Update Setting
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
