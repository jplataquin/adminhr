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

test('admin can create deduction type with formula', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'PhilHealth Standard',
        'type' => 'Statutory',
        'priority' => 3,
        'formula' => 'Basic * 0.05 / 2',
        'description' => 'PhilHealth premium half share',
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('deduction_types', [
        'name' => 'PhilHealth Standard',
        'type' => 'Statutory',
        'priority' => 3,
        'formula' => 'Basic * 0.05 / 2',
    ]);
});

test('formula syntax validation error when invalid formula is submitted', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Broken Formula Test',
        'type' => 'Statutory',
        'priority' => 1,
        'formula' => 'Basic * (',
    ]);

    $response->assertSessionHasErrors('formula');
});

test('deduction type evaluates formula via ScriptLite correctly', function () {
    $type = DeductionType::create([
        'name' => 'Retirement Fund',
        'type' => 'Internal',
        'priority' => 5,
        'formula' => '(Basic + Allowance) * 0.05',
        'is_active' => true,
    ]);

    // Test evaluation with standalone engine instantiation
    $calculated = $type->evaluateFormula(20000.00, 2000.00);
    expect($calculated)->toBe(1100.00);

    // Test evaluation with injected shared engine (simulating loop over 120 employees)
    $engine = new \ScriptLite\Engine();
    $calculatedWithSharedEngine = $type->evaluateFormula(30000.00, 1000.00, $engine);
    expect($calculatedWithSharedEngine)->toBe(1550.00);
});
