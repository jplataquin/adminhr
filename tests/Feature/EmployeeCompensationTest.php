<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\EmployeeCompensation;
use App\Models\DeductionType;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->user = User::factory()->create();
    Storage::fake('local');
    Storage::fake('public');

    $division = Division::firstOrCreate(
        ['code' => 'ADMNHR'],
        ['name' => 'Admin & HR']
    );

    $department = Department::firstOrCreate(
        ['code' => 'PURCHA'],
        ['division_id' => $division->id, 'name' => 'Purchasing']
    );

    $position = Position::firstOrCreate(
        ['code' => 'ADHRDM'],
        ['department_id' => $department->id, 'name' => 'HR Manager']
    );

    $this->employee = new Employee();
    $this->employee->firstname = 'John';
    $this->employee->lastname = 'Doe';
    $this->employee->birthdate = '1990-01-01';
    $this->employee->religion = 'None';
    $this->employee->gender = 'M';
    $this->employee->marital_status = 'SING';
    $this->employee->current_address = '123 St';
    $this->employee->permanent_address = '123 St';
    $this->employee->educational_attainment = 'BD';
    $this->employee->position_id = $position->id;
    $this->employee->division_id = $division->id;
    $this->employee->department_id = $department->id;
    $this->employee->employment_status = 'REGU';
    $this->employee->duty_status = 'ONDU';
    $this->employee->employment_start_date = '2020-01-01';
    $this->employee->created_by = $this->user->id;
    $this->employee->save();
});

test('can create employee compensation with default boolean values as true and pending status', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => EmployeeCompensation::TYPE_MONTHLY,
        'basic' => 30000.00,
        'basic_notes' => 'Starting basic salary',
        'allowance' => 2500.00,
        'allowance_notes' => 'Communication allowance',
        'package_notes' => 'Standard package',
        'created_by' => $this->user->id,
    ]);

    expect($comp->id)->not->toBeNull();
    expect($comp->type)->toBe('Monthly');
    expect((float) $comp->basic)->toBe(30000.00);
    expect($comp->basic_notes)->toBe('Starting basic salary');
    expect((float) $comp->allowance)->toBe(2500.00);
    expect($comp->allowance_notes)->toBe('Communication allowance');
    expect($comp->package_notes)->toBe('Standard package');

    // Default boolean values must be true
    expect($comp->overtime)->toBeTrue();
    expect($comp->thirteenth_month)->toBeTrue();
    expect($comp->sss)->toBeTrue();
    expect($comp->philhealth)->toBeTrue();
    expect($comp->pagibig)->toBeTrue();

    // Default status must be PEND
    expect($comp->status)->toBe('PEND');
    expect($comp->created_at)->not->toBeNull();
    expect($comp->updated_at)->not->toBeNull();
    expect($comp->deleted_at)->toBeNull();
});

