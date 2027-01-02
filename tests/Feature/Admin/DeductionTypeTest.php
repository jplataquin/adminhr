<?php

use App\Models\User;
use App\Models\DeductionType;

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
});

test('non-admin cannot access deduction types management', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $response = $this->actingAs($user)->get(route('admin.deduction-types.index'));
    $response->assertRedirect('/dashboard');
});

test('admin can view deduction types index page with Type and Priority columns', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.deduction-types.index'));

    $response->assertOk();
    $response->assertSee('Deduction Types');
    $response->assertSee('Add New Type');
    $response->assertSee('Type');
    $response->assertSee('Priority');
});

test('admin can view create deduction type page with Type and Priority inputs', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.deduction-types.create'));

    $response->assertOk();
    $response->assertSee('Add Deduction Type');
    $response->assertSee('Type Name');
    $response->assertSee('Classification (Type)');
    $response->assertSee('Priority [Integer]');
});

test('admin can create a new deduction type with Type and Priority', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Cooperative Contribution',
        'type' => 'Internal',
        'priority' => 5,
        'description' => 'Monthly employee cooperative share capital and savings',
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('deduction_types', [
        'name' => 'Cooperative Contribution',
        'type' => 'Internal',
        'priority' => 5,
        'description' => 'Monthly employee cooperative share capital and savings',
        'is_active' => true,
    ]);
});

test('validation error when Type or Priority are missing or invalid', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Invalid Type Test',
        'type' => 'InvalidOption',
        'priority' => -1,
    ]);

    $response->assertSessionHasErrors(['type', 'priority']);
});

test('admin cannot create duplicate deduction type name', function () {
    DeductionType::create([
        'name' => 'HMO Dependent',
        'type' => 'Internal',
        'priority' => 6,
        'description' => 'HMO health insurance dependent premium',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'HMO Dependent',
        'type' => 'Internal',
        'priority' => 7,
        'description' => 'Another description',
    ]);

    $response->assertSessionHasErrors('name');
});

