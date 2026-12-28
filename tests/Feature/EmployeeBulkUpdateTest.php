<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;

beforeEach(function () {
    // Create an admin or regular user to authenticate
    $this->user = User::factory()->create();
});

function createEmployee(User $user, array $attributes = []) {
    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRST')->first() ?? Position::first();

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
    
    foreach ($attributes as $key => $val) {
        $employee->$key = $val;
    }
    
    $employee->save();
    return $employee;
}

it('requires authentication to view bulk update page', function () {
    $response = $this->get('/employees/bulk-update');
    $response->assertRedirect('/login');
});

it('allows authenticated users to view bulk update page', function () {
    // Create a few employees
    $employee1 = createEmployee($this->user, ['firstname' => 'FirstEmp']);
    $employee2 = createEmployee($this->user, ['firstname' => 'SecondEmp']);

    $response = $this->actingAs($this->user)->get('/employees/bulk-update');
    $response->assertStatus(200);
    $response->assertViewHas('employeesJson');
    $response->assertViewHas('optionsJson');

    $employeesJson = $response->viewData('employeesJson');
    $employees = json_decode($employeesJson, true);

    expect($employees)->toHaveCount(2);
    expect($employees[0]['firstname'])->toBe('FirstEmp');
    expect($employees[1]['firstname'])->toBe('SecondEmp');
});

it('commits valid bulk updates to the database via JSON', function () {
    $employee1 = createEmployee($this->user, [
        'firstname' => 'OriginalOne',
        'lastname' => 'LastNameOne',
        'marital_status' => 'SING'
    ]);

    $employee2 = createEmployee($this->user, [
        'firstname' => 'OriginalTwo',
        'lastname' => 'LastNameTwo',
        'duty_status' => 'ONDU'
    ]);

    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department1 = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $department2 = Department::where('code', 'OCUSAF')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRST')->first() ?? Position::first();

    $payload = [
        'rows' => [
            [
                'id' => $employee1->id,
                'prefix' => 'Mr.',
                'firstname' => 'NewFirstOne',
                'middlename' => null,
                'lastname' => 'NewLastOne',
                'suffix' => null,
                'birthdate' => '1990-01-01',
                'gender' => 'M',
                'marital_status' => 'MARD',
                'religion' => 'Christian',
                'mobile_no' => '09123456789',
                'email' => 'newone@example.com',
                'current_address' => 'New Current Address 1',
                'permanent_address' => 'New Permanent Address 1',
                'employment_start_date' => '2020-01-01',
                'employment_end_date' => null,
                'employment_status' => 'REGU',
                'duty_status' => 'ONDU',
                'division_id' => $division->id,
                'department_id' => $department1->id,
                'position_id' => $position->id,
                'sss' => null,
                'philhealth' => null,
                'pagibig' => null,
                'tin' => null,
                'passport_no' => null,
                'drivers_license_no' => null,
                'educational_attainment' => 'BD',
                'school_university' => null,
                'degree' => null,
                'bank_name' => null,
                'bank_account_no' => null,
                'emergency_contact_person' => null,
                'emergency_contact_no' => null,
            ],
            [
                'id' => $employee2->id,
                'prefix' => 'Ms.',
                'firstname' => 'NewFirstTwo',
                'middlename' => null,
                'lastname' => 'NewLastTwo',
                'suffix' => null,
                'birthdate' => '1992-02-02',
                'gender' => 'F',
                'marital_status' => 'SING',
                'religion' => 'Catholic',
                'mobile_no' => '09223456789',
                'email' => 'newtwo@example.com',
                'current_address' => 'New Current Address 2',
                'permanent_address' => 'New Permanent Address 2',
                'employment_start_date' => '2021-02-02',
                'employment_end_date' => null,
                'employment_status' => 'REGU',
                'duty_status' => 'ONLV',
                'division_id' => $division->id,
                'department_id' => $department2->id,
                'position_id' => $position->id,
                'sss' => null,
                'philhealth' => null,
                'pagibig' => null,
                'tin' => null,
                'passport_no' => null,
                'drivers_license_no' => null,
                'educational_attainment' => 'BD',
                'school_university' => null,
                'degree' => null,
                'bank_name' => null,
                'bank_account_no' => null,
                'emergency_contact_person' => null,
                'emergency_contact_no' => null,
            ]
        ]
    ];

    $response = $this->actingAs($this->user)->postJson('/employees/bulk-update/commit', $payload);

    $response->assertStatus(200);
    $response->assertJsonPath('status', 1);

    // Verify DB updates
    $this->assertDatabaseHas('employees', [
        'id' => $employee1->id,
        'firstname' => 'NewFirstOne',
        'lastname' => 'NewLastOne',
        'marital_status' => 'MARD'
    ]);

    $this->assertDatabaseHas('employees', [
        'id' => $employee2->id,
        'firstname' => 'NewFirstTwo',
        'lastname' => 'NewLastTwo',
        'duty_status' => 'ONLV'
    ]);
});