test('can create employee compensation via API with pending status', function () {
    $response = $this->actingAs($this->user)->postJson('/api/employee/compensation/create', [
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 35000.00,
        'basic_notes' => 'New basic',
        'allowance' => 5000.00,
        'allowance_notes' => 'Gas allowance',
        'overtime' => true,
        'thirteenth_month' => true,
        'sss' => true,
        'philhealth' => true,
        'pagibig' => true,
        'package_notes' => 'Executive package',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $this->assertDatabaseHas('employee_compensations', [
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 35000.00,
        'status' => 'PEND',
    ]);
});

test('API validation fails when required fields are missing', function () {
    $response = $this->actingAs($this->user)->postJson('/api/employee/compensation/create', [
        'employee_id' => $this->employee->id,
        // Missing type and basic
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => -2,
    ]);
});

test('review approve activates compensation and deactivates previous active compensation', function () {
    $approver = User::factory()->create();

    // Existing active compensation
    $activeComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Daily',
        'basic' => 600.00,
        'status' => 'ACTV',
        'created_by' => $this->user->id,
    ]);

    // New pending compensation
    $pendingComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 28000.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    expect($activeComp->fresh()->status)->toBe('ACTV');
    expect($pendingComp->fresh()->status)->toBe('PEND');

    // Approve the pending compensation
    $response = $this->actingAs($approver)->postJson('/api/review/employee-compensation/approve', [
        'id' => $pendingComp->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    // Old package must be inactive
    expect($activeComp->fresh()->status)->toBe('INAC');

    // New package must be active with approver details
    $approvedComp = $pendingComp->fresh();
    expect($approvedComp->status)->toBe('ACTV');
    expect($approvedComp->approved_by)->toBe($approver->id);
    expect($approvedComp->approved_at)->not->toBeNull();
});

test('review reject marks compensation as rejected with rejecter details', function () {
    $rejecter = User::factory()->create();

    $pendingComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 50000.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($rejecter)->postJson('/api/review/employee-compensation/reject', [
        'id' => $pendingComp->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $rejectedComp = $pendingComp->fresh();
    expect($rejectedComp->status)->toBe('REJC');
    expect($rejectedComp->rejected_by)->toBe($rejecter->id);
    expect($rejectedComp->rejected_at)->not->toBeNull();
});

test('review list API filters and paginates pending compensations', function () {
    EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 20000.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Daily',
        'basic' => 700.00,
        'status' => 'ACTV',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->getJson('/api/review/employee-compensations?status=PEND');

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $data = $response->json('data.rows');
    expect(count($data))->toBe(1);
    expect($data[0]['status'])->toBe('PEND');
    expect((float) $data[0]['basic'])->toBe(20000.00);
});

test('review views can be accessed by authenticated users', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 25000.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    // List view
    $listResponse = $this->actingAs($this->user)->get('/review/employee-compensations');
    $listResponse->assertOk();
    $listResponse->assertSee('Review Employee Compensations');

    // Display view
    $displayResponse = $this->actingAs($this->user)->get("/review/employee-compensation/{$comp->id}");
    $displayResponse->assertOk();
    $displayResponse->assertSee("Review Compensation Package #{$comp->id}");
    $displayResponse->assertSee('John Doe');
    $displayResponse->assertSee('25,000.00');
    $displayResponse->assertSee('Reject');
    $displayResponse->assertSee('Approve');
});

test('employee record display includes create compensation button and modal', function () {
    $response = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");

    $response->assertOk();
    $response->assertSee('create_compensation_btn');
    $response->assertSee('createCompensationModal');
    $response->assertSee('Create New Compensation Package');
    $response->assertSee('comp_basic');
    $response->assertSee('comp_type');
    $response->assertSee('comp_overtime');
    $response->assertSee('Eligible for Overtime (OT)');
    $response->assertSee('Submit for Review');

    // Assert Total Gross calculation display and elements in modals
    $response->assertSee('Total Gross (Basic + Allowance)');
    $response->assertSee('comp_total_gross');
    $response->assertSee('edit_comp_total_gross');
    $response->assertSee('calculateTotalGross');
    $response->assertSee('updateCreateTotalGross');
    $response->assertSee('updateEditTotalGross');

    // Also assert Edit Compensation Modal is rendered
    $response->assertSee('editCompensationModal');
    $response->assertSee('Edit Compensation Package');
    $response->assertSee('edit_comp_overtime');
});

test('can create compensation package with overtime set to false', function () {
    $response = $this->actingAs($this->user)->postJson('/api/employee/compensation/create', [
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 45000.00,
        'overtime' => false,
        'package_notes' => 'Managerial exempt package',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $compensationId = $response->json('data.id');
    $comp = EmployeeCompensation::findOrFail($compensationId);
    expect($comp->overtime)->toBeFalse();

    $this->assertDatabaseHas('employee_compensations', [
        'id' => $compensationId,
        'overtime' => false,
    ]);
});

test('can update compensation package including overtime attribute via API', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 30000.00,
        'overtime' => true,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/compensation/update', [
        'id' => $comp->id,
        'type' => 'Monthly',
        'basic' => 35000.00,
        'basic_notes' => 'Adjusted basic',
        'overtime' => false,
        'package_notes' => 'Updated to non-overtime eligible',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $updated = $comp->fresh();
    expect((float) $updated->basic)->toBe(35000.00);
    expect($updated->overtime)->toBeFalse();
    expect($updated->package_notes)->toBe('Updated to non-overtime eligible');
    expect($updated->updated_by)->toBe($this->user->id);
});

test('can update compensation package overtime back to true', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Daily',
        'basic' => 800.00,
        'overtime' => false,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/compensation/update', [
        'id' => $comp->id,
        'type' => 'Daily',
        'basic' => 850.00,
        'overtime' => true,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    expect($comp->fresh()->overtime)->toBeTrue();
});

test('can create compensation package with selected deduction types via pivot table', function () {
    $dt1 = DeductionType::firstOrCreate(['name' => 'SSS Contribution'], ['description' => 'SSS monthly', 'is_active' => true]);
    $dt2 = DeductionType::firstOrCreate(['name' => 'PhilHealth Share'], ['description' => 'PH monthly', 'is_active' => true]);
    $dt3 = DeductionType::firstOrCreate(['name' => 'Pag-IBIG Fund'], ['description' => 'HDMF monthly', 'is_active' => true]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/compensation/create', [
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 42000.00,
        'allowance' => 3000.00,
        'deduction_type_ids' => [$dt1->id, $dt2->id, $dt3->id],
        'package_notes' => 'Package with statutory deduction types',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $compensationId = $response->json('data.id');
    $compensation = EmployeeCompensation::findOrFail($compensationId);

    expect($compensation->deductionTypes)->toHaveCount(3);
    $attachedIds = $compensation->deductionTypes->pluck('id')->toArray();
    expect($attachedIds)->toContain($dt1->id, $dt2->id, $dt3->id);

    $this->assertDatabaseHas('employee_compensation_deduction_types', [
        'employee_compensation_id' => $compensationId,
        'deduction_type_id' => $dt1->id,
    ]);
});

test('compensation views render deduction types checkboxes and badges', function () {
    $dt = DeductionType::firstOrCreate(['name' => 'HMO Health Benefit'], ['description' => 'HMO coverage', 'is_active' => true]);

    // Employee display shows deduction types checkboxes in create compensation modal
    $employeeViewResponse = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");
    $employeeViewResponse->assertOk();
    $employeeViewResponse->assertSee('HMO Health Benefit');
    $employeeViewResponse->assertSee("comp_dt_{$dt->id}");

    // Create compensation with deduction type attached
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 50000.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);
    $comp->deductionTypes()->attach($dt->id);

    // Review display view shows deduction type badge
    $reviewDisplayResponse = $this->actingAs($this->user)->get("/review/employee-compensation/{$comp->id}");
    $reviewDisplayResponse->assertOk();
    $reviewDisplayResponse->assertSee('HMO Health Benefit');

    // Employee display compensations table shows Deductions column header and horizontal scroll styling
    $employeeTableResponse = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");
    $employeeTableResponse->assertOk();
    $employeeTableResponse->assertSee('<th class="text-center">Deductions</th>', false);
    $employeeTableResponse->assertDontSee('<th class="text-center">Benefits</th>', false);
    $employeeTableResponse->assertSee('id="employee-compensations-table"', false);
    $employeeTableResponse->assertSee('text-nowrap', false);
    $employeeTableResponse->assertSee('width: max-content; min-width: 100%;', false);
});

test('employee display view renders compensation tab with count badge', function () {
    // When no compensations exist
    $response = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");
    $response->assertOk();
    $response->assertSee('tab-id="compensation"', false);
    $response->assertDontSee('<span class="badge bg-secondary ms-1">', false);

    // Create a compensation package
    EmployeeCompensation::factory()->create([
        'employee_id' => $this->employee->id,
        'basic' => 25000.00,
        'status' => EmployeeCompensation::STATUS_ACTIVE,
        'approved_at' => now(),
    ]);

    $responseWithComp = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");
    $responseWithComp->assertOk();
    $responseWithComp->assertSee('Compensation', false);
    $responseWithComp->assertSee('<span class="badge bg-secondary ms-1">1</span>', false);
});

test('compensation table shows edit button only for pending packages and view button opens modal in view mode', function () {
    // 1. Create a pending compensation
    $pendingComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 40000.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    // 2. Create an active compensation for the same employee
    $activeComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Daily',
        'basic' => 1200.00,
        'status' => 'ACTV',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");
    $response->assertOk();

    // Both should have View button with data-bs-toggle modal
    $response->assertSee('view-compensation-btn');
    $response->assertSee("data-id=\"{$pendingComp->id}\"", false);
    $response->assertSee("data-id=\"{$activeComp->id}\"", false);
    $response->assertSee('data-bs-target="#editCompensationModal"', false);

    // Pending should have Edit button
    $response->assertSee('edit-compensation-btn');

    // Check that edit-compensation-btn has pendingComp data-id but NOT activeComp data-id
    $content = $response->getContent();
    expect($content)->toMatch('/edit-compensation-btn[^>]*data-id="' . $pendingComp->id . '"/');
    expect($content)->not->toMatch('/edit-compensation-btn[^>]*data-id="' . $activeComp->id . '"/');

    // Assert modal view mode JavaScript logic is present and safe from bare bootstrap reference errors
    $response->assertSee('openCompensationModal');
    $response->assertSee('isViewMode');
    $response->assertSee('View Compensation Package');
    $response->assertSee('saveEditCompensationBtn');
    $response->assertDontSee('new bootstrap.Modal');
});

test('api rejects update for non-pending compensation package', function () {
    $activeComp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 30000.00,
        'status' => 'ACTV',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/compensation/update', [
        'id' => $activeComp->id,
        'type' => 'Monthly',
        'basic' => 35000.00,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => -1,
        'message' => 'Only pending compensation packages can be edited.',
    ]);

    expect((float) $activeComp->fresh()->basic)->toBe(30000.00);
});

test('review display page shows remarks fields of basic, allowance, and overall even when empty', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 32000.00,
        'basic_notes' => null,
        'allowance' => null,
        'allowance_notes' => null,
        'package_notes' => null,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/review/employee-compensation/{$comp->id}");

    $response->assertOk();
    $response->assertSee('Basic Salary / Rate');
    $response->assertSee('Basic Remarks');
    $response->assertSee('Allowance');
    $response->assertSee('Allowance Remarks');
    $response->assertSee('Overall Remarks');
});

