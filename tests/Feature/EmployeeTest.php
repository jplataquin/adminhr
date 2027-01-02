<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use App\Models\Ledger;
use App\Models\LedgerAccount;
use App\Models\LedgerType;
use App\Models\LedgerEntry;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

beforeEach(function () {
    $this->user = User::factory()->create();
    Storage::fake('local');
    Storage::fake('public');
});

function createTestEmployee(User $user, array $attributes = []) {
    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRDM')->first() ?? Position::first();

    $employee = new Employee();
    $employee->firstname = $attributes['firstname'] ?? 'John';
    $employee->lastname = $attributes['lastname'] ?? 'Doe';
    $employee->birthdate = $attributes['birthdate'] ?? '1990-01-01';
    $employee->religion = $attributes['religion'] ?? 'None';
    $employee->gender = $attributes['gender'] ?? 'M';
    $employee->marital_status = $attributes['marital_status'] ?? 'SING';
    $employee->current_address = $attributes['current_address'] ?? '123 St';
    $employee->permanent_address = $attributes['permanent_address'] ?? '123 St';
    $employee->educational_attainment = $attributes['educational_attainment'] ?? 'BD';
    $employee->position_id = $attributes['position_id'] ?? $position->id;
    $employee->division_id = $attributes['division_id'] ?? $division->id;
    $employee->department_id = $attributes['department_id'] ?? $department->id;
    $employee->employment_status = $attributes['employment_status'] ?? 'REGU';
    $employee->duty_status = $attributes['duty_status'] ?? 'ONDU';
    $employee->employment_start_date = $attributes['employment_start_date'] ?? '2020-01-01';
    $employee->created_by = $user->id;
    $employee->photo = $attributes['photo'] ?? 'test_photo.jpg';
    Storage::disk('public')->put('employee/photos/' . $employee->photo, 'fake photo');
    
    foreach ($attributes as $key => $val) {
        $employee->$key = $val;
    }
    
    $employee->save();
    return $employee;
}

it('can create an employee and move their temporary photo to public disk', function () {
    $photoName = 'temp_photo_123.jpg';

    // Put a dummy file in the faked local disk to simulate an uploaded temporary photo
    Storage::disk('local')->put('temp_uploads/' . $photoName, 'dummy image content');

    // Assert that the file exists in the temporary uploads directory
    expect(Storage::disk('local')->exists('temp_uploads/' . $photoName))->toBeTrue();

    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRDM')->first() ?? Position::first();

    // Send the post request to create employee
    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => $photoName,
        'prefix' => 'Mr.',
        'birthdate' => '1995-05-15',
        'firstname' => 'Jane',
        'lastname' => 'Doe',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 Main St',
        'permanent_address' => '123 Main St',
        'educational_attainment' => 'BD',
        'position_id' => $position->id,
        'division_id' => $division->id,
        'department_id' => $department->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);

    // Assert response was successful and has correct JSON structure
    $response->assertStatus(200);
    $response->assertJson([
        'status' => 1
    ]);

    // Assert the photo is no longer in the local disk temp uploads directory
    expect(Storage::disk('local')->exists('temp_uploads/' . $photoName))->toBeFalse();

    // Assert the photo is now in the public employee photos directory
    expect(Storage::disk('public')->exists('employee/photos/' . $photoName))->toBeTrue();

    // Assert the employee was saved in the database with the correct photo name
    $this->assertDatabaseHas('employees', [
        'firstname' => 'Jane',
        'lastname' => 'Doe',
        'photo' => $photoName
    ]);
});

it('can update an employee and move their new temporary photo to public disk', function () {
    // Create an employee initially
    $employee = createTestEmployee($this->user, [
        'photo' => 'old_photo.jpg'
    ]);

    $newPhotoName = 'new_temp_photo_456.jpg';

    // Put a dummy file in the faked local disk to simulate an uploaded temporary photo
    Storage::disk('local')->put('temp_uploads/' . $newPhotoName, 'new dummy image content');

    // Send the post request to update employee
    $response = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $newPhotoName,
        'prefix' => $employee->prefix,
        'birthdate' => $employee->birthdate,
        'firstname' => 'Jane-Updated',
        'lastname' => $employee->lastname,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'position_id' => $employee->position_id,
        'division_id' => $employee->division_id,
        'department_id' => $employee->department_id,
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => $employee->employment_start_date,
    ]);

    // Assert response was successful and has correct JSON structure
    $response->assertStatus(200);
    $response->assertJson([
        'status' => 1
    ]);

    // Assert the new photo is no longer in the local disk temp uploads directory
    expect(Storage::disk('local')->exists('temp_uploads/' . $newPhotoName))->toBeFalse();

    // Assert the new photo is now in the public employee photos directory
    expect(Storage::disk('public')->exists('employee/photos/' . $newPhotoName))->toBeTrue();

    // Assert the employee was updated in the database with the new photo name
    $this->assertDatabaseHas('employees', [
        'id' => $employee->id,
        'firstname' => 'Jane-Updated',
        'photo' => $newPhotoName
    ]);
});

it('includes Contractual in employee employment status options', function () {
    $options = Employee::employment_status_options();
    expect($options)->toHaveProperty('CONT');
    expect($options->CONT)->toBe('Contractual');
    expect(Employee::employment_status_options('CONT'))->toBe('Contractual');
});

it('displays summary cards for total, regular, probationary, and contractual employees on the employee list page', function () {
    // Create 2 Regular employees
    createTestEmployee($this->user, [
        'firstname' => 'RegOne',
        'employment_status' => 'REGU'
    ]);
    createTestEmployee($this->user, [
        'firstname' => 'RegTwo',
        'employment_status' => 'REGU'
    ]);

    // Create 1 Probationary employee
    createTestEmployee($this->user, [
        'firstname' => 'ProbOne',
        'employment_status' => 'PROB'
    ]);

    // Create 1 Contractual employee
    createTestEmployee($this->user, [
        'firstname' => 'ContOne',
        'employment_status' => 'CONT',
        'employment_end_date' => '2026-12-31'
    ]);

    // Create a soft-deleted employee (should not be counted)
    $deletedEmp = createTestEmployee($this->user, [
        'firstname' => 'DeletedEmp',
        'employment_status' => 'REGU'
    ]);
    $deletedEmp->delete();

    $response = $this->actingAs($this->user)->get('/employees');

    $response->assertOk();
    $response->assertSee('Total Employees');
    $response->assertSee('Regular Employees');
    $response->assertSee('Probationary Employees');
    $response->assertSee('Contractual Employees');

    $response->assertSee('id="card-total-employees"', false);
    $response->assertSee('id="card-regular-employees"', false);
    $response->assertSee('id="card-probationary-employees"', false);
    $response->assertSee('id="card-contractual-employees"', false);

    // Verify rendered counts in response
    $response->assertSee('id="stat-total-count">4<', false);
    $response->assertSee('id="stat-regular-count">2<', false);
    $response->assertSee('id="stat-probationary-count">1<', false);
    $response->assertSee('id="stat-contractual-count">1<', false);
});