test('admin can view edit deduction type page', function () {
    $type = DeductionType::create([
        'name' => 'Emergency Fund',
        'type' => 'Internal',
        'priority' => 8,
        'description' => 'Emergency cash assistance deduction',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.deduction-types.edit', $type->id));

    $response->assertOk();
    $response->assertSee('Edit Deduction Type');
    $response->assertSee('Emergency Fund');
    $response->assertSee('Internal');
});

test('admin can update a deduction type including Type and Priority', function () {
    $type = DeductionType::create([
        'name' => 'Laptop Loan',
        'type' => 'Internal',
        'priority' => 9,
        'description' => 'Company equipment purchase loan',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->put(route('admin.deduction-types.update', $type->id), [
        'name' => 'Company Equipment Loan',
        'type' => 'Internal',
        'priority' => 12,
        'description' => 'Updated description for company equipment loan',
        'is_active' => '0',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $response->assertSessionHas('success');

    $type->refresh();
    expect($type->name)->toBe('Company Equipment Loan')
        ->and($type->type)->toBe('Internal')
        ->and($type->priority)->toBe(12)
        ->and($type->description)->toBe('Updated description for company equipment loan')
        ->and($type->is_active)->toBeFalse();
});

test('admin can delete a deduction type', function () {
    $type = DeductionType::create([
        'name' => 'Temporary Deduction',
        'type' => 'Internal',
        'priority' => 99,
        'description' => 'Short term deduction',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->delete(route('admin.deduction-types.destroy', $type->id));

    $response->assertRedirect(route('admin.deduction-types.index'));
    $response->assertSessionHas('success');

    $this->assertSoftDeleted('deduction_types', [
        'id' => $type->id,
    ]);
});

test('master data dashboard displays deduction types card', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.master-data'));

    $response->assertOk();
    $response->assertSee('Deduction Types');
    $response->assertSee(route('admin.deduction-types.index'));
});

test('admin can create deduction type with employee_formula and employer_formula', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'PhilHealth Standard',
        'type' => 'Statutory',
        'priority' => 3,
        'employee_formula' => 'Basic * 0.05 / 2',
        'employer_formula' => 'Basic * 0.05 / 2',
        'description' => 'PhilHealth premium shared equally',
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('deduction_types', [
        'name' => 'PhilHealth Standard',
        'type' => 'Statutory',
        'priority' => 3,
        'employee_formula' => 'Basic * 0.05 / 2',
        'employer_formula' => 'Basic * 0.05 / 2',
    ]);
});

test('formula syntax validation error when invalid formula is submitted', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Broken Formula Test',
        'type' => 'Statutory',
        'priority' => 1,
        'employee_formula' => 'Basic * (',
        'employer_formula' => 'Allowance * (',
    ]);

    $response->assertSessionHasErrors(['employee_formula', 'employer_formula']);
});

test('deduction type evaluates employee and employer formulas via ScriptLite correctly', function () {
    $type = DeductionType::create([
        'name' => 'Retirement Fund',
        'type' => 'Internal',
        'priority' => 5,
        'employee_formula' => 'Basic * 0.04',
        'employer_formula' => '(Basic + Allowance) * 0.06',
        'is_active' => true,
    ]);

    // Test evaluation with standalone engine instantiation
    $eeAmount = $type->evaluateEmployeeFormula(20000.00, 2000.00);
    $erAmount = $type->evaluateEmployerFormula(20000.00, 2000.00);
    expect($eeAmount)->toBe(800.00)
        ->and($erAmount)->toBe(1320.00);

    // Test evaluation with injected shared engine (simulating loop over 120 employees)
    $engine = new \ScriptLite\Engine();
    $eeShared = $type->evaluateEmployeeFormula(30000.00, 1000.00, $engine);
    $erShared = $type->evaluateEmployerFormula(30000.00, 1000.00, $engine);
    expect($eeShared)->toBe(1200.00)
        ->and($erShared)->toBe(1860.00);
});

test('admin can test formulas via test-formula endpoint with valid inputs', function () {
    $response = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => 'Basic * 0.05',
        'employer_formula' => '(Basic + Allowance) * 0.10',
        'basic' => 20000.00,
        'allowance' => 2000.00,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'employee_result' => 1000.00,
        'employee_result_formatted' => '1,000.00',
        'employer_result' => 2200.00,
        'employer_result_formatted' => '2,200.00',
    ]);
});

test('test-formula endpoint returns syntax error details for broken formula', function () {
    $response = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => 'Basic * (',
        'employer_formula' => 'Allowance + 100',
        'basic' => 10000.00,
        'allowance' => 1000.00,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'employer_result' => 1100.00,
    ]);
    expect($response->json('employee_error'))->not->toBeNull();
});

test('create and edit views render Test Formulas button and test modal', function () {
    $type = DeductionType::create([
        'name' => 'Provident Fund',
        'type' => 'Internal',
        'priority' => 1,
        'employee_formula' => 'Basic * 0.02',
        'employer_formula' => 'Basic * 0.02',
        'is_active' => true,
    ]);

    $createResponse = $this->actingAs($this->admin)->get(route('admin.deduction-types.create'));
    $createResponse->assertOk();
    $createResponse->assertSee('Test Formulas');
    $createResponse->assertSee('testFormulaModal');
    $createResponse->assertSee('runTestFormulaBtn');
    $createResponse->assertSee('CalculationType');
    $createResponse->assertSee('test_calculation_type');

    $editResponse = $this->actingAs($this->admin)->get(route('admin.deduction-types.edit', $type->id));
    $editResponse->assertOk();
    $editResponse->assertSee('Test Formulas');
    $editResponse->assertSee('testFormulaModal');
    $editResponse->assertSee('runTestFormulaBtn');
    $editResponse->assertSee('RateType');
    $editResponse->assertSee('test_rate_type');
    $editResponse->assertSee('CalculationType');
    $editResponse->assertSee('test_calculation_type');
});

