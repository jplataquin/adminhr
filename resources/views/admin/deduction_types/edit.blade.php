<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h4 font-weight-bold mb-0">
                {{ __('Edit Deduction Type') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="container">
            <!-- Breadcrumbs -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.master-data') }}">Master Data</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.deduction-types.index') }}">Deduction Types</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit #{{ $deductionType->id }}</li>
                </ol>
            </nav>

            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <!-- Validation Errors -->
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0 small">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('admin.deduction-types.update', $deductionType->id) }}">
                                @csrf
                                @method('PUT')

                                <div class="mb-3">
                                    <label for="name" class="form-label small font-weight-bold">Type Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $deductionType->name) }}" required placeholder="e.g. SSS Loan, Pag-IBIG Loan, Cash Advance" autofocus>
                                    <div class="form-text small text-muted">Enter a unique descriptive name for this deduction classification.</div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="type" class="form-label small font-weight-bold">Classification (Type) <span class="text-danger">*</span></label>
                                        <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                            <option value="Statutory" {{ old('type', $deductionType->type) === 'Statutory' ? 'selected' : '' }}>Statutory (Government / Mandated)</option>
                                            <option value="Internal" {{ old('type', $deductionType->type) === 'Internal' ? 'selected' : '' }}>Internal (Company / Loan / Other)</option>
                                        </select>
                                        <div class="form-text small text-muted">Statutory items can be linked to compensation statutory benefits.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="priority" class="form-label small font-weight-bold">Priority [Integer] <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control @error('priority') is-invalid @enderror" id="priority" name="priority" value="{{ old('priority', $deductionType->priority) }}" min="0" step="1" required placeholder="0">
                                        <div class="form-text small text-muted">Order during deduction processing (lower values first).</div>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="employee_formula" class="form-label small font-weight-bold">Employee Formula (ScriptLite)</label>
                                        <textarea class="form-control font-monospace @error('employee_formula') is-invalid @enderror" id="employee_formula" name="employee_formula" rows="3" placeholder="e.g. Basic * 0.05 / 2">{{ old('employee_formula', $deductionType->employee_formula) }}</textarea>
                                        <div class="form-text small text-muted">
                                            Calculates employee share. Variables: <code>Basic</code>, <code>Allowance</code>.
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="employer_formula" class="form-label small font-weight-bold">Employer Formula (ScriptLite)</label>
                                        <textarea class="form-control font-monospace @error('employer_formula') is-invalid @enderror" id="employer_formula" name="employer_formula" rows="3" placeholder="e.g. Basic * 0.095 / 2">{{ old('employer_formula', $deductionType->employer_formula) }}</textarea>
                                        <div class="form-text small text-muted">
                                            Calculates employer counterpart. Variables: <code>Basic</code>, <code>Allowance</code>.
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label small font-weight-bold">Description</label>
                                    <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" placeholder="Optional details regarding this deduction type...">{{ old('description', $deductionType->description) }}</textarea>
                                </div>

                                <div class="mb-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $deductionType->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="is_active">Active (available for employee deductions)</label>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.deduction-types.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
                                    <button type="submit" class="btn btn-primary btn-sm">Update Deduction Type</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