it('returns correct employee metrics and filters by employment status in /api/employees', function () {
    createTestEmployee($this->user, [
        'firstname' => 'RegUser',
        'employment_status' => 'REGU'
    ]);
    createTestEmployee($this->user, [
        'firstname' => 'ProbUser',
        'employment_status' => 'PROB'
    ]);
    createTestEmployee($this->user, [
        'firstname' => 'ContUser',
        'employment_status' => 'CONT',
        'employment_end_date' => '2026-12-31'
    ]);

    // Call API without filter
    $response = $this->actingAs($this->user, 'sanctum')->getJson('/api/employees');
    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'data' => [
            'stats' => [
                'total' => 3,
                'regular' => 1,
                'probationary' => 1,
                'contractual' => 1
            ]
        ]
    ]);
    expect(count($response->json('data.rows')))->toBe(3);

    // Filter by Contractual
    $responseCont = $this->actingAs($this->user, 'sanctum')->getJson('/api/employees?employment_status=CONT');
    $responseCont->assertOk();
    $rowsCont = $responseCont->json('data.rows');
    expect(count($rowsCont))->toBe(1);
    expect($rowsCont[0]['firstname'])->toBe('ContUser');

    // Filter by Regular
    $responseReg = $this->actingAs($this->user, 'sanctum')->getJson('/api/employees?employment_status=REGU');
    $responseReg->assertOk();
    $rowsReg = $responseReg->json('data.rows');
    expect(count($rowsReg))->toBe(1);
    expect($rowsReg[0]['firstname'])->toBe('RegUser');
});

it('renders ledgers tab in employee record display page with employee ledgers', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'Alice',
        'lastname' => 'Wonderland',
    ]);

    // LedgerAccount is automatically created by model lifecycle event
    $ledgerAccount = LedgerAccount::where('employee_id', $employee->id)->first();
    expect($ledgerAccount)->not->toBeNull();

    $type = LedgerType::create([
        'text' => 'Staff Allowance',
        'prototype' => 'Accounts Payable',
    ]);

    $ledger = new Ledger();
    $ledger->name = 'Alice Travel Allowance';
    $ledger->ledger_account_id = $ledgerAccount->id;
    $ledger->ledger_type_id = $type->id;
    $ledger->status = 'APRV';
    $ledger->description = 'Monthly travel stipend';
    $ledger->template = 'Travel';
    $ledger->unit = 'PHP';
    $ledger->created_by = $this->user->id;
    $ledger->save();

    // Add credit entry of 2,500.00
    $entry = new LedgerEntry();
    $entry->ledger_id = $ledger->id;
    $entry->tag = 'Allowance';
    $entry->particular = 'November Allowance';
    $entry->date = '2026-11-01';
    $entry->type = 'CRED';
    $entry->quantity = 1;
    $entry->unit_amount = 2500;
    $entry->status = 'APRV';
    $entry->created_by = $this->user->id;
    $entry->save();

    // Verify relationship on Employee model
    expect($employee->ledgers)->toHaveCount(1);
    expect($employee->ledgers->first()->name)->toBe('Alice Travel Allowance');

    // Request display page
    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    // Verify Ledgers tab exists
    $response->assertSee('Ledgers');
    $response->assertSee('target="#employee_ledgers_display_view"', false);
    $response->assertSee('id="employee_ledgers_display_view"', false);

    // Verify ledger table and record details
    $response->assertSee('id="employee-ledgers-table"', false);
    $response->assertSee('Alice Travel Allowance');
    $response->assertSee('Staff Allowance');
    $response->assertSee('2,500.00');
    $response->assertSee('Linked Account Ledger');
});

it('renders empty state in ledgers tab when employee has no ledgers', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'Bob',
        'lastname' => 'NoLedgers',
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    $response->assertSee('Ledgers');
    $response->assertSee('id="employee_ledgers_display_view"', false);
    $response->assertSee('No ledgers found for this employee.');
    $response->assertSee('id="employee-ledgers-empty"', false);
});

it('renders compensation tab on employee record display page', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'Charlie',
        'lastname' => 'CompensationTest',
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    // Verify Compensation tab control and content panel exist
    $response->assertSee('Compensation');
    $response->assertSee('target="#employee_compensation_display_view"', false);
    $response->assertSee('id="employee_compensation_display_view"', false);
    $response->assertSee('id="employee-compensation-placeholder"', false);
});

it('can create an employee with null department', function () {
    $photoName = 'temp_null_dept.jpg';
    Storage::disk('local')->put('temp_uploads/' . $photoName, 'dummy image content');

    $division = Division::first();
    $position = Position::first();

    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => $photoName,
        'prefix' => 'Mr.',
        'birthdate' => '1995-05-15',
        'firstname' => 'NullDept',
        'lastname' => 'Test',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 Main St',
        'permanent_address' => '123 Main St',
        'educational_attainment' => 'BD',
        'position_id' => $position->id,
        'division_id' => $division->id,
        'department_id' => null,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);

    $response->assertStatus(200);
    $response->assertJson(['status' => 1]);

    $this->assertDatabaseHas('employees', [
        'firstname' => 'NullDept',
        'lastname' => 'Test',
        'department_id' => null,
    ]);
});

it('can create an employee with empty string department', function () {
    $photoName = 'temp_empty_dept.jpg';
    Storage::disk('local')->put('temp_uploads/' . $photoName, 'dummy image content');

    $division = Division::first();
    $position = Position::first();

    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => $photoName,
        'prefix' => 'Ms.',
        'birthdate' => '1995-05-15',
        'firstname' => 'EmptyDept',
        'lastname' => 'Test',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 Main St',
        'permanent_address' => '123 Main St',
        'educational_attainment' => 'BD',
        'position_id' => $position->id,
        'division_id' => $division->id,
        'department_id' => '',
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);

    $response->assertStatus(200);
    $response->assertJson(['status' => 1]);

    $this->assertDatabaseHas('employees', [
        'firstname' => 'EmptyDept',
        'lastname' => 'Test',
        'department_id' => null,
    ]);
});

it('can update an employee to clear department to null', function () {
    $department = Department::first();
    $employee = createTestEmployee($this->user, [
        'department_id' => $department->id,
    ]);

    expect($employee->department_id)->toBe($department->id);

    $response = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $employee->photo,
        'prefix' => $employee->prefix,
        'birthdate' => $employee->birthdate,
        'firstname' => $employee->firstname,
        'lastname' => $employee->lastname,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'position_id' => $employee->position_id,
        'division_id' => $employee->division_id,
        'department_id' => null,
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => $employee->employment_start_date,
    ]);

    $response->assertStatus(200);
    $response->assertJson(['status' => 1]);

    $employee->refresh();
    expect($employee->department_id)->toBeNull();
});

it('can update an employee to clear department with empty string', function () {
    $department = Department::first();
    $employee = createTestEmployee($this->user, [
        'department_id' => $department->id,
    ]);

    expect($employee->department_id)->toBe($department->id);

    $response = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $employee->photo,
        'prefix' => $employee->prefix,
        'birthdate' => $employee->birthdate,
        'firstname' => $employee->firstname,
        'lastname' => $employee->lastname,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'position_id' => $employee->position_id,
        'division_id' => $employee->division_id,
        'department_id' => '',
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => $employee->employment_start_date,
    ]);

    $response->assertStatus(200);
    $response->assertJson(['status' => 1]);

    $employee->refresh();
    expect($employee->department_id)->toBeNull();
});