test('create and edit views use full width layout and include syntax highlighting assets', function () {
    $type = DeductionType::create([
        'name' => 'Syntax Highlight Test',
        'type' => 'Statutory',
        'priority' => 1,
        'employee_formula' => 'Basic * 0.05',
        'employer_formula' => 'Basic * 0.10',
        'is_active' => true,
    ]);

    $createResponse = $this->actingAs($this->admin)->get(route('admin.deduction-types.create'));
    $createResponse->assertOk()
        ->assertSee('container-fluid')
        ->assertSee('codemirror')
        ->assertSee('variable-chip');

    $editResponse = $this->actingAs($this->admin)->get(route('admin.deduction-types.edit', $type->id));
    $editResponse->assertOk()
        ->assertSee('container-fluid')
        ->assertSee('codemirror')
        ->assertSee('variable-chip');
});

test('deduction formulas evaluate CalculationType variable', function () {
    $deductionType = DeductionType::create([
        'name' => 'Calculation Type Dependent Deduction',
        'type' => 'Statutory',
        'priority' => 1,
        'employee_formula' => "CalculationType == 'Bimonthly' ? (Basic * 0.05 / 2) : (Basic * 0.05)",
        'employer_formula' => "CalculationType == 'Bimonthly' ? (Basic * 0.05 / 2) : (Basic * 0.05)",
        'is_active' => true,
    ]);

    $bimonthlyEE = $deductionType->evaluateEmployeeFormula(30000.00, 0, 'Monthly', null, null, null, 'Bimonthly');
    $monthlyEE = $deductionType->evaluateEmployeeFormula(30000.00, 0, 'Monthly', null, null, null, 'Monthly');

    expect($bimonthlyEE)->toBe(750.00)
        ->and($monthlyEE)->toBe(1500.00);
});

test('deduction formulas evaluate DailyFactor variable from SystemRegistry or explicit argument', function () {
    \App\Models\SystemRegistry::set('DAILY_RATE_MONTH_FACTOR', '26.0', 'float');

    $deductionType = DeductionType::create([
        'name' => 'Daily Factor Dependent Deduction',
        'type' => 'Statutory',
        'priority' => 1,
        'employee_formula' => "RateType == 'Daily' ? (Basic * DailyFactor) * 0.025 : Basic * 0.025",
        'employer_formula' => "RateType == 'Daily' ? (Basic * DailyFactor) * 0.025 : Basic * 0.025",
        'is_active' => true,
    ]);

    // 1. Default DailyFactor (26.0): 1000 * 26 * 0.025 = 650.00
    expect($deductionType->evaluateEmployeeFormula(1000.00, 0, 'Daily'))->toBe(650.00);

    // 2. Dynamic change in SystemRegistry to 21.75 (5-day work week): 1000 * 21.75 * 0.025 = 543.75
    \App\Models\SystemRegistry::set('DAILY_RATE_MONTH_FACTOR', '21.75', 'float');
    expect($deductionType->evaluateEmployeeFormula(1000.00, 0, 'Daily'))->toBe(543.75);

    // 3. Test test-formula endpoint with daily_factor
    $response = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => "RateType == 'Daily' ? (Basic * DailyFactor) * 0.025 : Basic * 0.025",
        'employer_formula' => "RateType == 'Daily' ? (Basic * DailyFactor) * 0.025 : Basic * 0.025",
        'basic' => 1000.00,
        'allowance' => 0.00,
        'rate_type' => 'Daily',
        'daily_factor' => 26.0,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'employee_result' => 650.00,
        'employer_result' => 650.00,
    ]);

    // Restore to 26.0
    \App\Models\SystemRegistry::set('DAILY_RATE_MONTH_FACTOR', '26.0', 'float');
});

test('test-formula endpoint evaluates CalculationType from request', function () {
    $response = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => "CalculationType == 'Bimonthly' ? (Basic * 0.04 / 2) : (Basic * 0.04)",
        'employer_formula' => "CalculationType == 'Bimonthly' ? (Basic * 0.06 / 2) : (Basic * 0.06)",
        'basic' => 20000.00,
        'allowance' => 0.00,
        'rate_type' => 'Monthly',
        'calculation_type' => 'Bimonthly',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'employee_result' => 400.00,
        'employer_result' => 600.00,
    ]);
});

