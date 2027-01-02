<?php

use App\Models\SystemRegistry;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->adminUser = User::factory()->create(['is_admin' => 1]);
    $this->regularUser = User::factory()->create(['is_admin' => 0]);
});

it('formats keys to uppercase snake case via mutator and helper', function () {
    expect(SystemRegistry::formatKey('daysInWorkMonth'))->toBe('DAYS_IN_WORK_MONTH');
    expect(SystemRegistry::formatKey('days_in_work_month'))->toBe('DAYS_IN_WORK_MONTH');
    expect(SystemRegistry::formatKey('DEFAULT LEAVES PER YEAR'))->toBe('DEFAULT_LEAVES_PER_YEAR');

    $item = SystemRegistry::create([
        'key' => 'mixedCase_key_test',
        'value' => '100',
        'type' => 'integer',
    ]);

    expect($item->key)->toBe('MIXED_CASE_KEY_TEST');
});

it('casts values correctly based on type', function () {
    $intItem = SystemRegistry::create([
        'key' => 'TEST_INT',
        'value' => '42',
        'type' => 'integer',
    ]);
    expect($intItem->casted_value)->toBe(42);

    $floatItem = SystemRegistry::create([
        'key' => 'TEST_FLOAT',
        'value' => '3.14',
        'type' => 'float',
    ]);
    expect($floatItem->casted_value)->toBe(3.14);

    $boolItem = SystemRegistry::create([
        'key' => 'TEST_BOOL',
        'value' => '1',
        'type' => 'boolean',
    ]);
    expect($boolItem->casted_value)->toBeTrue();

    $stringItem = SystemRegistry::create([
        'key' => 'TEST_STRING',
        'value' => 'Hello World',
        'type' => 'string',
    ]);
    expect($stringItem->casted_value)->toBe('Hello World');

    $jsonItem = SystemRegistry::create([
        'key' => 'TEST_JSON',
        'value' => '["Sunday"]',
        'type' => 'json',
    ]);
    expect($jsonItem->casted_value)->toBe(['Sunday']);
});

it('retrieves and caches values using SystemRegistry::get()', function () {
    SystemRegistry::set('CACHE_TEST_KEY', '500', 'integer', 'Cache test description');

    // First call queries and caches
    $val = SystemRegistry::get('CACHE_TEST_KEY');
    expect($val)->toBe(500);

    // Call with different casing should access same cached key
    expect(SystemRegistry::get('cache_test_key'))->toBe(500);

    // Update value and verify cache invalidation
    SystemRegistry::set('CACHE_TEST_KEY', '750', 'integer');
    expect(SystemRegistry::get('CACHE_TEST_KEY'))->toBe(750);
});

it('returns default value when key does not exist', function () {
    expect(SystemRegistry::get('NON_EXISTENT_KEY', 26))->toBe(26);
});

it('protects system registry admin routes against unauthorized users', function () {
    // Unauthenticated
    $this->get('/admin/system-registry')->assertRedirect('/login');

    // Regular non-admin user
    $this->actingAs($this->regularUser)
        ->get('/admin/system-registry')
        ->assertRedirect('/dashboard')
        ->assertSessionHas('error', 'You do not have administrative access.');
});

it('allows admin users to view system registry list and create new keys', function () {
    SystemRegistry::set('DAYS_IN_WORK_MONTH', '26', 'integer');

    $response = $this->actingAs($this->adminUser)->get('/admin/system-registry');
    $response->assertOk();
    $response->assertSee('DAYS_IN_WORK_MONTH');
    $response->assertSee('26');

    // Create a new key
    $postResponse = $this->actingAs($this->adminUser)->post('/admin/system-registry', [
        'key' => 'DEFAULT_TAX_RATE',
        'value' => '0.12',
        'type' => 'float',
        'description' => 'Standard VAT rate',
    ]);

    $postResponse->assertRedirect('/admin/system-registry');
    $this->assertDatabaseHas('system_registries', [
        'key' => 'DEFAULT_TAX_RATE',
        'value' => '0.12',
        'type' => 'float',
    ]);
});