it('renders department dropdown with empty option on employee create page', function () {
    $response = $this->actingAs($this->user)->get('/employee/create');
    $response->assertOk();

    // Verify select input for department exists and contains the empty option
    $response->assertSee('id="department_id"', false);
    $response->assertSee('<option value=""> - </option>', false);
});

it('renders department dropdown with empty option selected when employee has no department', function () {
    $employee = createTestEmployee($this->user, [
        'department_id' => null,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    // Verify select input has empty option marked selected
    $response->assertSee('<option value=""  selected > - </option>', false);
});

it('includes all employment status options in the employee index view and stats API', function () {
    createTestEmployee($this->user, ['employment_status' => 'REGU']);
    createTestEmployee($this->user, ['employment_status' => 'PROB']);
    createTestEmployee($this->user, ['employment_status' => 'RSGN']);

    $statuses = Employee::employment_status_options();

    $response = $this->actingAs($this->user)->get('/employees');
    $response->assertOk();

    foreach ($statuses as $code => $label) {
        $response->assertSee('data-status="' . $code . '"', false);
        $response->assertSee($label, false);
    }

    $apiResponse = $this->actingAs($this->user)->getJson('/api/employees');
    $apiResponse->assertOk();
    $stats = $apiResponse->json('data.stats');

    expect($stats)->toHaveKey('total');
    foreach ($statuses as $code => $label) {
        expect($stats)->toHaveKey($code);
    }

    expect($stats['REGU'])->toBe(1);
    expect($stats['PROB'])->toBe(1);
    expect($stats['RSGN'])->toBe(1);
    expect($stats['DECE'])->toBe(0);
});

it('rejects employee creation when employment end date is before employment start date', function () {
    $photoName = 'temp_photo_end_date.jpg';
    Storage::disk('local')->put('temp_uploads/' . $photoName, 'dummy image content');

    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRDM')->first() ?? Position::first();

    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => $photoName,
        'prefix' => 'Mr.',
        'birthdate' => '1995-05-15',
        'firstname' => 'Invalid',
        'lastname' => 'Date',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 Main St',
        'permanent_address' => '123 Main St',
        'educational_attainment' => 'BD',
        'position_id' => $position->id,
        'division_id' => $division->id,
        'department_id' => $department->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-06-01',
        'employment_end_date' => '2023-05-31',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response->json('data.employment_end_date'))->toContain('The employment end date field must be a date after or equal to employment start date.');
});

it('allows employee creation when employment end date is equal to or after employment start date', function () {
    $photoName = 'temp_photo_valid_dates.jpg';
    Storage::disk('local')->put('temp_uploads/' . $photoName, 'dummy image content');

    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRDM')->first() ?? Position::first();

    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => $photoName,
        'prefix' => 'Mr.',
        'birthdate' => '1995-05-15',
        'firstname' => 'Valid',
        'lastname' => 'Date',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 Main St',
        'permanent_address' => '123 Main St',
        'educational_attainment' => 'BD',
        'position_id' => $position->id,
        'division_id' => $division->id,
        'department_id' => $department->id,
        'employment_status' => 'CONT',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-06-01',
        'employment_end_date' => '2023-06-01',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => 1
    ]);

    $this->assertDatabaseHas('employees', [
        'firstname' => 'Valid',
        'lastname' => 'Date',
        'employment_start_date' => '2023-06-01',
        'employment_end_date' => '2023-06-01',
    ]);
});

it('rejects employee update when employment end date is before employment start date', function () {
    $employee = createTestEmployee($this->user, [
        'photo' => 'old_photo.jpg',
        'employment_start_date' => '2023-01-01',
        'employment_end_date' => '2023-12-31',
    ]);

    $newPhotoName = 'update_temp_photo.jpg';
    Storage::disk('local')->put('temp_uploads/' . $newPhotoName, 'dummy content');

    $response = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $newPhotoName,
        'prefix' => $employee->prefix,
        'birthdate' => $employee->birthdate,
        'firstname' => $employee->firstname,
        'lastname' => $employee->lastname,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'position_id' => $employee->position_id,
        'division_id' => $employee->division_id,
        'department_id' => $employee->department_id,
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => '2023-06-01',
        'employment_end_date' => '2023-05-01',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response->json('data.employment_end_date'))->toContain('The employment end date field must be a date after or equal to employment start date.');
});

it('allows employee update when employment end date is equal to or after employment start date', function () {
    $employee = createTestEmployee($this->user, [
        'photo' => 'old_photo.jpg',
        'employment_start_date' => '2023-01-01',
        'employment_end_date' => '2023-12-31',
    ]);

    $newPhotoName = 'update_temp_photo_valid.jpg';
    Storage::disk('local')->put('temp_uploads/' . $newPhotoName, 'dummy content');

    $response = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $newPhotoName,
        'prefix' => $employee->prefix,
        'birthdate' => $employee->birthdate,
        'firstname' => 'UpdatedValid',
        'lastname' => $employee->lastname,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'position_id' => $employee->position_id,
        'division_id' => $employee->division_id,
        'department_id' => $employee->department_id,
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => '2023-06-01',
        'employment_end_date' => '2023-06-01',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => 1,
    ]);

    $this->assertDatabaseHas('employees', [
        'id' => $employee->id,
        'firstname' => 'UpdatedValid',
        'employment_start_date' => '2023-06-01',
        'employment_end_date' => '2023-06-01',
    ]);
});

it('displays the print button on the employee list page', function () {
    $response = $this->actingAs($this->user)->get('/employees');

    $response->assertOk();
    $response->assertSee('id="printBtn"', false);
    $response->assertSee('Print');
});

it('requires authentication to access the employee print page', function () {
    $response = $this->get('/employees/print');
    $response->assertRedirect('/login');
});

it('renders the dedicated print page grouping employees by division and department using divs and tables', function () {
    $division1 = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $division2 = Division::where('code', 'ACCFIN')->first() ?? Division::skip(1)->first();

    $department1 = Department::where('division_id', $division1->id)->first() ?? Department::first();
    $department2 = Department::where('division_id', $division2->id)->first() ?? Department::skip(1)->first();

    $emp1 = createTestEmployee($this->user, [
        'firstname' => 'DivOneDeptOne',
        'division_id' => $division1->id,
        'department_id' => $department1->id,
    ]);

    $emp2 = createTestEmployee($this->user, [
        'firstname' => 'DivTwoDeptTwo',
        'division_id' => $division2->id,
        'department_id' => $department2->id,
    ]);

    $response = $this->actingAs($this->user)->get('/employees/print');

    $response->assertOk();
    // Div structures
    $response->assertSee('class="division-group"', false);
    $response->assertSee('class="department-group"', false);
    // Division titles
    $response->assertSee('Division: ' . $division1->name);
    $response->assertSee('Division: ' . $division2->name);
    // Department titles
    $response->assertSee('Department: ' . $department1->name);
    $response->assertSee('Department: ' . $department2->name);
    // Table element
    $response->assertSee('<table>', false);
    // Employee names
    $response->assertSee('DivOneDeptOne');
    $response->assertSee('DivTwoDeptTwo');
});

