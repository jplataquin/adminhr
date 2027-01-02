<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="h4 font-weight-bold mb-1">
                    {{ __('Edit Deduction Type') }}
                </h2>
                <div class="small text-muted">Editing deduction classification #{{ $deductionType->id }} — {{ $deductionType->name }}</div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.deduction-types.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Deduction Types
                </a>
            </div>
        </div>
    </x-slot>

    <!-- CodeMirror Assets for Syntax Highlighting -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/codemirror@5.65.18/lib/codemirror.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/codemirror@5.65.18/theme/dracula.min.css">
    <style>
        .cm-s-dracula.CodeMirror {
            border-radius: 0.5rem;
            font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 0.875rem;
            height: auto;
            min-height: 200px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.25);
            border: 1px solid rgba(0,0,0,0.125);
        }
        .cm-s-dracula .CodeMirror-gutters {
            border-right: 1px solid rgba(255,255,255,0.1);
        }
        .CodeMirror-scroll {
            min-height: 200px;
        }
        .variable-chip {
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            user-select: none;
        }
        .variable-chip:hover {
            transform: translateY(-1px);
        }
    </style>

    <div class="py-4">
        <div class="container-fluid px-4 px-xl-5">
            <!-- Breadcrumbs -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.master-data') }}">Master Data</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.deduction-types.index') }}">Deduction Types</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit #{{ $deductionType->id }}</li>
                </ol>
            </nav>

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="alert alert-danger shadow-sm mb-4">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please correct the following errors:</div>
                    <ul class="mb-0 small ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.deduction-types.update', $deductionType->id) }}" id="deductionTypeForm">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    <!-- Left Column: Details & Configuration -->
                    <div class="col-12 col-xl-4 col-lg-5">
                        <!-- Basic Information Card -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header py-3">
                                <h6 class="card-title fw-bold mb-0">
                                    <i class="bi bi-info-circle me-1 text-primary"></i> General Information
                                </h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="mb-3">
                                    <label for="name" class="form-label small font-weight-bold">Type Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $deductionType->name) }}" required placeholder="e.g. SSS Loan, Pag-IBIG Loan, Cash Advance" autofocus>
                                    <div class="form-text small text-muted">Enter a unique descriptive name for this deduction classification.</div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-7">
                                        <label for="type" class="form-label small font-weight-bold">Classification (Type) <span class="text-danger">*</span></label>
                                        <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                            <option value="Statutory" {{ old('type', $deductionType->type) === 'Statutory' ? 'selected' : '' }}>Statutory (Mandated)</option>
                                            <option value="Internal" {{ old('type', $deductionType->type) === 'Internal' ? 'selected' : '' }}>Internal (Company / Loan)</option>
                                        </select>
                                        <div class="form-text small text-muted">Statutory items link to statutory benefits.</div>
                                    </div>
                                    <div class="col-md-5">
                                        <label for="priority" class="form-label small font-weight-bold">Priority [Integer] <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control @error('priority') is-invalid @enderror" id="priority" name="priority" value="{{ old('priority', $deductionType->priority) }}" min="0" step="1" required placeholder="0">
                                        <div class="form-text small text-muted">Processing order (lower first).</div>
                                    </div>
                                </div>

                                <div class="mb-0">
                                    <label for="description" class="form-label small font-weight-bold">Description</label>
                                    <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4" placeholder="Optional details regarding this deduction type...">{{ old('description', $deductionType->description) }}</textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Processing Rules & Flags Card -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header py-3">
                                <h6 class="card-title fw-bold mb-0">
                                    <i class="bi bi-sliders me-1 text-primary"></i> Processing Rules & Toggles
                                </h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="mb-3 pb-3 border-bottom">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="enable_employer_share" name="enable_employer_share" value="1" {{ old('enable_employer_share', !$deductionType->disable_employer_share ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small font-weight-bold" for="enable_employer_share">Enable Employer Share</label>
                                    </div>
                                    <div class="form-text small text-muted ms-4 ps-1">When enabled, calculates and tracks an employer counterpart contribution.</div>
                                </div>

                                <div class="mb-3 pb-3 border-bottom">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="enable_exceed_employee" name="enable_exceed_employee" value="1" {{ old('enable_exceed_employee', $deductionType->enable_exceed_employee ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small font-weight-bold" for="enable_exceed_employee">Enable Exceed (Employee Share)</label>
                                    </div>
                                    <div class="form-text small text-muted ms-4 ps-1">Allows the employee deduction amount to be manually increased during payroll processing.</div>
                                </div>

                                <div class="mb-3 pb-3 border-bottom">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="enable_exceed_employer" name="enable_exceed_employer" value="1" {{ old('enable_exceed_employer', $deductionType->enable_exceed_employer ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small font-weight-bold" for="enable_exceed_employer">Enable Exceed (Employer Share)</label>
                                    </div>
                                    <div class="form-text small text-muted ms-4 ps-1">Allows the employer counterpart deduction amount to be manually increased during payroll processing.</div>
                                </div>

                                <div class="mb-0">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $deductionType->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small font-weight-bold" for="is_active">Active Status</label>
                                    </div>
                                    <div class="form-text small text-muted ms-4 ps-1">Available for selection when assigning employee deductions.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Full-Width ScriptLite Formula Studio -->
                    <div class="col-12 col-xl-8 col-lg-7">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-code-slash text-primary fs-5"></i>
                                    <div>
                                        <h6 class="card-title fw-bold mb-0">Formula Expressions (ScriptLite)</h6>
                                        <div class="small text-muted" style="font-size: 0.75rem;">ECMAScript sandboxed computation engine</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-info py-1 px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#testFormulaModal" id="openTestModalBtn">
                                        <i class="bi bi-calculator me-1"></i> Test Formulas
                                    </button>
                                </div>
                            </div>

                            <div class="card-body p-4">
                                <!-- Variable Chips Toolbar -->
                                <div class="p-3 rounded mb-4 border">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <span class="small fw-bold text-muted text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                                            <i class="bi bi-tags me-1"></i> Available Variables (Click to Insert)
                                        </span>
                                        <span class="small text-muted" style="font-size: 0.75rem;">Insert into focused editor</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 variable-chip" data-insert="Basic"><code>Basic</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 variable-chip" data-insert="Allowance"><code>Allowance</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 variable-chip" data-insert="RateType"><code>RateType</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 variable-chip" data-insert="NetBasic"><code>NetBasic</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 variable-chip" data-insert="NetAllowance"><code>NetAllowance</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 variable-chip" data-insert="CalculationType"><code>CalculationType</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 variable-chip" data-insert="TaxableIncome"><code>TaxableIncome</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 variable-chip" data-insert="DailyFactor"><code>DailyFactor</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 variable-chip" data-insert="Math.min("><code>Math.min()</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 variable-chip" data-insert="Math.max("><code>Math.max()</code></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 variable-chip" data-insert="Math.round("><code>Math.round()</code></button>
                                    </div>
                                </div>

                                <!-- Employee Formula Section -->
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="employee_formula" class="form-label small font-weight-bold mb-0">
                                            <i class="bi bi-person me-1 text-primary"></i> Employee Formula (ScriptLite)
                                        </label>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle small" style="font-size: 0.7rem;">Employee Share</span>
                                    </div>
                                    <textarea class="form-control font-monospace @error('employee_formula') is-invalid @enderror" id="employee_formula" name="employee_formula" rows="6" placeholder="e.g. Basic * 0.05 / 2">{{ old('employee_formula', $deductionType->employee_formula) }}</textarea>
                                    <div class="form-text small text-muted mt-1">
                                        Calculates employee share. Variables: <code>Basic</code>, <code>Allowance</code>, <code>RateType</code>, <code>NetBasic</code>, <code>NetAllowance</code>, <code>CalculationType</code>.
                                    </div>
                                </div>

                                <!-- Employer Formula Section -->
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="employer_formula" class="form-label small font-weight-bold mb-0">
                                            <i class="bi bi-building me-1 text-primary"></i> Employer Formula (ScriptLite)
                                        </label>
                                        <span class="badge bg-secondary-subtle text-secondary border small" style="font-size: 0.7rem;">Employer Counterpart</span>
                                    </div>
                                    <textarea class="form-control font-monospace @error('employer_formula') is-invalid @enderror" id="employer_formula" name="employer_formula" rows="6" placeholder="e.g. Basic * 0.095 / 2">{{ old('employer_formula', $deductionType->employer_formula) }}</textarea>
                                    <div class="form-text small text-muted mt-1">
                                        Calculates employer counterpart. Variables: <code>Basic</code>, <code>Allowance</code>, <code>RateType</code>, <code>NetBasic</code>, <code>NetAllowance</code>, <code>CalculationType</code>.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Statutory Templates & Helper Accordion -->
                        <div class="accordion border-0 shadow-sm" id="formulaHelperAccordion">
                            <div class="accordion-item border-0">
                                <h2 class="accordion-header" id="headingHelper">
                                    <button class="accordion-button collapsed py-2 px-3 small fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseHelper" aria-expanded="false" aria-controls="collapseHelper">
                                        <i class="bi bi-book me-2 text-primary"></i> Philippine Statutory Templates & Reference Guide
                                    </button>
                                </h2>
                                <div id="collapseHelper" class="accordion-collapse collapse" aria-labelledby="headingHelper" data-bs-parent="#formulaHelperAccordion">
                                    <div class="accordion-body p-3 small">
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <div class="border rounded p-2 h-100">
                                                    <div class="fw-bold text-primary mb-1">SSS Contribution (2025)</div>
                                                    <p class="text-muted mb-2" style="font-size: 0.75rem;">15% rate, ₱5k min MSC, ₱35k max MSC in ₱500 steps + EC.</p>
                                                    <button type="button" class="btn btn-outline-primary btn-sm w-100 py-1" style="font-size: 0.75rem;" onclick="loadTemplate('sss')">
                                                        <i class="bi bi-clipboard-plus me-1"></i> Insert SSS Template
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="border rounded p-2 h-100">
                                                    <div class="fw-bold text-primary mb-1">PhilHealth (2025)</div>
                                                    <p class="text-muted mb-2" style="font-size: 0.75rem;">5% total (2.5% EE / 2.5% ER), ₱10k floor, ₱100k ceiling.</p>
                                                    <button type="button" class="btn btn-outline-primary btn-sm w-100 py-1" style="font-size: 0.75rem;" onclick="loadTemplate('philhealth')">
                                                        <i class="bi bi-clipboard-plus me-1"></i> Insert PhilHealth
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="border rounded p-2 h-100">
                                                    <div class="fw-bold text-primary mb-1">Pag-IBIG / HDMF</div>
                                                    <p class="text-muted mb-2" style="font-size: 0.75rem;">2% rate capped at ₱10,000 CAMC (max ₱200/mo).</p>
                                                    <button type="button" class="btn btn-outline-primary btn-sm w-100 py-1" style="font-size: 0.75rem;" onclick="loadTemplate('pagibig')">
                                                        <i class="bi bi-clipboard-plus me-1"></i> Insert Pag-IBIG
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="border rounded p-2 h-100">
                                                    <div class="fw-bold text-primary mb-1">BIR Tax (TRAIN)</div>
                                                    <p class="text-muted mb-2" style="font-size: 0.75rem;">Graduated tax table based on <code>TaxableIncome</code>.</p>
                                                    <button type="button" class="btn btn-outline-primary btn-sm w-100 py-1" style="font-size: 0.75rem;" onclick="loadTemplate('tax')">
                                                        <i class="bi bi-clipboard-plus me-1"></i> Insert Tax Template
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Submission Actions -->
                        <div class="card border-0 shadow-sm mt-4">
                            <div class="card-body p-3 d-flex justify-content-end align-items-center gap-2">
                                <a href="{{ route('admin.deduction-types.index') }}" class="btn btn-outline-secondary btn-sm px-3">
                                    <i class="bi bi-x-circle me-1"></i> Cancel
                                </a>
                                <button type="submit" class="btn btn-primary btn-sm px-4">
                                    <i class="bi bi-check-circle me-1"></i> Update Deduction Type
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Test Formula Modal -->
    <div class="modal fade" id="testFormulaModal" tabindex="-1" aria-labelledby="testFormulaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header py-3">
                    <h5 class="modal-title fw-bold" id="testFormulaModalLabel">
                        <i class="bi bi-calculator me-2 text-primary"></i> Test Deduction Formulas
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">
                        Simulate the evaluation of your deduction formulas using sample compensation figures (ScriptLite).
                    </p>

                    <div class="row g-3 mb-4 p-3 rounded border">
                        <div class="col-md-2">
                            <label for="test_basic" class="form-label small fw-bold">Basic Salary</label>
                            <input type="number" id="test_basic" class="form-control" value="25000" step="0.01" min="0">
                        </div>
                        <div class="col-md-2">
                            <label for="test_allowance" class="form-label small fw-bold">Allowance</label>
                            <input type="number" id="test_allowance" class="form-control" value="2000" step="0.01" min="0">
                        </div>
                        <div class="col-md-3">
                            <label for="test_taxable_income" class="form-label small fw-bold">Taxable Income</label>
                            <input type="number" id="test_taxable_income" class="form-control" value="" placeholder="Optional" step="0.01" min="0">
                        </div>
                        <div class="col-md-2">
                            <label for="test_rate_type" class="form-label small fw-bold">Rate Type</label>
                            <select id="test_rate_type" class="form-select">
                                <option value="Monthly" selected>Monthly</option>
                                <option value="Daily">Daily</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="test_calculation_type" class="form-label small fw-bold">Calculation Type</label>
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
                            <textarea id="modal_employee_formula" class="form-control font-monospace" rows="6" placeholder="e.g. Basic * 0.05 / 2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_employer_formula" class="form-label small fw-bold">Employer Formula</label>
                            <textarea id="modal_employer_formula" class="form-control font-monospace" rows="6" placeholder="e.g. Basic * 0.095 / 2"></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mb-3">
                        <button type="button" class="btn btn-primary btn-sm px-4 shadow-sm" id="runTestFormulaBtn">
                            <i class="bi bi-play-fill me-1"></i> Calculate / Test
                        </button>
                    </div>

                    <!-- Results Section -->
                    <div id="test_results_container" style="display: none;">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-3">
                                <h6 class="fw-bold mb-3 small text-muted text-uppercase">Evaluation Results</h6>
                                
                                <div class="row g-3 text-center">
                                    <div class="col-md-6">
                                        <div class="border rounded p-3">
                                            <div class="small text-muted mb-1">Employee Share</div>
                                            <div class="h4 fw-bold text-danger mb-0" id="res_employee_share">₱ 0.00</div>
                                            <div class="small text-danger mt-1 text-start" id="res_employee_err" style="display: none;"></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border rounded p-3">
                                            <div class="small text-muted mb-1">Employer Share</div>
                                            <div class="h4 fw-bold text-primary mb-0" id="res_employer_share">₱ 0.00</div>
                                            <div class="small text-danger mt-1 text-start" id="res_employer_err" style="display: none;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success btn-sm px-3" id="applyTestFormulasBtn">
                        <i class="bi bi-check-lg me-1"></i> Apply to Form
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- CodeMirror Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.18/lib/codemirror.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.18/mode/javascript/javascript.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.18/addon/edit/matchbrackets.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/codemirror@5.65.18/addon/edit/closebrackets.min.js"></script>

    <script>
        let employeeEditor = null;
        let employerEditor = null;
        let modalEmployeeEditor = null;
        let modalEmployerEditor = null;
        let lastFocusedEditor = null;

        const statutoryTemplates = {
            sss: {
                employee: "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\nlet salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n// Map salary to 2025 MSC brackets (₱5,000 min, ₱35,000 max in ₱500 steps)\nlet msc = Math.min(35000, Math.max(5000, Math.round(salary / 500) * 500));\n\n// Compute 5% employee monthly share (covers Regular SSS + WISP)\nlet eeMonthly = msc * 0.05;\n\n// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\nRateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);",
                employer: "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\nlet salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n// Map salary to 2025 MSC brackets (₱5,000 min, ₱35,000 max in ₱500 steps)\nlet msc = Math.min(35000, Math.max(5000, Math.round(salary / 500) * 500));\n\n// Determine EC (Employees' Compensation): ₱10 if MSC < ₱15,000; ₱30 if MSC >= ₱15,000\nlet ec = msc >= 15000 ? 30 : 10;\n\n// Compute 10% employer share (covers Regular SSS + WISP) and add EC premium\nlet erMonthly = (msc * 0.10) + ec;\n\n// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\nRateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);"
            },
            philhealth: {
                employee: "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\nlet salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n// Bound salary to PhilHealth statutory floor (₱10,000) and ceiling (₱100,000)\nlet base = Math.min(100000, Math.max(10000, salary));\n\n// Compute 2.5% employee monthly share\nlet eeMonthly = base * 0.025;\n\n// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\nRateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);",
                employer: "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\nlet salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n// Bound salary to PhilHealth statutory floor (₱10,000) and ceiling (₱100,000)\nlet base = Math.min(100000, Math.max(10000, salary));\n\n// Compute 2.5% employer counterpart monthly share\nlet erMonthly = base * 0.025;\n\n// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\nRateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);"
            },
            pagibig: {
                employee: "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\nlet salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n// Cap salary basis to Pag-IBIG maximum compensation ceiling of ₱10,000\nlet base = Math.min(10000, salary);\n\n// Employee rate: 1% if income <= ₱1,500, or 2% if income > ₱1,500 (max ₱200/mo)\nlet eeMonthly = base <= 1500 ? (base * 0.01) : (base * 0.02);\n\n// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\nRateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);",
                employer: "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\nlet salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n// Cap salary basis to Pag-IBIG maximum compensation ceiling of ₱10,000\nlet base = Math.min(10000, salary);\n\n// Employer counterpart rate is fixed at 2% of the salary basis (max ₱200/mo)\nlet erMonthly = base * 0.02;\n\n// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\nRateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);"
            },
            tax: {
                employee: "// Determine monthly taxable income (scale weekly [x4] or bimonthly [x2] cutoff to monthly equivalent)\nlet monthlyTaxable = RateType === 'Daily' ? (TaxableIncome * 4) : (CalculationType === 'Bimonthly' ? (TaxableIncome * 2) : TaxableIncome);\n\n// Calculate monthly tax based on 2023+ BIR TRAIN Law graduated tax brackets\nlet tax = 0;\nif (monthlyTaxable <= 20833.33) {\n    tax = 0;\n} else if (monthlyTaxable <= 33333.33) {\n    tax = (monthlyTaxable - 20833.33) * 0.15;\n} else if (monthlyTaxable <= 66666.67) {\n    tax = 1875 + ((monthlyTaxable - 33333.33) * 0.20);\n} else if (monthlyTaxable <= 166666.67) {\n    tax = 8541.67 + ((monthlyTaxable - 66666.67) * 0.25);\n} else if (monthlyTaxable <= 666666.67) {\n    tax = 33541.67 + ((monthlyTaxable - 166666.67) * 0.30);\n} else {\n    tax = 183541.67 + ((monthlyTaxable - 666666.67) * 0.35);\n}\n\n// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\nRateType === 'Daily' ? (tax / 4) : (CalculationType === 'Bimonthly' ? (tax / 2) : tax);",
                employer: ""
            }
        };

        function loadTemplate(type) {
            const template = statutoryTemplates[type];
            if (!template) return;
            if (employeeEditor) {
                employeeEditor.setValue(template.employee);
                employeeEditor.save();
            } else {
                document.getElementById('employee_formula').value = template.employee;
            }
            if (employerEditor) {
                employerEditor.setValue(template.employer);
                employerEditor.save();
            } else {
                document.getElementById('employer_formula').value = template.employer;
            }
            const enableEmployerSwitch = document.getElementById('enable_employer_share');
            if (enableEmployerSwitch) {
                enableEmployerSwitch.checked = (type !== 'tax');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const empTextarea = document.getElementById('employee_formula');
            const emprTextarea = document.getElementById('employer_formula');
            const modalEmpTextarea = document.getElementById('modal_employee_formula');
            const modalEmprTextarea = document.getElementById('modal_employer_formula');
            const testModalEl = document.getElementById('testFormulaModal');
            const runBtn = document.getElementById('runTestFormulaBtn');
            const applyBtn = document.getElementById('applyTestFormulasBtn');
            const form = document.getElementById('deductionTypeForm');

            // Initialize CodeMirror if library is loaded
            if (typeof CodeMirror !== 'undefined') {
                const editorConfig = {
                    mode: 'javascript',
                    theme: 'dracula',
                    lineNumbers: true,
                    matchBrackets: true,
                    autoCloseBrackets: true,
                    tabSize: 4,
                    indentUnit: 4,
                    lineWrapping: true,
                    viewportMargin: Infinity
                };

                if (empTextarea) {
                    employeeEditor = CodeMirror.fromTextArea(empTextarea, editorConfig);
                    employeeEditor.on('focus', () => { lastFocusedEditor = employeeEditor; });
                    employeeEditor.on('change', () => { employeeEditor.save(); });
                }

                if (emprTextarea) {
                    employerEditor = CodeMirror.fromTextArea(emprTextarea, editorConfig);
                    employerEditor.on('focus', () => { lastFocusedEditor = employerEditor; });
                    employerEditor.on('change', () => { employerEditor.save(); });
                }

                if (modalEmpTextarea) {
                    modalEmployeeEditor = CodeMirror.fromTextArea(modalEmpTextarea, editorConfig);
                }

                if (modalEmprTextarea) {
                    modalEmployerEditor = CodeMirror.fromTextArea(modalEmprTextarea, editorConfig);
                }

                // Variable insertion chips
                document.querySelectorAll('.variable-chip').forEach(chip => {
                    chip.addEventListener('click', function(e) {
                        e.preventDefault();
                        const insertText = this.getAttribute('data-insert');
                        const targetEditor = lastFocusedEditor || employeeEditor;
                        if (targetEditor) {
                            const doc = targetEditor.getDoc();
                            const cursor = doc.getCursor();
                            doc.replaceRange(insertText, cursor);
                            targetEditor.focus();
                            targetEditor.save();
                        }
                    });
                });
            }

            // Sync on form submit
            if (form) {
                form.addEventListener('submit', function() {
                    if (employeeEditor) employeeEditor.save();
                    if (employerEditor) employerEditor.save();
                });
            }

            if (testModalEl) {
                testModalEl.addEventListener('show.bs.modal', function() {
                    const pageEmpFormula = employeeEditor ? employeeEditor.getValue() : empTextarea.value;
                    const pageEmprFormula = employerEditor ? employerEditor.getValue() : emprTextarea.value;
                    
                    if (modalEmployeeEditor) {
                        modalEmployeeEditor.setValue(pageEmpFormula);
                    } else if (modalEmpTextarea) {
                        modalEmpTextarea.value = pageEmpFormula;
                    }

                    if (modalEmployerEditor) {
                        modalEmployerEditor.setValue(pageEmprFormula);
                    } else if (modalEmprTextarea) {
                        modalEmprTextarea.value = pageEmprFormula;
                    }
                });

                testModalEl.addEventListener('shown.bs.modal', function() {
                    if (modalEmployeeEditor) modalEmployeeEditor.refresh();
                    if (modalEmployerEditor) modalEmployerEditor.refresh();
                });
            }

            if (runBtn) {
                runBtn.addEventListener('click', function() {
                    runBtn.disabled = true;
                    runBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Calculating...';

                    const empFormula = modalEmployeeEditor ? modalEmployeeEditor.getValue() : modalEmpTextarea.value;
                    const emprFormula = modalEmployerEditor ? modalEmployerEditor.getValue() : modalEmprTextarea.value;

                    const payload = {
                        employee_formula: empFormula,
                        employer_formula: emprFormula,
                        basic: document.getElementById('test_basic').value || 0,
                        allowance: document.getElementById('test_allowance').value || 0,
                        rate_type: document.getElementById('test_rate_type').value || 'Monthly',
                        calculation_type: document.getElementById('test_calculation_type')?.value || 'Bimonthly',
                        taxable_income: document.getElementById('test_taxable_income')?.value || '',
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
                    const empVal = modalEmployeeEditor ? modalEmployeeEditor.getValue() : modalEmpTextarea.value;
                    const emprVal = modalEmployerEditor ? modalEmployerEditor.getValue() : modalEmprTextarea.value;

                    if (employeeEditor) {
                        employeeEditor.setValue(empVal);
                        employeeEditor.save();
                    } else if (empTextarea) {
                        empTextarea.value = empVal;
                    }

                    if (employerEditor) {
                        employerEditor.setValue(emprVal);
                        employerEditor.save();
                    } else if (emprTextarea) {
                        emprTextarea.value = emprVal;
                    }

                    const modalInstance = bootstrap.Modal.getInstance(testModalEl);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                });
            }
        });
    </script>
</x-app-layout>