it('allows admin users to edit and update system registry keys', function () {
    $item = SystemRegistry::create([
        'key' => 'OVERTIME_RATE_MULTIPLIER',
        'value' => '1.25',
        'type' => 'float',
        'description' => 'Regular overtime rate',
    ]);

    $response = $this->actingAs($this->adminUser)->get("/admin/system-registry/{$item->id}/edit");
    $response->assertOk();
    $response->assertSee('OVERTIME_RATE_MULTIPLIER');

    $updateResponse = $this->actingAs($this->adminUser)->put("/admin/system-registry/{$item->id}", [
        'value' => '1.30',
        'type' => 'float',
        'description' => 'Updated overtime rate',
    ]);

    $updateResponse->assertRedirect('/admin/system-registry');
    $this->assertDatabaseHas('system_registries', [
        'id' => $item->id,
        'value' => '1.30',
        'description' => 'Updated overtime rate',
    ]);
});

it('allows admin users to delete a system registry setting', function () {
    $item = SystemRegistry::create([
        'key' => 'TEMPORARY_SETTING',
        'value' => 'true',
        'type' => 'boolean',
    ]);

    $response = $this->actingAs($this->adminUser)->delete("/admin/system-registry/{$item->id}");
    $response->assertRedirect('/admin/system-registry');

    $this->assertDatabaseMissing('system_registries', [
        'id' => $item->id,
    ]);
});

it('does not allow deleting default system registry keys via controller', function () {
    $item = SystemRegistry::create([
        'key' => 'LEAVES_PER_YEAR',
        'value' => '5',
        'type' => 'float',
    ]);

    $response = $this->actingAs($this->adminUser)->delete("/admin/system-registry/{$item->id}");
    $response->assertRedirect('/admin/system-registry');
    $response->assertSessionHas('error', 'Default system registry settings cannot be deleted.');

    $this->assertDatabaseHas('system_registries', [
        'id' => $item->id,
        'key' => 'LEAVES_PER_YEAR',
    ]);
});

it('blocks direct model deletion for default system registry keys', function () {
    $item = SystemRegistry::create([
        'key' => 'WORKING_DAYS_PER_YEAR',
        'value' => '313',
        'type' => 'integer',
    ]);

    expect($item->isDefault())->toBeTrue();

    $deleted = $item->delete();
    expect($deleted)->toBeFalse();

    $this->assertDatabaseHas('system_registries', [
        'id' => $item->id,
        'key' => 'WORKING_DAYS_PER_YEAR',
    ]);
});

it('seeds default keys LEAVES_PER_YEAR, WORKING_DAYS_PER_YEAR, and NON_WORKING_DAYS with correct values', function () {
    $this->seed(\Database\Seeders\SystemRegistrySeeder::class);

    expect(SystemRegistry::get('LEAVES_PER_YEAR'))->toBe(5.0);
    expect(SystemRegistry::get('WORKING_DAYS_PER_YEAR'))->toBe(313);
    expect(SystemRegistry::get('NON_WORKING_DAYS'))->toBe(['Sunday']);
    expect(SystemRegistry::get('DAILY_RATE_MONTH_FACTOR'))->toBe(26.0);

    $this->assertDatabaseHas('system_registries', [
        'key' => 'LEAVES_PER_YEAR',
        'value' => '5',
        'type' => 'float',
    ]);

    $this->assertDatabaseHas('system_registries', [
        'key' => 'WORKING_DAYS_PER_YEAR',
        'value' => '313',
        'type' => 'integer',
    ]);

    $this->assertDatabaseHas('system_registries', [
        'key' => 'DAILY_RATE_MONTH_FACTOR',
        'value' => '26.0',
        'type' => 'float',
    ]);

    $this->assertDatabaseHas('system_registries', [
        'key' => 'NON_WORKING_DAYS',
        'value' => json_encode(['Sunday']),
        'type' => 'json',
    ]);

    $this->assertDatabaseMissing('system_registries', [
        'key' => 'WORKING_DAYS_PER_MONTH',
    ]);
});

it('renders system registry card on admin dashboard and not in master data', function () {
    $dashboardResponse = $this->actingAs($this->adminUser)->get('/admin');
    $dashboardResponse->assertOk();
    $dashboardResponse->assertSee('System Registry');
    $dashboardResponse->assertSee(route('admin.system-registry.index'));

    $masterDataResponse = $this->actingAs($this->adminUser)->get('/admin/master-data');
    $masterDataResponse->assertOk();
    $masterDataResponse->assertDontSee(route('admin.system-registry.index'));
});