it('filters employees on the dedicated print page by status, division, department, and query', function () {
    $division1 = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $division2 = Division::where('code', 'ACCFIN')->first() ?? Division::skip(1)->first();

    $department1 = Department::where('division_id', $division1->id)->first() ?? Department::first();
    $department2 = Department::where('division_id', $division2->id)->first() ?? Department::skip(1)->first();

    $emp1 = createTestEmployee($this->user, [
        'firstname' => 'AliceFiltered',
        'lastname' => 'Smith',
        'employment_status' => 'REGU',
        'division_id' => $division1->id,
        'department_id' => $department1->id,
    ]);

    $emp2 = createTestEmployee($this->user, [
        'firstname' => 'BobFiltered',
        'lastname' => 'Jones',
        'employment_status' => 'CONT',
        'division_id' => $division2->id,
        'department_id' => $department2->id,
        'employment_end_date' => '2026-12-31',
    ]);

    // Filter by employment_status
    $statusResponse = $this->actingAs($this->user)->get('/employees/print?employment_status=REGU');
    $statusResponse->assertOk();
    $statusResponse->assertSee('AliceFiltered');
    $statusResponse->assertDontSee('BobFiltered');
    $statusResponse->assertSee('Regular');

    // Filter by division_id
    $divResponse = $this->actingAs($this->user)->get('/employees/print?division_id=' . $division2->id);
    $divResponse->assertOk();
    $divResponse->assertSee('BobFiltered');
    $divResponse->assertDontSee('AliceFiltered');

    // Filter by department_id
    $deptResponse = $this->actingAs($this->user)->get('/employees/print?department_id=' . $department1->id);
    $deptResponse->assertOk();
    $deptResponse->assertSee('AliceFiltered');
    $deptResponse->assertDontSee('BobFiltered');

    // Filter by search query
    $queryResponse = $this->actingAs($this->user)->get('/employees/print?query=AliceFiltered');
    $queryResponse->assertOk();
    $queryResponse->assertSee('AliceFiltered');
    $queryResponse->assertDontSee('BobFiltered');
});

it('renders empty state on print page when no employees match filters', function () {
    $response = $this->actingAs($this->user)->get('/employees/print?query=NonExistentPersonXyZ999');

    $response->assertOk();
    $response->assertSee('No employees found matching the current applied filters.');
});

it('calculates and renders tenure in years and months on the employee print page for both fixed and ongoing employment', function () {
    $empWithEndDate12 = createTestEmployee($this->user, [
        'firstname' => 'EndedTenureEmp12',
        'employment_start_date' => '2023-01-01',
        'employment_end_date' => '2024-01-01',
    ]);

    $empWithEndDate13 = createTestEmployee($this->user, [
        'firstname' => 'EndedTenureEmp13',
        'employment_start_date' => '2023-01-01',
        'employment_end_date' => '2024-02-01',
    ]);

    $sixMonthsAgo = Carbon::now()->subMonths(6)->format('Y-m-d');
    $empOngoing = createTestEmployee($this->user, [
        'firstname' => 'OngoingTenureEmp',
        'employment_start_date' => $sixMonthsAgo,
        'employment_end_date' => null,
    ]);

    $response = $this->actingAs($this->user)->get('/employees/print');

    $response->assertOk();
    $response->assertSee('Tenure');
    $response->assertSee('1 year');
    $response->assertSee('1 year and 1 month');
    $response->assertSee('6 months');
});

it('correctly calculates tenure in months and formats in years and months on the Employee model', function () {
    $employee = new Employee();
    expect($employee->getTenureMonths())->toBeNull();
    expect($employee->getTenureFormatted())->toBeNull();

    $employee->employment_start_date = '2023-01-01';
    $employee->employment_end_date = '2023-07-01';
    expect($employee->getTenureMonths())->toBe(6);
    expect($employee->tenure_months)->toBe(6);
    expect($employee->tenure_formatted)->toBe('6 months');

    $employee->employment_end_date = null;
    $asOf = Carbon::parse('2024-01-01');
    expect($employee->getTenureMonths($asOf))->toBe(12);
    expect($employee->getTenureFormatted($asOf))->toBe('1 year');

    // Test static formatTenure helper with various boundaries
    expect(Employee::formatTenure(null))->toBeNull();
    expect(Employee::formatTenure(0))->toBe('0 months');
    expect(Employee::formatTenure(1))->toBe('1 month');
    expect(Employee::formatTenure(6))->toBe('6 months');
    expect(Employee::formatTenure(11))->toBe('11 months');
    expect(Employee::formatTenure(12))->toBe('1 year');
    expect(Employee::formatTenure(13))->toBe('1 year and 1 month');
    expect(Employee::formatTenure(14))->toBe('1 year and 2 months');
    expect(Employee::formatTenure(24))->toBe('2 years');
    expect(Employee::formatTenure(25))->toBe('2 years and 1 month');
});

it('orders employees in alphabetical order by name within each department on print page', function () {
    $division = Division::first() ?? Division::create(['name' => 'Test Division', 'code' => 'TESTDIV']);
    $department = Department::first() ?? Department::create(['name' => 'Test Department', 'code' => 'TESTDEPT', 'division_id' => $division->id]);

    // Create employees in non-alphabetical firstname order, where lastname ordering would differ
    $empZ = createTestEmployee($this->user, [
        'firstname'     => 'Zoe',
        'lastname'      => 'Adams',
        'division_id'   => $division->id,
        'department_id' => $department->id,
    ]);

    $empA = createTestEmployee($this->user, [
        'firstname'     => 'Alice',
        'lastname'      => 'Zimmerman',
        'division_id'   => $division->id,
        'department_id' => $department->id,
    ]);

    $empB = createTestEmployee($this->user, [
        'firstname'     => 'Bob',
        'lastname'      => 'Miller',
        'division_id'   => $division->id,
        'department_id' => $department->id,
    ]);

    $response = $this->actingAs($this->user)->get('/employees/print?department_id=' . $department->id);
    $response->assertOk();

    $content = $response->getContent();
    $posAlice = strpos($content, 'Alice Zimmerman');
    $posBob = strpos($content, 'Bob Miller');
    $posZoe = strpos($content, 'Zoe Adams');

    expect($posAlice)->not->toBeFalse();
    expect($posBob)->not->toBeFalse();
    expect($posZoe)->not->toBeFalse();

    // Alice should appear before Bob, and Bob before Zoe
    expect($posAlice)->toBeLessThan($posBob);
    expect($posBob)->toBeLessThan($posZoe);
});

