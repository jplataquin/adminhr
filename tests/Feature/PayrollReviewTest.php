<?php

use App\Models\Employee;
use App\Models\PayrollEntry;
use App\Models\PayrollRecord;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create(['is_admin' => true]);

    $this->reviewer = User::factory()->create(['is_admin' => false]);
    $this->reviewer->givePermissionTo('payroll.review');

    $this->unauthorizedUser = User::factory()->create(['is_admin' => false]);

    $this->employee = Employee::factory()->create();
});

it('includes pending payroll records count on review dashboard', function () {
    PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_PENDING,
        'created_by' => $this->admin->id,
    ]);

    PayrollRecord::create([
        'date_from' => '2027-01-16',
        'date_to' => '2027-01-31',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_APPROVED,
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->admin)->get('/review');

    $response->assertOk();
    $response->assertSee('Payroll (1)');
    $response->assertSee('/review/payrolls');
});

it('forbids unauthorized users from accessing payroll review list and display', function () {
    $record = PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_PENDING,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->unauthorizedUser)->get('/review/payrolls')->assertForbidden();
    $this->actingAs($this->unauthorizedUser)->get("/review/payroll/{$record->id}")->assertForbidden();
});

it('allows users with payroll.review permission to view review list and display', function () {
    $record = PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_PENDING,
        'created_by' => $this->admin->id,
    ]);

    PayrollEntry::create([
        'payroll_record_id' => $record->id,
        'employee_id' => $this->employee->id,
        'gross_basic' => 15000,
        'gross_allowance' => 1000,
        'net_basic' => 15000,
        'net_overtime' => 0,
        'net_allowance' => 1000,
        'days' => 0,
    ]);

    $this->actingAs($this->reviewer)->get('/review/payrolls')->assertOk();
    $this->actingAs($this->reviewer)->get("/review/payroll/{$record->id}")
        ->assertOk()
        ->assertSee("Review Payroll Record #{$record->id}")
        ->assertSee($this->employee->firstname);
});

it('allows reviewer to view ungenerated draft payroll record with eligible employees table', function () {
    $record = PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_DRAFT,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->reviewer)->get("/review/payroll/{$record->id}")
        ->assertOk()
        ->assertSee("Review Payroll Record #{$record->id}")
        ->assertSee('Eligible Employees');
});

it('returns paginated pending payroll records via API', function () {
    $pending = PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_PENDING,
        'created_by' => $this->admin->id,
    ]);

    $approved = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_APPROVED,
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->reviewer)->getJson('/api/review/payrolls?status=Pending');

    $response->assertOk();
    $response->assertJsonPath('status', 1);
    $response->assertJsonPath('data.total_count', 1);
    $response->assertJsonPath('data.rows.0.id', $pending->id);
});

it('can approve a pending payroll record with entries via API', function () {
    $record = PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_PENDING,
        'created_by' => $this->admin->id,
    ]);

    PayrollEntry::create([
        'payroll_record_id' => $record->id,
        'employee_id' => $this->employee->id,
        'gross_basic' => 15000,
        'gross_allowance' => 1000,
        'net_basic' => 15000,
        'net_overtime' => 0,
        'net_allowance' => 1000,
        'days' => 0,
    ]);

    $response = $this->actingAs($this->reviewer)->postJson('/api/review/payroll/approve', [
        'id' => $record->id,
    ]);

    $response->assertOk();
    $response->assertJsonPath('status', 1);

    $record->refresh();
    expect($record->status)->toBe(PayrollRecord::STATUS_APPROVED);
    expect($record->approved_by)->toBe($this->reviewer->id);
    expect($record->approved_at)->not->toBeNull();
});

it('cannot approve a draft or empty payroll record', function () {
    $emptyPendingRecord = PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_PENDING,
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->reviewer)->postJson('/api/review/payroll/approve', [
        'id' => $emptyPendingRecord->id,
    ]);

    $response->assertOk();
    $response->assertJsonPath('status', 0);
    $response->assertJsonPath('message', 'Cannot approve a payroll record with no generated entries.');
});

it('can reject a pending payroll record via API', function () {
    $record = PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_PENDING,
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->reviewer)->postJson('/api/review/payroll/reject', [
        'id' => $record->id,
    ]);

    $response->assertOk();
    $response->assertJsonPath('status', 1);

    $record->refresh();
    expect($record->status)->toBe(PayrollRecord::STATUS_REJECTED);
    expect($record->rejected_by)->toBe($this->reviewer->id);
    expect($record->rejected_at)->not->toBeNull();
});

it('can revert an approved or rejected payroll record back to pending', function () {
    $record = PayrollRecord::create([
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-15',
        'rate_type' => 'monthly',
        'status' => PayrollRecord::STATUS_APPROVED,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->reviewer)->postJson('/api/review/payroll/revert', [
        'id' => $record->id,
    ]);

    $response->assertOk();
    $response->assertJsonPath('status', 1);

    $record->refresh();
    expect($record->status)->toBe(PayrollRecord::STATUS_PENDING);
    expect($record->approved_by)->toBeNull();
    expect($record->approved_at)->toBeNull();
});