test('review display page shows populated remarks fields of basic, allowance, and overall', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 45000.00,
        'basic_notes' => 'Senior engineer base rate',
        'allowance' => 5000.00,
        'allowance_notes' => 'Monthly transportation allowance',
        'package_notes' => 'Approved in annual compensation adjustment cycle',
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/review/employee-compensation/{$comp->id}");

    $response->assertOk();
    $response->assertSee('Senior engineer base rate');
    $response->assertSee('Monthly transportation allowance');
    $response->assertSee('Approved in annual compensation adjustment cycle');
});

test('review employee compensation display page renders Rate Type, Basic, Basic Remarks, Allowance, Allowance Remarks, and Total Compensation as single rows', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 30000.00,
        'basic_notes' => 'Contractual rate note',
        'allowance' => 5000.00,
        'allowance_notes' => 'Transport stipend note',
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/review/employee-compensation/{$comp->id}");
    $response->assertOk();

    // Verify each field is rendered in a col-12 single row container
    $response->assertSee('Rate Type');
    $response->assertSee('Basic Salary / Rate');
    $response->assertSee('Basic Remarks');
    $response->assertSee('Allowance');
    $response->assertSee('Allowance Remarks');
    $response->assertSee('Total Compensation (Basic + Allowance)');
    $response->assertSee('Overtime (OT)');

    $response->assertDontSee('<div class="col-md-3">' . PHP_EOL . '                            <label class="form-label small text-muted mb-1">Rate Type</label>', false);
    $response->assertSee('<div class="col-12">' . PHP_EOL . '                            <label class="form-label small text-muted mb-1">Rate Type</label>', false);
    $response->assertSee('<div class="col-12">' . PHP_EOL . '                            <label class="form-label small text-muted mb-1">Basic Salary / Rate</label>', false);
    $response->assertSee('<div class="col-12">' . PHP_EOL . '                            <label class="form-label small text-muted mb-1">Basic Remarks</label>', false);
    $response->assertSee('<div class="col-12">' . PHP_EOL . '                            <label class="form-label small text-muted mb-1">Allowance</label>', false);
    $response->assertSee('<div class="col-12">' . PHP_EOL . '                            <label class="form-label small text-muted mb-1">Allowance Remarks</label>', false);
    $response->assertSee('<div class="col-12">' . PHP_EOL . '                            <label class="form-label small text-muted mb-1">Total Compensation (Basic + Allowance)</label>', false);
});