it('formats employee names as Lname, Fname Mname and Fname Mname Lname with trim and optional parts', function () {
    $emp1 = new Employee([
        'prefix'     => 'Dr.',
        'firstname'  => 'Juan',
        'middlename' => 'Santos',
        'lastname'   => 'Dela Cruz',
        'suffix'     => 'Jr.',
    ]);
    expect($emp1->formatNameLnameFirst())->toBe('Dr. Dela Cruz, Juan Santos Jr.');
    expect($emp1->formatNameFnameFirst())->toBe('Dr. Juan Santos Dela Cruz Jr.');

    $emp2 = new Employee([
        'prefix'     => null,
        'firstname'  => 'Maria',
        'middlename' => null,
        'lastname'   => 'Reyes',
        'suffix'     => null,
    ]);
    expect($emp2->formatNameLnameFirst())->toBe('Reyes, Maria');
    expect($emp2->formatNameFnameFirst())->toBe('Maria Reyes');

    $emp3 = new Employee([
        'prefix'     => 'Engr. ',
        'firstname'  => '  Carlo ',
        'middlename' => ' ',
        'lastname'   => ' Bautista  ',
        'suffix'     => ' III ',
    ]);
    expect($emp3->formatNameLnameFirst())->toBe('Engr. Bautista, Carlo III');
    expect($emp3->formatNameFnameFirst())->toBe('Engr. Carlo Bautista III');
});

it('renders inline name format radio buttons with correct labels on print display page', function () {
    $response = $this->actingAs($this->user)->get('/employees/print');
    $response->assertOk();

    // Check radio buttons and labels
    $response->assertSee('Lname, Fname Mname');
    $response->assertSee('Fname Mname Lname');
    $response->assertSee('id="nameFormatLname"', false);
    $response->assertSee('id="nameFormatFname"', false);
    $response->assertSee('value="lname_first"', false);
    $response->assertSee('value="fname_first"', false);
});

it('orders and formats employees ignoring prefix and suffix for both name format options on print page', function () {
    $division = Division::first() ?? Division::create(['name' => 'Sort Test Division', 'code' => 'SORTDIV']);
    $department = Department::first() ?? Department::create(['name' => 'Sort Test Department', 'code' => 'SORTDEPT', 'division_id' => $division->id]);

    // 1. Dr. Aaron Smith (has prefix Dr.) -> in fname: Aaron Smith, in lname: Smith, Aaron
    $emp1 = createTestEmployee($this->user, [
        'prefix'        => 'Dr.',
        'firstname'     => 'Aaron',
        'middlename'    => '',
        'lastname'      => 'Smith',
        'suffix'        => '',
        'division_id'   => $division->id,
        'department_id' => $department->id,
    ]);

    // 2. Adam Brown Jr. (has suffix Jr.) -> in fname: Adam Brown, in lname: Brown, Adam
    $emp2 = createTestEmployee($this->user, [
        'prefix'        => '',
        'firstname'     => 'Adam',
        'middlename'    => '',
        'lastname'      => 'Brown',
        'suffix'        => 'Jr.',
        'division_id'   => $division->id,
        'department_id' => $department->id,
    ]);

    // 3. Atty. Aaron Taylor (has prefix Atty.) -> in fname: Aaron Taylor, in lname: Taylor, Aaron
    $emp3 = createTestEmployee($this->user, [
        'prefix'        => 'Atty.',
        'firstname'     => 'Aaron',
        'middlename'    => '',
        'lastname'      => 'Taylor',
        'suffix'        => '',
        'division_id'   => $division->id,
        'department_id' => $department->id,
    ]);

    // When name_format=fname_first:
    // Ignoring prefix & suffix:
    // "Aaron Smith" (emp1) < "Aaron Taylor" (emp3) < "Adam Brown" (emp2)
    $respFname = $this->actingAs($this->user)->get('/employees/print?department_id=' . $department->id . '&name_format=fname_first');
    $respFname->assertOk();
    $contentFname = $respFname->getContent();

    expect(strpos($contentFname, 'Dr. Aaron Smith'))->not->toBeFalse();
    expect(strpos($contentFname, 'Atty. Aaron Taylor'))->not->toBeFalse();
    expect(strpos($contentFname, 'Adam Brown Jr.'))->not->toBeFalse();

    expect(strpos($contentFname, 'Dr. Aaron Smith'))->toBeLessThan(strpos($contentFname, 'Atty. Aaron Taylor'));
    expect(strpos($contentFname, 'Atty. Aaron Taylor'))->toBeLessThan(strpos($contentFname, 'Adam Brown Jr.'));

    // When name_format=lname_first:
    // Ignoring prefix & suffix:
    // "Brown, Adam" (emp2) < "Smith, Aaron" (emp1) < "Taylor, Aaron" (emp3)
    $respLname = $this->actingAs($this->user)->get('/employees/print?department_id=' . $department->id . '&name_format=lname_first');
    $respLname->assertOk();
    $contentLname = $respLname->getContent();

    expect(strpos($contentLname, 'Brown, Adam Jr.'))->not->toBeFalse();
    expect(strpos($contentLname, 'Dr. Smith, Aaron'))->not->toBeFalse();
    expect(strpos($contentLname, 'Atty. Taylor, Aaron'))->not->toBeFalse();

    expect(strpos($contentLname, 'Brown, Adam Jr.'))->toBeLessThan(strpos($contentLname, 'Dr. Smith, Aaron'));
    expect(strpos($contentLname, 'Dr. Smith, Aaron'))->toBeLessThan(strpos($contentLname, 'Atty. Taylor, Aaron'));
});

it('can soft delete an employee via POST /api/employee/delete', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'SoftDeleteTest',
        'lastname' => 'User',
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/delete', [
        'id' => $employee->id,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => 1,
        'message' => 'Employee record deleted successfully',
        'data' => [
            'id' => $employee->id,
        ],
    ]);

    expect(Employee::find($employee->id))->toBeNull();
    $deletedEmp = Employee::withTrashed()->find($employee->id);
    expect($deletedEmp)->not->toBeNull();
    expect($deletedEmp->deleted_at)->not->toBeNull();
    expect($deletedEmp->deleted_by)->toBe($this->user->id);
    expect($deletedEmp->DeletedByUser()->id)->toBe($this->user->id);
});

it('excludes soft-deleted employees from employee list API and metrics', function () {
    $empActive = createTestEmployee($this->user, [
        'firstname' => 'ActiveEmployeeUnique',
        'employment_status' => 'REGU',
    ]);

    $empDeleted = createTestEmployee($this->user, [
        'firstname' => 'DeletedEmployeeUnique',
        'employment_status' => 'REGU',
    ]);

    $this->actingAs($this->user)->postJson('/api/employee/delete', [
        'id' => $empDeleted->id,
    ]);

    $response = $this->actingAs($this->user)->getJson('/api/employees');
    $response->assertStatus(200);

    $rows = collect($response->json('data.rows'));
    expect($rows->pluck('id')->contains($empActive->id))->toBeTrue();
    expect($rows->pluck('id')->contains($empDeleted->id))->toBeFalse();
});

it('can soft delete an employee via DELETE /employee/{id}', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'WebDeleteTest',
        'lastname' => 'User',
    ]);

    $response = $this->actingAs($this->user)->delete('/employee/' . $employee->id);

    $response->assertRedirect('/employees');
    $response->assertSessionHas('success');

    expect(Employee::find($employee->id))->toBeNull();
    $deletedEmp = Employee::withTrashed()->find($employee->id);
    expect($deletedEmp)->not->toBeNull();
    expect($deletedEmp->deleted_at)->not->toBeNull();
    expect($deletedEmp->deleted_by)->toBe($this->user->id);
});