it('rejects invalid bulk updates', function () {
    $employee = createEmployee($this->user);

    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRST')->first() ?? Position::first();

    $payload = [
        'rows' => [
            [
                'id' => $employee->id,
                'prefix' => 'Mr.',
                'firstname' => '', // Required, cannot be empty
                'middlename' => null,
                'lastname' => 'NewLastOne',
                'suffix' => null,
                'birthdate' => '1990-01-01',
                'gender' => 'INVALID_GENDER', // Invalid gender
                'marital_status' => 'SING',
                'religion' => 'None',
                'mobile_no' => '09123456789',
                'email' => 'newone@example.com',
                'current_address' => 'Address',
                'permanent_address' => 'Address',
                'employment_start_date' => '2020-01-01',
                'employment_end_date' => null,
                'employment_status' => 'REGU',
                'duty_status' => 'ONDU',
                'division_id' => $division->id,
                'department_id' => $department->id,
                'position_id' => $position->id,
                'sss' => null,
                'philhealth' => null,
                'pagibig' => null,
                'tin' => null,
                'passport_no' => null,
                'drivers_license_no' => null,
                'educational_attainment' => 'BD',
                'school_university' => null,
                'degree' => null,
                'bank_name' => null,
                'bank_account_no' => null,
                'emergency_contact_person' => null,
                'emergency_contact_no' => null,
            ]
        ]
    ];

    $response = $this->actingAs($this->user)->postJson('/employees/bulk-update/commit', $payload);

    $response->assertStatus(200);
    $response->assertJsonPath('status', -2); // Validation error code
    $response->assertJsonStructure(['errors']);
    $response->assertJsonPath("errors.{$employee->id}.firstname.0", "The firstname field is required.");
    $response->assertJsonPath("errors.{$employee->id}.gender.0", "The selected gender is invalid.");
});

it('accepts bulk update with null department', function () {
    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRST')->first() ?? Position::first();

    $employee = createEmployee($this->user, [
        'division_id' => $division->id,
        'department_id' => $department->id
    ]);

    $payload = [
        'rows' => [
            [
                'id' => $employee->id,
                'prefix' => 'Mr.',
                'firstname' => 'John',
                'middlename' => null,
                'lastname' => 'Doe',
                'suffix' => null,
                'birthdate' => '1990-01-01',
                'gender' => 'M',
                'marital_status' => 'SING',
                'religion' => 'None',
                'mobile_no' => '09123456789',
                'email' => 'john@example.com',
                'current_address' => '123 St',
                'permanent_address' => '123 St',
                'employment_start_date' => '2020-01-01',
                'employment_end_date' => null,
                'employment_status' => 'REGU',
                'duty_status' => 'ONDU',
                'division_id' => $division->id,
                'department_id' => null, // null department
                'position_id' => $position->id,
                'sss' => null,
                'philhealth' => null,
                'pagibig' => null,
                'tin' => null,
                'passport_no' => null,
                'drivers_license_no' => null,
                'educational_attainment' => 'BD',
                'school_university' => null,
                'degree' => null,
                'bank_name' => null,
                'bank_account_no' => null,
                'emergency_contact_person' => null,
                'emergency_contact_no' => null,
            ]
        ]
    ];

    $response = $this->actingAs($this->user)->postJson('/employees/bulk-update/commit', $payload);

    $response->assertStatus(200);
    $response->assertJsonPath('status', 1);

    // Verify DB update
    $employee->refresh();
    expect($employee->department_id)->toBeNull();
});