test('deduction formulas evaluate RateType variable taken from latest approved compensation package', function () {
    $deductionType = DeductionType::create([
        'name' => 'Statutory Health Share',
        'type' => 'Statutory',
        'priority' => 1,
        'employee_formula' => "RateType == 'Daily' ? (Basic * 26) * 0.025 : Basic * 0.025",
        'employer_formula' => "RateType == 'Daily' ? (Basic * 26) * 0.025 : Basic * 0.025",
        'is_active' => true,
    ]);

    // 1. Direct evaluation with explicit RateType string
    $dailyEE = $deductionType->evaluateEmployeeFormula(1000.00, 0, 'Daily');
    $monthlyEE = $deductionType->evaluateEmployeeFormula(26000.00, 0, 'Monthly');
    expect($dailyEE)->toBe(650.00)
        ->and($monthlyEE)->toBe(650.00);

    // 2. Setup employee
    $employee = new \App\Models\Employee();
    $employee->firstname = 'Pedro';
    $employee->lastname = 'Penduko';
    $employee->gender = 'M';
    $employee->marital_status = 'SING';
    $employee->birthdate = '1995-05-15';
    $employee->religion = 'None';
    $employee->current_address = '123 Test St';
    $employee->permanent_address = '123 Test St';
    $employee->educational_attainment = 'BD';
    $employee->employment_status = 'REGU';
    $employee->duty_status = 'ONDU';
    $employee->employment_start_date = '2020-01-01';
    $employee->created_by = $this->admin->id;
    $employee->save();

    // Employee without any approved compensation defaults to Monthly
    expect($employee->latestApprovedCompensation())->toBeNull();
    $defaultEval = $deductionType->evaluateForEmployee($employee);
    expect($defaultEval['rate_type'])->toBe('Monthly');

    // 3. Create approved compensation with Daily rate type
    $approvedDailyComp = \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Daily',
        'basic' => 1000.00,
        'allowance' => 100.00,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->admin->id,
        'approved_at' => now()->subDays(5),
    ]);

    $employee->refresh();
    expect($employee->latestApprovedCompensation()->id)->toBe($approvedDailyComp->id);
    expect($employee->rate_type)->toBe('Daily');

    $dailyEmployeeEval = $deductionType->evaluateForEmployee($employee);
    expect($dailyEmployeeEval['rate_type'])->toBe('Daily')
        ->and($dailyEmployeeEval['employee'])->toBe(650.00)
        ->and($dailyEmployeeEval['employer'])->toBe(650.00);

    // 4. Create a pending Monthly compensation (not yet approved) -> Should still use approved Daily package
    $pendingMonthlyComp = \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000.00,
        'allowance' => 2000.00,
        'status' => \App\Models\EmployeeCompensation::STATUS_PENDING,
    ]);

    $employee->refresh();
    expect($employee->latestApprovedCompensation()->id)->toBe($approvedDailyComp->id);
    expect($employee->rate_type)->toBe('Daily');

    // 5. Approve new Monthly compensation package -> latest approved package becomes Monthly
    $approvedMonthlyComp = \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000.00,
        'allowance' => 2000.00,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    $employee->refresh();
    expect($employee->latestApprovedCompensation()->id)->toBe($approvedMonthlyComp->id);
    expect($employee->rate_type)->toBe('Monthly');

    $monthlyEmployeeEval = $deductionType->evaluateForEmployee($employee);
    expect($monthlyEmployeeEval['rate_type'])->toBe('Monthly')
        ->and($monthlyEmployeeEval['employee'])->toBe(750.00)
        ->and($monthlyEmployeeEval['employer'])->toBe(750.00);
});

test('test-formula endpoint evaluates formulas using TaxableIncome variable', function () {
    $response = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => 'TaxableIncome * 0.10',
        'employer_formula' => 'TaxableIncome * 0.15',
        'basic' => 10000,
        'allowance' => 2000,
        'taxable_income' => 5000,
        'rate_type' => 'Monthly',
        'calculation_type' => 'Bimonthly',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'employee_result' => 500.00,
        'employer_result' => 750.00,
    ]);
});

test('test-formula endpoint defaults TaxableIncome to NetBasic + NetAllowance if not explicitly provided', function () {
    $response = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => 'TaxableIncome * 0.10',
        'basic' => 10000,
        'allowance' => 2000,
        'net_basic' => 8000,
        'net_allowance' => 1000,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'employee_result' => 900.00, // (8000 + 1000) * 0.10
    ]);
});