it('returns 404 when viewing a soft-deleted employee record page', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'NotFoundTest',
    ]);

    $employee->delete();

    $response = $this->actingAs($this->user)->get('/employee/' . $employee->id);
    $response->assertStatus(404);
});

it('automatically records deleted_by via model deleting event hook', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'HookTest',
    ]);

    $this->actingAs($this->user);
    $employee->delete();

    $deletedEmp = Employee::withTrashed()->find($employee->id);
    expect($deletedEmp->deleted_by)->toBe($this->user->id);
});

it('returns validation error when deleting without valid id', function () {
    $response = $this->actingAs($this->user)->postJson('/api/employee/delete', []);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => -2,
    ]);
});

it('returns not found message when deleting non-existent employee', function () {
    $response = $this->actingAs($this->user)->postJson('/api/employee/delete', [
        'id' => 9999999,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => 0,
        'message' => 'Record not found',
    ]);
});

it('renders tab persistence attributes and script on employee record display page', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'Tab',
        'lastname' => 'Persistence',
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    // Check tab-id attributes
    $response->assertSee('tab-id="data"', false);
    $response->assertSee('tab-id="compensation"', false);
    $response->assertSee('tab-id="deductions"', false);
    $response->assertSee('tab-id="ledgers"', false);
    $response->assertSee('tab-id="options"', false);

    // Check pre-paint sync script for hash persistence
    $response->assertSee('window.location.hash', false);
    $response->assertSee('active_tab_', false);
});

it('renders the requested tab as active when query param tab is provided', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'QueryTab',
        'lastname' => 'Test',
    ]);

    // Test compensation tab
    $responseComp = $this->actingAs($this->user)->get("/employee/{$employee->id}?tab=compensation");
    $responseComp->assertOk();
    $responseComp->assertSee('tab-id="compensation"', false);
    $responseComp->assertSee('id="employee_compensation_display_view"', false);
    $responseComp->assertSee('id="employee_data_display_view"', false);

    // Test deductions tab
    $responseDed = $this->actingAs($this->user)->get("/employee/{$employee->id}?tab=deductions");
    $responseDed->assertOk();
    $responseDed->assertSee('tab-id="deductions"', false);
    $responseDed->assertSee('id="employee_deductions_display_view"', false);

    // Test ledgers tab
    $responseLed = $this->actingAs($this->user)->get("/employee/{$employee->id}?tab=ledgers");
    $responseLed->assertOk();
    $responseLed->assertSee('tab-id="ledgers"', false);
    $responseLed->assertSee('id="employee_ledgers_display_view"', false);

    // Test options tab
    $responseOpt = $this->actingAs($this->user)->get("/employee/{$employee->id}?tab=options");
    $responseOpt->assertOk();
    $responseOpt->assertSee('tab-id="options"', false);
    $responseOpt->assertSee('id="employee_options_display_view"', false);

    // Test invalid tab falls back to data tab
    $responseInv = $this->actingAs($this->user)->get("/employee/{$employee->id}?tab=nonexistent");
    $responseInv->assertOk();
    $responseInv->assertSee('<c-tab default tab-id="data" target="#employee_data_display_view" class="nav-link active">', false);
});

it('displays employee full name including prefix and suffix beside Employee Record on display page', function () {
    $employee = createTestEmployee($this->user, [
        'prefix'     => 'Engr.',
        'firstname'  => 'John',
        'middlename' => 'Will',
        'lastname'   => 'Doe',
        'suffix'     => 'III',
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    $response->assertSee('Employee Record - Engr. John Will Doe III');
});

it('displays employee full name without prefix and suffix when not provided beside Employee Record', function () {
    $employee = createTestEmployee($this->user, [
        'prefix'     => null,
        'firstname'  => 'Jane',
        'middlename' => null,
        'lastname'   => 'Smith',
        'suffix'     => null,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    $response->assertSee('Employee Record - Jane Smith');
});

it('correctly constructs full_name attribute with various name combinations and whitespace on Employee model', function () {
    $employee = new Employee();
    $employee->prefix = '  Engr. ';
    $employee->firstname = ' John ';
    $employee->middlename = ' Will ';
    $employee->lastname = ' Doe ';
    $employee->suffix = ' III ';

    expect($employee->full_name)->toBe('Engr. John Will Doe III');

    $employee->prefix = null;
    $employee->suffix = null;
    $employee->middlename = '';
    expect($employee->full_name)->toBe('John Doe');

    $employee->prefix = 'Dr.';
    $employee->middlename = 'A.';
    $employee->suffix = 'Jr.';
    expect($employee->full_name)->toBe('Dr. John A. Doe Jr.');
});

it('renders yearly leave credits field after position in employee record display', function () {
    $employee = createTestEmployee($this->user, [
        'yearly_leave_credits' => 1.5,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    $response->assertSee('Yearly Leave Credits');
    $response->assertSee('id="yearly_leave_credits"', false);
    $response->assertSee('value="1.5"', false);

    // Verify position field comes before yearly_leave_credits
    $content = $response->getContent();
    $positionPos = strpos($content, 'id="position_id"');
    $creditsPos = strpos($content, 'id="yearly_leave_credits"');
    expect($positionPos)->not->toBeFalse();
    expect($creditsPos)->not->toBeFalse();
    expect($creditsPos)->toBeGreaterThan($positionPos);
});

it('can create an employee with integer and decimal yearly leave credits', function () {
    $division = Division::first();
    $department = Department::first();
    $position = Position::first();

    // 1. With integer credits (e.g. 1)
    Storage::disk('local')->put('temp_uploads/photo1.jpg', 'fake content');
    $response1 = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => 'photo1.jpg',
        'firstname' => 'Leave',
        'lastname' => 'One',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'yearly_leave_credits' => 1,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);
    $response1->assertOk()->assertJson(['status' => 1]);
    $this->assertDatabaseHas('employees', [
        'firstname' => 'Leave',
        'lastname' => 'One',
        'yearly_leave_credits' => 1.0,
    ]);

    // 2. With one decimal place credits (e.g. 1.5)
    Storage::disk('local')->put('temp_uploads/photo2.jpg', 'fake content');
    $response2 = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => 'photo2.jpg',
        'firstname' => 'Leave',
        'lastname' => 'PointFive',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'yearly_leave_credits' => 1.5,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);
    $response2->assertOk()->assertJson(['status' => 1]);
    $this->assertDatabaseHas('employees', [
        'firstname' => 'Leave',
        'lastname' => 'PointFive',
        'yearly_leave_credits' => 1.5,
    ]);
});

it('can update an employee yearly leave credits', function () {
    $employee = createTestEmployee($this->user, [
        'yearly_leave_credits' => 1,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $employee->photo,
        'firstname' => $employee->firstname,
        'lastname' => $employee->lastname,
        'birthdate' => $employee->birthdate,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'division_id' => $employee->division_id,
        'department_id' => $employee->department_id,
        'position_id' => $employee->position_id,
        'yearly_leave_credits' => 1.5,
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => $employee->employment_start_date,
    ]);

    $response->assertOk()->assertJson(['status' => 1]);
    $employee->refresh();
    expect($employee->yearly_leave_credits)->toBe(1.5);
});

it('rejects yearly leave credits with more than one decimal place or negative value', function () {
    $division = Division::first();
    $department = Department::first();
    $position = Position::first();

    // 1. More than one decimal place (e.g. 1.55)
    Storage::disk('local')->put('temp_uploads/photo_inv1.jpg', 'fake content');
    $response1 = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => 'photo_inv1.jpg',
        'firstname' => 'Invalid',
        'lastname' => 'Decimals',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'yearly_leave_credits' => 1.55,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);
    $response1->assertOk()->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response1->json('data.yearly_leave_credits'))->not->toBeEmpty();

    // 2. Negative value (e.g. -1)
    Storage::disk('local')->put('temp_uploads/photo_inv2.jpg', 'fake content');
    $response2 = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => 'photo_inv2.jpg',
        'firstname' => 'Negative',
        'lastname' => 'Credits',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'yearly_leave_credits' => -1,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);
    $response2->assertOk()->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response2->json('data.yearly_leave_credits'))->not->toBeEmpty();
});