test('review display page shows total compensation (Basic + Allowance) correctly', function () {
    // Scenario 1: Basic + Allowance populated
    $compWithAllowance = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 35000.00,
        'allowance' => 7500.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response1 = $this->actingAs($this->user)->get("/review/employee-compensation/{$compWithAllowance->id}");
    $response1->assertOk();
    $response1->assertSee('Total Compensation (Basic + Allowance)');
    $response1->assertSee('35,000.00');
    $response1->assertSee('7,500.00');
    $response1->assertSee('42,500.00');

    // Scenario 2: Allowance is null (Total = Basic)
    $compNoAllowance = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 28000.00,
        'allowance' => null,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response2 = $this->actingAs($this->user)->get("/review/employee-compensation/{$compNoAllowance->id}");
    $response2->assertOk();
    $response2->assertSee('Total Compensation (Basic + Allowance)');
    $response2->assertSee('28,000.00');
    expect($compNoAllowance->total_compensation)->toBe(28000.00);
    expect($compWithAllowance->total_compensation)->toBe(42500.00);
});

test('review employee compensation display page renders div sections with uniform container structure', function () {
    $comp = EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'type' => 'Monthly',
        'basic' => 30000.00,
        'allowance' => 5000.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/review/employee-compensation/{$comp->id}");
    $response->assertOk();

    // The metadata card should be enclosed in a standard bordered div rather than putting .row directly on it
    $response->assertDontSee('<div class="row g-3 p-3 bg-body-tertiary rounded border mb-4">', false);
    $response->assertSee('<div class="p-3 bg-body-tertiary rounded border mb-4">' . PHP_EOL . '                <div class="row g-3">', false);
});

