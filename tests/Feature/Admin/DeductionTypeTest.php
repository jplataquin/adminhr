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
        'total_result' => 3200.00,
        'total_result_formatted' => '3,200.00',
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

    $editResponse = $this->actingAs($this->admin)->get(route('admin.deduction-types.edit', $type->id));
    $editResponse->assertOk();
    $editResponse->assertSee('Test Formulas');
    $editResponse->assertSee('testFormulaModal');
    $editResponse->assertSee('runTestFormulaBtn');
});