it('can create an employee with supervisor_employee_id', function () {
    $division = Division::first();
    $department = Department::first();
    $position = Position::first();

    $supervisor = createTestEmployee($this->user, [
        'firstname' => 'Direct',
        'lastname' => 'Supervisor',
    ]);

    $photoName = 'emp_with_sup.jpg';
    Storage::disk('local')->put('temp_uploads/' . $photoName, 'fake content');

    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => $photoName,
        'firstname' => 'Subordinate',
        'lastname' => 'Worker',
        'birthdate' => '1992-02-02',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'supervisor_employee_id' => $supervisor->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);

    $response->assertOk()->assertJson(['status' => 1]);
    $newEmp = Employee::where('firstname', 'Subordinate')->first();
    expect($newEmp)->not->toBeNull();
    expect($newEmp->supervisor_employee_id)->toBe($supervisor->id);
});

it('can update an employee to assign and clear supervisor_employee_id', function () {
    $supervisor = createTestEmployee($this->user, [
        'firstname' => 'Assigned',
        'lastname' => 'Supervisor',
    ]);

    $employee = createTestEmployee($this->user, [
        'firstname' => 'Worker',
        'lastname' => 'Bee',
        'supervisor_employee_id' => null,
    ]);

    // 1. Assign supervisor
    $response = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $employee->photo,
        'firstname' => $employee->firstname,
        'lastname' => $employee->lastname,
        'birthdate' => $employee->birthdate,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'division_id' => $employee->division_id,
        'department_id' => $employee->department_id,
        'position_id' => $employee->position_id,
        'supervisor_employee_id' => $supervisor->id,
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => $employee->employment_start_date,
    ]);

    $response->assertOk()->assertJson(['status' => 1]);
    expect($employee->fresh()->supervisor_employee_id)->toBe($supervisor->id);

    // 2. Clear supervisor
    $clearResponse = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $employee->photo,
        'firstname' => $employee->firstname,
        'lastname' => $employee->lastname,
        'birthdate' => $employee->birthdate,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'division_id' => $employee->division_id,
        'department_id' => $employee->department_id,
        'position_id' => $employee->position_id,
        'supervisor_employee_id' => '',
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => $employee->employment_start_date,
    ]);

    $clearResponse->assertOk()->assertJson(['status' => 1]);
    expect($employee->fresh()->supervisor_employee_id)->toBeNull();
});

it('rejects employee update when assigning self as supervisor', function () {
    $employee = createTestEmployee($this->user, [
        'firstname' => 'Self',
        'lastname' => 'Supervisor',
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $employee->photo,
        'firstname' => $employee->firstname,
        'lastname' => $employee->lastname,
        'birthdate' => $employee->birthdate,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'division_id' => $employee->division_id,
        'department_id' => $employee->department_id,
        'position_id' => $employee->position_id,
        'supervisor_employee_id' => $employee->id, // Self-reference!
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => $employee->employment_start_date,
    ]);

    $response->assertOk()->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response->json('data.supervisor_employee_id'))->not->toBeEmpty();
});

it('can create and update an employee with portal_pin', function () {
    $division = Division::first();
    $department = Department::first();
    $position = Position::first();

    $photoName = 'emp_pin.jpg';
    Storage::disk('local')->put('temp_uploads/' . $photoName, 'dummy image content');

    // 1. Create employee with portal_pin
    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => $photoName,
        'firstname' => 'Pin',
        'lastname' => 'Worker',
        'birthdate' => '1993-03-03',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'portal_pin' => '567890',
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);

    $response->assertOk()->assertJson(['status' => 1]);
    $employee = Employee::where('firstname', 'Pin')->first();
    expect($employee)->not->toBeNull();
    expect($employee->verifyPin('567890'))->toBeTrue();
    expect($employee->verifyPin('000000'))->toBeFalse();

    // 2. Update employee to change portal_pin
    $updateResponse = $this->actingAs($this->user)->postJson('/api/employee/update', [
        'id' => $employee->id,
        'photo' => $employee->photo,
        'firstname' => $employee->firstname,
        'lastname' => $employee->lastname,
        'birthdate' => $employee->birthdate,
        'gender' => $employee->gender,
        'marital_status' => $employee->marital_status,
        'current_address' => $employee->current_address,
        'permanent_address' => $employee->permanent_address,
        'educational_attainment' => $employee->educational_attainment,
        'division_id' => $employee->division_id,
        'department_id' => $employee->department_id,
        'position_id' => $employee->position_id,
        'portal_pin' => '999999',
        'employment_status' => $employee->employment_status,
        'duty_status' => $employee->duty_status,
        'employment_start_date' => $employee->employment_start_date,
    ]);

    $updateResponse->assertOk()->assertJson(['status' => 1]);
    expect($employee->fresh()->verifyPin('999999'))->toBeTrue();
    expect($employee->fresh()->verifyPin('567890'))->toBeFalse();
});

it('rejects employee create or update when portal_pin is not 6 digits', function () {
    $division = Division::first();
    $department = Department::first();
    $position = Position::first();

    $photoName = 'emp_invalid_pin.jpg';
    Storage::disk('local')->put('temp_uploads/' . $photoName, 'dummy image content');

    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => $photoName,
        'firstname' => 'Invalid',
        'lastname' => 'Pin',
        'birthdate' => '1993-03-03',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'portal_pin' => '1234', // Only 4 digits
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);

    $response->assertOk()->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response->json('data.portal_pin'))->not->toBeEmpty();
});