it('accepts bulk update with empty string department', function () {
    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRST')->first() ?? Position::first();

    $employee = createEmployee($this->user, [
        'division_id' => $division->id,
        'department_id' => $department->id
    ]);

    $payload = [
        'rows' => [
            [
                'id' => $employee->id,
                'prefix' => 'Mr.',
                'firstname' => 'John',
                'middlename' => null,
                'lastname' => 'Doe',
                'suffix' => null,
                'birthdate' => '1990-01-01',
                'gender' => 'M',
                'marital_status' => 'SING',
                'religion' => 'None',
                'mobile_no' => '09123456789',
                'email' => 'john@example.com',
                'current_address' => '123 St',
                'permanent_address' => '123 St',
                'employment_start_date' => '2020-01-01',
                'employment_end_date' => null,
                'employment_status' => 'REGU',
                'duty_status' => 'ONDU',
                'division_id' => $division->id,
                'department_id' => '', // empty string department
                'position_id' => $position->id,
                'sss' => null,
                'philhealth' => null,
                'pagibig' => null,
                'tin' => null,
                'passport_no' => null,
                'drivers_license_no' => null,
                'educational_attainment' => 'BD',
                'school_university' => null,
                'degree' => null,
                'bank_name' => null,
                'bank_account_no' => null,
                'emergency_contact_person' => null,
                'emergency_contact_no' => null,
            ]
        ]
    ];

    $response = $this->actingAs($this->user)->postJson('/employees/bulk-update/commit', $payload);

    $response->assertStatus(200);
    $response->assertJsonPath('status', 1);

    // Verify DB update
    $employee->refresh();
    expect($employee->department_id)->toBeNull();
});

it('cleans up legacy and invalid department data using the artisan command', function () {
    $division1 = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $dummy_dept1 = Department::where('division_id', $division1->id)->where('code', 'ADMNHR')->first() ?? Department::first();

    $division2 = Division::where('code', 'ACCFIN')->first() ?? Division::first();
    $invalid_dept2 = Department::where('code', 'OCUSAF')->first() ?? Department::first(); // Belong to ADMNHR, not ACCFIN

    $division3 = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $valid_dept3 = Department::where('division_id', $division3->id)->where('code', 'OCUSAF')->first() ?? Department::first();

    // 1. Employee with legacy dummy department matching division (should be cleaned to null)
    $employee1 = createEmployee($this->user, [
        'division_id' => $division1->id,
        'department_id' => $dummy_dept1->id
    ]);

    // 2. Employee with invalid department for division (should be cleaned to null)
    $employee2 = createEmployee($this->user, [
        'division_id' => $division2->id,
    ]);
    $employee2->department_id = $invalid_dept2->id;
    $employee2->save();

    // 3. Employee with already valid department (should remain untouched)
    $employee3 = createEmployee($this->user, [
        'division_id' => $division3->id,
        'department_id' => $valid_dept3->id
    ]);

    // Run the Artisan command
    $this->artisan('employees:clean-departments')
         ->expectsOutput("Scanning 3 employee records...")
         ->expectsOutput("Scan completed! 2 records were fixed.")
         ->assertExitCode(0);

    // Refresh and assert database state
    $employee1->refresh();
    $employee2->refresh();
    $employee3->refresh();

    expect($employee1->department_id)->toBeNull();
    expect($employee2->department_id)->toBeNull();
    expect($employee3->department_id)->toBe($valid_dept3->id);
});

it('rejects bulk update when employment end date is before employment start date', function () {
    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRST')->first() ?? Position::first();

    $employee = createEmployee($this->user, [
        'division_id' => $division->id,
        'department_id' => $department->id,
        'employment_start_date' => '2023-01-01',
    ]);

    $payload = [
        'rows' => [
            [
                'id' => $employee->id,
                'prefix' => 'Mr.',
                'firstname' => 'InvalidEnd',
                'middlename' => null,
                'lastname' => 'DateTest',
                'suffix' => null,
                'birthdate' => '1990-01-01',
                'gender' => 'M',
                'marital_status' => 'SING',
                'religion' => null,
                'mobile_no' => null,
                'email' => null,
                'current_address' => '123 St',
                'permanent_address' => '123 St',
                'employment_start_date' => '2023-06-01',
                'employment_end_date' => '2023-05-31',
                'employment_status' => 'REGU',
                'duty_status' => 'ONDU',
                'division_id' => $division->id,
                'department_id' => $department->id,
                'position_id' => $position->id,
                'sss' => null,
                'philhealth' => null,
                'pagibig' => null,
                'tin' => null,
                'passport_no' => null,
                'drivers_license_no' => null,
                'educational_attainment' => 'BD',
                'school_university' => null,
                'degree' => null,
                'bank_name' => null,
                'bank_account_no' => null,
                'emergency_contact_person' => null,
                'emergency_contact_no' => null,
            ]
        ]
    ];

    $response = $this->actingAs($this->user)->postJson('/employees/bulk-update/commit', $payload);

    $response->assertStatus(200);
    $response->assertJsonPath('status', -2);
    $response->assertJsonStructure(['errors']);
    $response->assertJsonPath("errors.{$employee->id}.employment_end_date.0", "The employment end date field must be a date after or equal to employment start date.");
});

