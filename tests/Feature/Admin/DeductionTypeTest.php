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

test('admin can view deduction types index page with seeded and custom types', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.deduction-types.index'));

    $response->assertOk();
    $response->assertSee('Deduction Types');
    $response->assertSee('Add New Type');
});

test('admin can view create deduction type page', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.deduction-types.create'));

    $response->assertOk();
    $response->assertSee('Add Deduction Type');
    $response->assertSee('Type Name');
});

test('admin can create a new deduction type', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'Cooperative Contribution',
        'description' => 'Monthly employee cooperative share capital and savings',
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('deduction_types', [
        'name' => 'Cooperative Contribution',
        'description' => 'Monthly employee cooperative share capital and savings',
        'is_active' => true,
    ]);
});

test('admin cannot create duplicate deduction type name', function () {
    DeductionType::create([
        'name' => 'HMO Dependent',
        'description' => 'HMO health insurance dependent premium',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), [
        'name' => 'HMO Dependent',
        'description' => 'Another description',
    ]);

    $response->assertSessionHasErrors('name');
});

test('admin can view edit deduction type page', function () {
    $type = DeductionType::create([
        'name' => 'Emergency Fund',
        'description' => 'Emergency cash assistance deduction',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.deduction-types.edit', $type->id));

    $response->assertOk();
    $response->assertSee('Edit Deduction Type');
    $response->assertSee('Emergency Fund');
});

test('admin can update a deduction type', function () {
    $type = DeductionType::create([
        'name' => 'Laptop Loan',
        'description' => 'Company equipment purchase loan',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->put(route('admin.deduction-types.update', $type->id), [
        'name' => 'Company Equipment Loan',
        'description' => 'Updated description for company equipment loan',
        'is_active' => '0',
    ]);

    $response->assertRedirect(route('admin.deduction-types.index'));
    $response->assertSessionHas('success');

    $type->refresh();
    expect($type->name)->toBe('Company Equipment Loan')
        ->and($type->description)->toBe('Updated description for company equipment loan')
        ->and($type->is_active)->toBeFalse();
});

test('admin can delete a deduction type', function () {
    $type = DeductionType::create([
        'name' => 'Temporary Deduction',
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
