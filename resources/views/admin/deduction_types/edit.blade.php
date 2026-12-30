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

                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small font-weight-bold">Formula Expressions</span>
                                    <button type="button" class="btn btn-sm btn-outline-info py-0 px-2" data-bs-toggle="modal" data-bs-target="#testFormulaModal" id="openTestModalBtn">
                                        <i class="bi bi-calculator me-1"></i> Test Formulas
                                    </button>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="employee_formula" class="form-label small font-weight-bold">Employee Formula (ScriptLite)</label>
                                        <textarea class="form-control font-monospace @error('employee_formula') is-invalid @enderror" id="employee_formula" name="employee_formula" rows="3" placeholder="e.g. Basic * 0.05 / 2">{{ old('employee_formula', $deductionType->employee_formula) }}</textarea>
                                        <div class="form-text small text-muted">
                                            Calculates employee share. Variables: <code>Basic</code>, <code>Allowance</code>, <code>RateType</code>, <code>NetBasic</code>, <code>NetAllowance</code>, <code>CalculationType</code>.
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="employer_formula" class="form-label small font-weight-bold">Employer Formula (ScriptLite)</label>
                                        <textarea class="form-control font-monospace @error('employer_formula') is-invalid @enderror" id="employer_formula" name="employer_formula" rows="3" placeholder="e.g. Basic * 0.095 / 2">{{ old('employer_formula', $deductionType->employer_formula) }}</textarea>
                                        <div class="form-text small text-muted">
                                            Calculates employer counterpart. Variables: <code>Basic</code>, <code>Allowance</code>, <code>RateType</code>, <code>NetBasic</code>, <code>NetAllowance</code>, <code>CalculationType</code>.
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label small font-weight-bold">Description</label>
                                    <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" placeholder="Optional details regarding this deduction type...">{{ old('description', $deductionType->description) }}</textarea>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="enable_employer_share" name="enable_employer_share" value="1" {{ old('enable_employer_share', !$deductionType->disable_employer_share ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small font-weight-bold" for="enable_employer_share">Enable Employer Share</label>
                                        <div class="form-text small text-muted">When enabled, this deduction type will have an employer counterpart share.</div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="enable_exceed_employee" name="enable_exceed_employee" value="1" {{ old('enable_exceed_employee', $deductionType->enable_exceed_employee ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small font-weight-bold" for="enable_exceed_employee">Enable Exceed (Employee Share)</label>
                                        <div class="form-text small text-muted">When enabled, the employee deduction amount can be increased (but not decreased below original value) during payroll calculation.</div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="enable_exceed_employer" name="enable_exceed_employer" value="1" {{ old('enable_exceed_employer', $deductionType->enable_exceed_employer ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small font-weight-bold" for="enable_exceed_employer">Enable Exceed (Employer Share)</label>
                                        <div class="form-text small text-muted">When enabled, the employer counterpart deduction amount can be increased (but not decreased below original value) during payroll calculation.</div>
                                    </div>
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

    <!-- Test Formula Modal -->
    <div class="modal fade" id="testFormulaModal" tabindex="-1" aria-labelledby="testFormulaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="testFormulaModalLabel">
                        <i class="bi bi-calculator me-1 text-primary"></i> Test Deduction Formulas
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">
                        Simulate the evaluation of your deduction formulas using sample compensation figures (ScriptLite).
                    </p>

                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label for="test_basic" class="form-label small fw-bold">Sample Basic Salary (₱)</label>
                            <input type="number" id="test_basic" class="form-control" value="25000" step="0.01" min="0">
                        </div>
                        <div class="col-md-3">
                            <label for="test_allowance" class="form-label small fw-bold">Sample Allowance (₱)</label>
                            <input type="number" id="test_allowance" class="form-control" value="2000" step="0.01" min="0">
                        </div>
                        <div class="col-md-3">
                            <label for="test_rate_type" class="form-label small fw-bold">Sample Rate Type</label>
                            <select id="test_rate_type" class="form-select">
                                <option value="Monthly" selected>Monthly</option>
                                <option value="Daily">Daily</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="test_calculation_type" class="form-label small fw-bold">Sample Calculation Type</label>
                            <select id="test_calculation_type" class="form-select">
                                <option value="Bimonthly" selected>Bimonthly</option>
                                <option value="Monthly">Monthly</option>
                                <option value="Pro Rata">Pro Rata</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="modal_employee_formula" class="form-label small fw-bold">Employee Formula</label>
                            <textarea id="modal_employee_formula" class="form-control font-monospace" rows="3" placeholder="e.g. Basic * 0.05 / 2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_employer_formula" class="form-label small fw-bold">Employer Formula</label>
                            <textarea id="modal_employer_formula" class="form-control font-monospace" rows="3" placeholder="e.g. Basic * 0.095 / 2"></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mb-3">
                        <button type="button" class="btn btn-primary btn-sm" id="runTestFormulaBtn">
                            <i class="bi bi-play-fill me-1"></i> Calculate / Test
                        </button>
                    </div>

                    <!-- Results Section -->
                    <div id="test_results_container" style="display: none;">
                        <div class="card bg-body-tertiary border-0 shadow-sm">
                            <div class="card-body p-3">
                                <h6 class="fw-bold mb-3 small text-muted text-uppercase">Evaluation Results</h6>
                                
                                <div class="row g-3 text-center">
                                    <div class="col-md-6">
                                        <div class="border rounded p-3">
                                            <div class="small text-muted mb-1">Employee Share</div>
                                            <div class="h5 fw-bold text-danger mb-0" id="res_employee_share">₱ 0.00</div>
                                            <div class="small text-danger mt-1" id="res_employee_err" style="display: none;"></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border rounded p-3">
                                            <div class="small text-muted mb-1">Employer Share</div>
                                            <div class="h5 fw-bold text-primary mb-0" id="res_employer_share">₱ 0.00</div>
                                            <div class="small text-danger mt-1" id="res_employer_err" style="display: none;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success btn-sm" id="applyTestFormulasBtn">
                        <i class="bi bi-check-lg me-1"></i> Apply to Form
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const testModalEl = document.getElementById('testFormulaModal');
            const runBtn = document.getElementById('runTestFormulaBtn');
            const applyBtn = document.getElementById('applyTestFormulasBtn');

            if (testModalEl) {
                testModalEl.addEventListener('show.bs.modal', function() {
                    const pageEmpFormula = document.getElementById('employee_formula').value;
                    const pageEmprFormula = document.getElementById('employer_formula').value;
                    document.getElementById('modal_employee_formula').value = pageEmpFormula;
                    document.getElementById('modal_employer_formula').value = pageEmprFormula;
                });
            }

            if (runBtn) {
                runBtn.addEventListener('click', function() {
                    runBtn.disabled = true;
                    runBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Calculating...';

                    const payload = {
                        employee_formula: document.getElementById('modal_employee_formula').value,
                        employer_formula: document.getElementById('modal_employer_formula').value,
                        basic: document.getElementById('test_basic').value || 0,
                        allowance: document.getElementById('test_allowance').value || 0,
                        rate_type: document.getElementById('test_rate_type').value || 'Monthly',
                        calculation_type: document.getElementById('test_calculation_type')?.value || 'Bimonthly',
                        _token: '{{ csrf_token() }}'
                    };

                    fetch('{{ route("admin.deduction-types.test-formula") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(res => res.json())
                    .then(data => {
                        runBtn.disabled = false;
                        runBtn.innerHTML = '<i class="bi bi-play-fill me-1"></i> Calculate / Test';

                        document.getElementById('test_results_container').style.display = 'block';

                        // Employee Result
                        const empValEl = document.getElementById('res_employee_share');
                        const empErrEl = document.getElementById('res_employee_err');
                        if (data.employee_error) {
                            empValEl.textContent = 'Error';
                            empErrEl.textContent = data.employee_error;
                            empErrEl.style.display = 'block';
                        } else {
                            empValEl.textContent = data.employee_result_formatted !== null ? '₱ ' + data.employee_result_formatted : '₱ 0.00';
                            empErrEl.style.display = 'none';
                        }

                        // Employer Result
                        const emprValEl = document.getElementById('res_employer_share');
                        const emprErrEl = document.getElementById('res_employer_err');
                        if (data.employer_error) {
                            emprValEl.textContent = 'Error';
                            emprErrEl.textContent = data.employer_error;
                            emprErrEl.style.display = 'block';
                        } else {
                            emprValEl.textContent = data.employer_result_formatted !== null ? '₱ ' + data.employer_result_formatted : '₱ 0.00';
                            emprErrEl.style.display = 'none';
                        }
                        })
                    .catch(err => {
                        runBtn.disabled = false;
                        runBtn.innerHTML = '<i class="bi bi-play-fill me-1"></i> Calculate / Test';
                        alert('Error communicating with formula test endpoint.');
                    });
                });
            }

            if (applyBtn) {
                applyBtn.addEventListener('click', function() {
                    document.getElementById('employee_formula').value = document.getElementById('modal_employee_formula').value;
                    document.getElementById('employer_formula').value = document.getElementById('modal_employer_formula').value;
                    const modalInstance = bootstrap.Modal.getInstance(testModalEl);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                });
            }
        });
    </script>
</x-app-layout>