it('accepts bulk update when employment end date is equal to or after employment start date', function () {
    $division = Division::where('code', 'ADMNHR')->first() ?? Division::first();
    $department = Department::where('code', 'PURCHA')->first() ?? Department::first();
    $position = Position::where('code', 'ADHRST')->first() ?? Position::first();

    $employee = createEmployee($this->user, [
        'division_id' => $division->id,
        'department_id' => $department->id,
        'employment_start_date' => '2023-01-01',
    ]);

    $payload = [
        'rows' => [
            [
                'id' => $employee->id,
                'prefix' => 'Mr.',
                'firstname' => 'ValidEnd',
                'middlename' => null,
                'lastname' => 'DateTest',
                'suffix' => null,
                'birthdate' => '1990-01-01',
                'gender' => 'M',
                'marital_status' => 'SING',
                'religion' => null,
                'mobile_no' => null,
                'email' => null,
                'current_address' => '123 St',
                'permanent_address' => '123 St',
                'employment_start_date' => '2023-06-01',
                'employment_end_date' => '2023-06-01',
                'employment_status' => 'CONT',
                'duty_status' => 'ONDU',
                'division_id' => $division->id,
                'department_id' => $department->id,
                'position_id' => $position->id,
                'sss' => null,
                'philhealth' => null,
                'pagibig' => null,
                'tin' => null,
                'passport_no' => null,
                'drivers_license_no' => null,
                'educational_attainment' => 'BD',
                'school_university' => null,
                'degree' => null,
                'bank_name' => null,
                'bank_account_no' => null,
                'emergency_contact_person' => null,
                'emergency_contact_no' => null,
            ]
        ]
    ];

    $response = $this->actingAs($this->user)->postJson('/employees/bulk-update/commit', $payload);

    $response->assertStatus(200);
    $response->assertJsonPath('status', 1);

    $employee->refresh();
    expect($employee->employment_start_date)->toBe('2023-06-01');
    expect($employee->employment_end_date)->toBe('2023-06-01');
});

it('commits bulk updates with yearly leave credits', function () {
    $division = Division::first();
    $department = Department::first();
    $position = Position::first();

    $employee = createEmployee($this->user, [
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'yearly_leave_credits' => 1,
    ]);

    $payload = [
        'rows' => [
            [
                'id' => $employee->id,
                'prefix' => null,
                'firstname' => 'UpdatedFirst',
                'middlename' => null,
                'lastname' => 'UpdatedLast',
                'suffix' => null,
                'birthdate' => '1990-01-01',
                'gender' => 'M',
                'marital_status' => 'SING',
                'religion' => null,
                'mobile_no' => null,
                'email' => null,
                'current_address' => '123 St',
                'permanent_address' => '123 St',
                'employment_start_date' => '2023-01-01',
                'employment_end_date' => null,
                'employment_status' => 'REGU',
                'duty_status' => 'ONDU',
                'division_id' => $division->id,
                'department_id' => $department->id,
                'position_id' => $position->id,
                'yearly_leave_credits' => 1.5,
                'sss' => null,
                'philhealth' => null,
                'pagibig' => null,
                'tin' => null,
                'passport_no' => null,
                'drivers_license_no' => null,
                'educational_attainment' => 'BD',
                'school_university' => null,
                'degree' => null,
                'bank_name' => null,
                'bank_account_no' => null,
                'emergency_contact_person' => null,
                'emergency_contact_no' => null,
            ]
        ]
    ];

    $response = $this->actingAs($this->user)->postJson('/employees/bulk-update/commit', $payload);

    $response->assertStatus(200);
    $response->assertJsonPath('status', 1);

    $employee->refresh();
    expect($employee->yearly_leave_credits)->toBe(1.5);
});