test('test-formula endpoint evaluates RateType from request or employee context', function () {
    // 1. Direct rate_type in request
    $response = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => "RateType == 'Daily' ? (Basic * 26) * 0.03 : Basic * 0.03",
        'employer_formula' => "RateType == 'Daily' ? (Basic * 26) * 0.04 : Basic * 0.04",
        'basic' => 1000.00,
        'allowance' => 0.00,
        'rate_type' => 'Daily',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'employee_result' => 780.00,
        'employer_result' => 1040.00,
    ]);

    // 2. Via employee_id resolution
    $employee = new \App\Models\Employee();
    $employee->firstname = 'Maria';
    $employee->lastname = 'Clara';
    $employee->gender = 'F';
    $employee->marital_status = 'SING';
    $employee->birthdate = '1998-08-20';
    $employee->religion = 'None';
    $employee->current_address = '456 Test Ave';
    $employee->permanent_address = '456 Test Ave';
    $employee->educational_attainment = 'BD';
    $employee->employment_status = 'REGU';
    $employee->duty_status = 'ONDU';
    $employee->employment_start_date = '2020-01-01';
    $employee->created_by = $this->admin->id;
    $employee->save();

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Daily',
        'basic' => 1200.00,
        'allowance' => 0.00,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    $empResponse = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => "RateType == 'Daily' ? (Basic * 26) * 0.02 : Basic * 0.02",
        'employer_formula' => "RateType == 'Daily' ? (Basic * 26) * 0.02 : Basic * 0.02",
        'employee_id' => $employee->id,
    ]);

    $empResponse->assertOk();
    // Basic = 1200, RateType = Daily -> (1200 * 26) * 0.02 = 624.00
    $empResponse->assertJson([
        'status' => 1,
        'employee_result' => 624.00,
        'employer_result' => 624.00,
    ]);
});

test('creates deduction type with disable_employer_share defaulting to true', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Default Employer Share Test',
        'type' => 'Internal',
        'priority' => 10,
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $this->assertDatabaseHas('deduction_types', [
        'name' => 'Default Employer Share Test',
        'disable_employer_share' => true,
    ]);
});

test('creates deduction type with disable_employer_share explicitly set to false', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Enabled Employer Share Test',
        'type' => 'Statutory',
        'priority' => 11,
        'disable_employer_share' => '0',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $this->assertDatabaseHas('deduction_types', [
        'name' => 'Enabled Employer Share Test',
        'disable_employer_share' => false,
    ]);
});