it('displays approved payroll entries in the payslip tab on employee record', function () {
    $employee = createTestEmployee($this->user);

    // Create an approved payroll record and entry
    $approvedRecord = \App\Models\PayrollRecord::create([
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => \App\Models\PayrollRecord::STATUS_APPROVED,
    ]);

    $approvedEntry = \App\Models\PayrollEntry::create([
        'payroll_record_id' => $approvedRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 25000,
        'gross_allowance' => 2000,
        'days' => 13,
        'net_basic' => 25000,
        'net_allowance' => 2000,
    ]);

    // Create a draft payroll record and entry (should not be in payslips list)
    $draftRecord = \App\Models\PayrollRecord::create([
        'date_from' => '2026-05-16',
        'date_to' => '2026-05-31',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => \App\Models\PayrollRecord::STATUS_DRAFT,
    ]);

    $draftEntry = \App\Models\PayrollEntry::create([
        'payroll_record_id' => $draftRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 25000,
        'gross_allowance' => 2000,
        'days' => 13,
        'net_basic' => 25000,
        'net_allowance' => 2000,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}");
    $response->assertOk();

    // Check tab presence
    $response->assertSee('tab-id="payslip"', false);
    $response->assertSee('Payslip');

    // Check approved entry is rendered
    $response->assertSee('May 01, 2026 - May 15, 2026');
    $response->assertSee("Record #{$approvedRecord->id}");
    $response->assertSee('₱ 27,000.00'); // Gross pay: 25000 + 2000

    // Check draft entry is NOT rendered in the payslip table
    $response->assertDontSee("Record #{$draftRecord->id}");
    $response->assertDontSee('May 16, 2026 - May 31, 2026');
});

it('opens a dedicated page showing employee payslip in vertical table format', function () {
    $employee = createTestEmployee($this->user);

    $approvedRecord = \App\Models\PayrollRecord::create([
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => \App\Models\PayrollRecord::STATUS_APPROVED,
    ]);

    $payslip = \App\Models\PayrollEntry::create([
        'payroll_record_id' => $approvedRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 30000,
        'gross_allowance' => 2500,
        'days' => 0,
        'net_basic' => 30000,
        'net_overtime' => 1500,
        'net_allowance' => 2500,
    ]);

    // Check link in the employee display page payslip tab
    $listResponse = $this->actingAs($this->user)->get("/employee/{$employee->id}?tab=payslip");
    $listResponse->assertOk();
    $listResponse->assertSee(route('employee.payslip', [$employee->id, $payslip->id]));
    $listResponse->assertSee('View Payslip');

    // Access dedicated payslip page
    $response = $this->actingAs($this->user)->get("/employee/{$employee->id}/payslip/{$payslip->id}");
    $response->assertOk();

    // Verify vertical table format and sections
    $response->assertSee('EMPLOYEE PAYSLIP');
    $response->assertSee('Employee Information');
    $response->assertSee('Earnings &amp; Compensation', false);
    $response->assertSee('Itemized Deductions');
    $response->assertSee('Net Pay Summary');

    // Verify employee & payroll data rendered in vertical format
    $response->assertSee($employee->full_name);
    $response->assertSee('May 01, 2026 — May 15, 2026');
    $response->assertSee('₱ 30,000.00'); // Basic salary
    $response->assertSee('₱ 1,500.00');  // Overtime
    $response->assertSee('₱ 2,500.00');  // Allowance
    $response->assertSee('₱ 34,000.00'); // Gross pay: 30000 + 1500 + 2500
    $response->assertSee('NET TAKE-HOME PAY');

    // Verify 404 if accessing another employee's payslip
    $otherEmployee = createTestEmployee($this->user);
    $this->actingAs($this->user)->get("/employee/{$otherEmployee->id}/payslip/{$payslip->id}")->assertNotFound();
});

it('opens a dedicated payslip print page using simple tables', function () {
    $employee = createTestEmployee($this->user);

    $approvedRecord = \App\Models\PayrollRecord::create([
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => \App\Models\PayrollRecord::STATUS_APPROVED,
    ]);

    $payslip = \App\Models\PayrollEntry::create([
        'payroll_record_id' => $approvedRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 30000,
        'gross_allowance' => 2500,
        'days' => 0,
        'net_basic' => 30000,
        'net_overtime' => 1500,
        'net_allowance' => 2500,
    ]);

    // Check link in the dedicated payslip display page
    $payslipResponse = $this->actingAs($this->user)->get("/employee/{$employee->id}/payslip/{$payslip->id}");
    $payslipResponse->assertOk();
    $payslipResponse->assertSee(route('employee.payslip.print', [$employee->id, $payslip->id]));

    // Access dedicated print page
    $printResponse = $this->actingAs($this->user)->get("/employee/{$employee->id}/payslip/{$payslip->id}/print");
    $printResponse->assertOk();

    // Verify simple table sections and essential data for 1/4 A4 payslip
    $printResponse->assertSee('Payslip Print Preview');
    $printResponse->assertSee('EMPLOYEE PAYSLIP');
    $printResponse->assertSee('1/4 A4 Size');
    $printResponse->assertSee('Earnings');
    $printResponse->assertSee('Deductions');
    $printResponse->assertSee('NET TAKE-HOME PAY');
    $printResponse->assertSee('Received by:');
    $printResponse->assertSee($employee->full_name);
    $printResponse->assertSee('₱ 34,000.00'); // Gross pay

    // Verify non-essential metadata is omitted
    $printResponse->assertDontSee("Payroll Record #{$approvedRecord->id}");
    $printResponse->assertDontSee('Calculation Mode');
    $printResponse->assertDontSee('Taxable Income (Basis)');
});

it('automatically generates a 6-digit portal pin when creating an employee via admin api', function () {
    $division = Division::first();
    $department = Department::first();
    $position = Position::first();

    Storage::disk('local')->put('temp_uploads/photo_pin_test.jpg', 'dummy image content');

    $response = $this->actingAs($this->user)->postJson('/api/employee/create', [
        'photo' => 'photo_pin_test.jpg',
        'prefix' => 'Mr.',
        'birthdate' => '1995-05-15',
        'firstname' => 'Auto',
        'lastname' => 'PinUser',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 Main St',
        'permanent_address' => '123 Main St',
        'educational_attainment' => 'BD',
        'position_id' => $position->id,
        'division_id' => $division->id,
        'department_id' => $department->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
    ]);

    $response->assertOk();
    $response->assertJsonPath('status', 1);

    $generatedPin = $response->json('data.generated_pin');
    expect($generatedPin)->not->toBeNull();
    expect(strlen($generatedPin))->toBe(6);
    expect(ctype_digit($generatedPin))->toBeTrue();

    $createdEmployee = Employee::find($response->json('data.id'));
    expect($createdEmployee->verifyPin($generatedPin))->toBeTrue();
});

it('automatically generates a 6-digit portal pin on employee model creating event for future records', function () {
    $division = Division::first();
    $department = Department::first();
    $position = Position::first();

    $emp = Employee::create([
        'firstname' => 'Future',
        'lastname' => 'Record',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '456 Test Ave',
        'permanent_address' => '456 Test Ave',
        'educational_attainment' => 'BD',
        'position_id' => $position->id,
        'division_id' => $division->id,
        'department_id' => $department->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
        'created_by' => $this->user->id,
    ]);

    expect($emp->portal_pin)->not->toBeNull();
    expect(strlen($emp->portal_pin))->toBeGreaterThan(20); // Hashed PIN
});