test('updates deduction type disable_employer_share flag', function () {
    $type = DeductionType::create([
        'name' => 'Toggle Employer Share Test',
        'type' => 'Statutory',
        'priority' => 12,
        'disable_employer_share' => true,
    ]);

    $response = $this->actingAs($this->admin)->put(route('admin.deduction-types.update', $type->id), [
        'name' => 'Toggle Employer Share Test',
        'type' => 'Statutory',
        'priority' => 12,
        'disable_employer_share' => '0',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $this->assertDatabaseHas('deduction_types', [
        'id' => $type->id,
        'disable_employer_share' => false,
    ]);
});

test('renders enable_employer_share switch in create and edit views defaulting to false', function () {
    $createResponse = $this->actingAs($this->admin)->get(route('admin.deduction-types.create'));
    $createResponse->assertOk();
    $createResponse->assertSee('name="enable_employer_share"', false);
    $createResponse->assertSee('Enable Employer Share');
    $createResponse->assertDontSee('Disable Employer Share');

    $type = DeductionType::create([
        'name' => 'View Test Deduction',
        'type' => 'Statutory',
        'priority' => 13,
        'disable_employer_share' => true,
    ]);

    $editResponse = $this->actingAs($this->admin)->get(route('admin.deduction-types.edit', $type->id));
    $editResponse->assertOk();
    $editResponse->assertSee('name="enable_employer_share"', false);
    $editResponse->assertSee('Enable Employer Share');
    $editResponse->assertDontSee('Disable Employer Share');
});

test('creates deduction type with enable_employer_share flag', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Enabled Employer Share Via New Switch',
        'type' => 'Statutory',
        'priority' => 14,
        'enable_employer_share' => '1',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $this->assertDatabaseHas('deduction_types', [
        'name' => 'Enabled Employer Share Via New Switch',
        'disable_employer_share' => false,
    ]);
});

test('updates deduction type using enable_employer_share flag', function () {
    $type = DeductionType::create([
        'name' => 'Toggle Employer Share Via Switch',
        'type' => 'Statutory',
        'priority' => 15,
        'disable_employer_share' => true,
    ]);

    $response = $this->actingAs($this->admin)->put(route('admin.deduction-types.update', $type->id), [
        'name' => 'Toggle Employer Share Via Switch',
        'type' => 'Statutory',
        'priority' => 15,
        'enable_employer_share' => '1',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $this->assertDatabaseHas('deduction_types', [
        'id' => $type->id,
        'disable_employer_share' => false,
    ]);
});

test('evaluates formulas using NetBasic and NetAllowance in ScriptLite engine', function () {
    $type = DeductionType::create([
        'name' => 'Net Pay Deduction Test',
        'type' => 'Statutory',
        'priority' => 15,
        'employee_formula' => 'NetBasic * 0.05',
        'employer_formula' => '(NetBasic + NetAllowance) * 0.08',
        'is_active' => true,
    ]);

    // When NetBasic = 15000 and NetAllowance = 1500 (even if basic is 30000 and allowance is 3000)
    $eeAmount = $type->evaluateEmployeeFormula(30000.00, 3000.00, 'Monthly', null, 15000.00, 1500.00);
    $erAmount = $type->evaluateEmployerFormula(30000.00, 3000.00, 'Monthly', null, 15000.00, 1500.00);

    // NetBasic (15000) * 0.05 = 750.00
    // (NetBasic 15000 + NetAllowance 1500) * 0.08 = 16500 * 0.08 = 1320.00
    expect($eeAmount)->toBe(750.00)
        ->and($erAmount)->toBe(1320.00);

    // Fallback: when netBasic is omitted, it defaults to basic and allowance
    $eeFallback = $type->evaluateEmployeeFormula(20000.00, 2000.00);
    $erFallback = $type->evaluateEmployerFormula(20000.00, 2000.00);
    expect($eeFallback)->toBe(1000.00)
        ->and($erFallback)->toBe(1760.00);
});

test('test-formula endpoint evaluates formulas using NetBasic and NetAllowance', function () {
    $response = $this->actingAs($this->admin)->postJson(route('admin.deduction-types.test-formula'), [
        'employee_formula' => 'NetBasic * 0.04',
        'employer_formula' => 'NetAllowance * 0.10',
        'basic' => 30000.00,
        'allowance' => 3000.00,
        'net_basic' => 15000.00,
        'net_allowance' => 1500.00,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'employee_result' => 600.00,
        'employer_result' => 150.00,
    ]);
});

test('admin can create and update deduction type with enable_exceed flags', function () {
    $createResponse = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Exceed Test Deduction',
        'type' => 'Internal',
        'priority' => 1,
        'enable_exceed_employee' => '1',
        'enable_exceed_employer' => '1',
    ]);

    $createResponse->assertRedirect(route('admin.deduction-types.index'));
    $this->assertDatabaseHas('deduction_types', [
        'name' => 'Exceed Test Deduction',
        'enable_exceed_employee' => true,
        'enable_exceed_employer' => true,
    ]);

    $type = DeductionType::where('name', 'Exceed Test Deduction')->first();

    $updateResponse = $this->actingAs($this->admin)->put(route('admin.deduction-types.update', $type->id), [
        'name' => 'Exceed Test Deduction Updated',
        'type' => 'Internal',
        'priority' => 2,
        'enable_exceed_employee' => '0',
        'enable_exceed_employer' => '1',
    ]);

    $updateResponse->assertRedirect(route('admin.deduction-types.index'));
    $this->assertDatabaseHas('deduction_types', [
        'id' => $type->id,
        'enable_exceed_employee' => false,
        'enable_exceed_employer' => true,
    ]);
});
