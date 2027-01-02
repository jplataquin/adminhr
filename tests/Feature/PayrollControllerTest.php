<?php

use App\Models\PayrollRecord;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('requires authentication to view payroll list page', function () {
    $response = $this->get('/payroll');
    $response->assertRedirect('/login');
});

it('displays empty state on payroll list page when no records exist', function () {
    $response = $this->actingAs($this->user)->get('/payroll');
    $response->assertOk();
    $response->assertSee('No Payroll Records Found');
    $response->assertSee('Create Record');
});

it('displays payroll records table on list page when records exist', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => 'pending',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get('/payroll');
    $response->assertOk();
    $response->assertDontSee('No Payroll Records Found');
    $response->assertSee('Regular');
    $response->assertSee('pending');
    $response->assertSee(route('payroll.display', $record->id));
});

it('can create a payroll record via api endpoint', function () {
    $payload = [
        'date_from' => '2026-02-01',
        'date_to' => '2026-02-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
    ];

    $response = $this->actingAs($this->user)->postJson('/api/payroll/create', $payload);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Payroll record created successfully.',
    ]);

    $this->assertDatabaseHas('payroll_records', [
        'employee_rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'DRAFT',
        'created_by' => $this->user->id,
    ]);
});

it('validates required fields when creating a payroll record', function () {
    $response = $this->actingAs($this->user)->postJson('/api/payroll/create', []);

    $response->assertOk();
    $response->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response->json('data.date_from'))->not->toBeEmpty();
    expect($response->json('data.date_to'))->not->toBeEmpty();
    expect($response->json('data.rate_type'))->not->toBeEmpty();
    expect($response->json('data.pay_type'))->not->toBeEmpty();
});

it('validates date_to is after or equal to date_from', function () {
    $payload = [
        'date_from' => '2026-02-15',
        'date_to' => '2026-02-01',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
    ];

    $response = $this->actingAs($this->user)->postJson('/api/payroll/create', $payload);

    $response->assertOk();
    $response->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response->json('data.date_to'))->not->toBeEmpty();
});

it('validates pay_type is one of the allowed pay types', function () {
    $payload = [
        'date_from' => '2026-02-01',
        'date_to' => '2026-02-15',
        'rate_type' => 'monthly',
        'pay_type' => 'InvalidType',
    ];

    $response = $this->actingAs($this->user)->postJson('/api/payroll/create', $payload);

    $response->assertOk();
    $response->assertJson([
        'status' => -2,
        'message' => 'Failed Validation',
    ]);
    expect($response->json('data.pay_type'))->not->toBeEmpty();
});

it('routes to dedicated regular display view when viewing regular payroll record', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");

    $response->assertOk();
    $response->assertViewIs('payroll.display.regular');
    $response->assertSee('Regular Payroll #' . $record->id);
});

it('routes to dedicated 13th month display view when viewing 13th month payroll record', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-12-31',
        'rate_type' => 'monthly',
        'pay_type' => '13th Month',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");

    $response->assertOk();
    $response->assertViewIs('payroll.display.13th_month');
    $response->assertSee('13th Month Pay #' . $record->id);
});

it('routes to dedicated separation display view when viewing separation payroll record', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-06-30',
        'rate_type' => 'monthly',
        'pay_type' => 'Separation',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");

    $response->assertOk();
    $response->assertViewIs('payroll.display.separation');
    $response->assertSee('Separation Pay #' . $record->id);
});

it('routes to dedicated retirement display view when viewing retirement payroll record', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-12-31',
        'rate_type' => 'monthly',
        'pay_type' => 'Retirement',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");

    $response->assertOk();
    $response->assertViewIs('payroll.display.retirement');
    $response->assertSee('Retirement Pay #' . $record->id);
});

it('displays eligible employees grouped by department in alphabetical order when no payroll entries exist', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $deptPurchasing = \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Purchasing Department', 'code' => 'PURCH']);
    $deptAccounting = \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Accounting Department', 'code' => 'ACCT']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $deptPurchasing->id, 'name' => 'Staff', 'code' => 'STF']);

    // 1. Employees in Purchasing: Zoe, Alice, Bob
    $empZoe = \App\Models\Employee::create([
        'firstname' => 'Zoe',
        'lastname' => 'Adams',
        'birthdate' => '1990-01-01',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $deptPurchasing->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empZoe->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $empAlice = \App\Models\Employee::create([
        'firstname' => 'Alice',
        'lastname' => 'Brown',
        'birthdate' => '1991-01-01',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $deptPurchasing->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empAlice->id,
        'type' => 'Monthly',
        'basic' => 32000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $empBob = \App\Models\Employee::create([
        'firstname' => 'Bob',
        'lastname' => 'Clark',
        'birthdate' => '1992-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $deptPurchasing->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empBob->id,
        'type' => 'Monthly',
        'basic' => 28000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // 2. Employee in Accounting: David
    $empDavid = \App\Models\Employee::create([
        'firstname' => 'David',
        'lastname' => 'Miller',
        'birthdate' => '1993-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $deptAccounting->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empDavid->id,
        'type' => 'Monthly',
        'basic' => 35000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // 3. Employee with Daily rate (should NOT appear on Monthly payroll)
    $empDaily = \App\Models\Employee::create([
        'firstname' => 'Charlie',
        'lastname' => 'Daily',
        'birthdate' => '1994-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $deptPurchasing->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empDaily->id,
        'type' => 'Daily',
        'basic' => 800,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // 4. Employee with Pending compensation (should NOT appear)
    $empPending = \App\Models\Employee::create([
        'firstname' => 'Peter',
        'lastname' => 'Pending',
        'birthdate' => '1995-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $deptPurchasing->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empPending->id,
        'type' => 'Monthly',
        'basic' => 25000,
        'status' => \App\Models\EmployeeCompensation::STATUS_PENDING,
    ]);

    // Create payroll record without entries
    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    // Verify division rendered
    $response->assertSee($division->name);

    // Verify departments rendered
    $response->assertSee('Purchasing Department');
    $response->assertSee('Accounting Department');

    // Verify eligible employees rendered
    $response->assertSee('Alice Brown');
    $response->assertSee('Bob Clark');
    $response->assertSee('Zoe Adams');
    $response->assertSee('David Miller');

    // Verify non-matching employees NOT rendered
    $response->assertDontSee('Charlie Daily');
    $response->assertDontSee('Peter Pending');

    // Verify alphabetical ordering within Purchasing: Alice < Bob < Zoe
    $content = $response->getContent();
    $posAlice = strpos($content, 'Alice Brown');
    $posBob = strpos($content, 'Bob Clark');
    $posZoe = strpos($content, 'Zoe Adams');

    expect($posAlice)->toBeLessThan($posBob);
    expect($posBob)->toBeLessThan($posZoe);
});

it('groups eligible employees into division > department across multiple divisions and departments with correct ordering', function () {
    $divB = \App\Models\Division::create(['name' => 'Bravo Division', 'code' => 'DIV_B']);
    $divA = \App\Models\Division::create(['name' => 'Alpha Division', 'code' => 'DIV_A']);

    $deptB2 = \App\Models\Department::create(['division_id' => $divB->id, 'name' => 'Zeta Department', 'code' => 'ZETA']);
    $deptB1 = \App\Models\Department::create(['division_id' => $divB->id, 'name' => 'Beta Department', 'code' => 'BETA']);
    $deptA1 = \App\Models\Department::create(['division_id' => $divA->id, 'name' => 'Alpha Operations', 'code' => 'A_OPS']);

    $pos = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $deptA1->id, 'name' => 'Staff', 'code' => 'STF']);

    // Employee in Alpha Division > Alpha Operations
    $empAlpha = \App\Models\Employee::create([
        'firstname' => 'Adam',
        'lastname' => 'Alpha',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $divA->id,
        'department_id' => $deptA1->id,
        'position_id' => $pos->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empAlpha->id,
        'type' => 'Daily',
        'basic' => 900,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Employee 1 in Bravo Division > Beta Department
    $empBravo1 = \App\Models\Employee::create([
        'firstname' => 'Boris',
        'lastname' => 'Beta',
        'birthdate' => '1991-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $divB->id,
        'department_id' => $deptB1->id,
        'position_id' => $pos->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empBravo1->id,
        'type' => 'Daily',
        'basic' => 850,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Employee 2 in Bravo Division > Zeta Department
    $empBravo2 = \App\Models\Employee::create([
        'firstname' => 'Zack',
        'lastname' => 'Zeta',
        'birthdate' => '1992-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $divB->id,
        'department_id' => $deptB2->id,
        'position_id' => $pos->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empBravo2->id,
        'type' => 'Daily',
        'basic' => 800,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    // Verify division and department headers are rendered
    $response->assertSee('Alpha Division');
    $response->assertSee('Bravo Division');
    $response->assertSee('Alpha Operations');
    $response->assertSee('Beta Department');
    $response->assertSee('Zeta Department');

    // Verify employees are rendered
    $response->assertSee('Adam Alpha');
    $response->assertSee('Boris Beta');
    $response->assertSee('Zack Zeta');

    // Verify division ordering: Alpha Division before Bravo Division
    $content = $response->getContent();
    $posDivA = strpos($content, 'Alpha Division');
    $posDivB = strpos($content, 'Bravo Division');
    expect($posDivA)->toBeLessThan($posDivB);

    // Verify department ordering within Bravo Division: Beta Department before Zeta Department
    $posDeptB1 = strpos($content, 'Beta Department');
    $posDeptB2 = strpos($content, 'Zeta Department');
    expect($posDeptB1)->toBeLessThan($posDeptB2);
});

it('displays connected payroll entries instead of eligible employees query when entries exist', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Dept', 'code' => 'DP']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'John',
        'lastname' => 'Doe',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => 15000,
        'gross_allowance' => 1000,
        'days' => 13,
        'net_basic' => 14000,
        'net_allowance' => 1000,
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    $response->assertSee('Payroll Entries');
    $response->assertSee('John Doe');
    $response->assertDontSee('Eligible Employees');
});

it('allows creating a payroll record with valid optional employment_status and rejects invalid statuses', function () {
    // 1. Valid status: Regular
    $response1 = $this->actingAs($this->user)->postJson('/api/payroll/create', [
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'employment_status' => 'Regular',
    ]);
    $response1->assertOk()->assertJson(['status' => 1]);
    $this->assertDatabaseHas('payroll_records', [
        'employee_rate_type' => 'monthly',
        'employment_status' => 'Regular',
    ]);

    // 2. Valid status: null/omitted
    $response2 = $this->actingAs($this->user)->postJson('/api/payroll/create', [
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'employment_status' => null,
    ]);
    $response2->assertOk()->assertJson(['status' => 1]);

    // 3. Invalid status: Resigned (only Regular, Probationary, Contractual allowed)
    $response3 = $this->actingAs($this->user)->postJson('/api/payroll/create', [
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'employment_status' => 'Resigned',
    ]);
    $response3->assertOk()->assertJson(['status' => -2]);
    expect($response3->json('data.employment_status'))->not->toBeEmpty();
});

it('filters eligible employees based on payroll record employment_status', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Engineering', 'code' => 'ENG']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    // Regular Employee
    $empRegular = \App\Models\Employee::create([
        'firstname' => 'Reginald',
        'lastname' => 'Regular',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empRegular->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Probationary Employee
    $empProbationary = \App\Models\Employee::create([
        'firstname' => 'Patrick',
        'lastname' => 'Probation',
        'birthdate' => '1992-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'PROB',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empProbationary->id,
        'type' => 'Monthly',
        'basic' => 25000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Contractual Employee
    $empContractual = \App\Models\Employee::create([
        'firstname' => 'Connie',
        'lastname' => 'Contract',
        'birthdate' => '1994-01-01',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'CONT',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2024-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empContractual->id,
        'type' => 'Monthly',
        'basic' => 20000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Case 1: Filtered by 'Regular'
    $recordReg = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'employment_status' => 'Regular',
        'status' => 'pending',
    ]);
    $respReg = $this->actingAs($this->user)->get("/payroll/{$recordReg->id}");
    $respReg->assertOk();
    $respReg->assertSee('Reginald Regular');
    $respReg->assertDontSee('Patrick Probation');
    $respReg->assertDontSee('Connie Contract');

    // Case 2: Filtered by 'Probationary'
    $recordProb = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'employment_status' => 'Probationary',
        'status' => 'pending',
    ]);
    $respProb = $this->actingAs($this->user)->get("/payroll/{$recordProb->id}");
    $respProb->assertOk();
    $respProb->assertDontSee('Reginald Regular');
    $respProb->assertSee('Patrick Probation');
    $respProb->assertDontSee('Connie Contract');

    // Case 3: Filtered by 'Contractual'
    $recordCont = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'employment_status' => 'Contractual',
        'status' => 'pending',
    ]);
    $respCont = $this->actingAs($this->user)->get("/payroll/{$recordCont->id}");
    $respCont->assertOk();
    $respCont->assertDontSee('Reginald Regular');
    $respCont->assertDontSee('Patrick Probation');
    $respCont->assertSee('Connie Contract');

    // Case 4: No employment_status filter (null) -> shows all three
    $recordAll = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'employment_status' => null,
        'status' => 'pending',
    ]);
    $respAll = $this->actingAs($this->user)->get("/payroll/{$recordAll->id}");
    $respAll->assertOk();
    $respAll->assertSee('Reginald Regular');
    $respAll->assertSee('Patrick Probation');
    $respAll->assertSee('Connie Contract');
});

it('can generate payroll entries for eligible employees when there are no overlaps', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Dept', 'code' => 'DP']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'John',
        'lastname' => 'Doe',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'allowance' => 2000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries");
    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Payroll entries generated successfully.',
    ]);

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => '30000.00',
        'gross_allowance' => '2000.00',
    ]);
});

it('rejects payroll entries generation when an employee has an overlapping payroll record entry', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Dept', 'code' => 'DP']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Jane',
        'lastname' => 'Smith',
        'birthdate' => '1990-01-01',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    $comp = \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'allowance' => 2000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // First payroll record and entry: Jan 1 to Jan 15
    $record1 = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $record1->id,
        'employee_id' => $employee->id,
        'employee_compensation_id' => $comp->id,
        'gross_basic' => 30000,
        'gross_allowance' => 2000,
        'days' => 15,
        'net_basic' => 30000,
        'net_allowance' => 2000,
    ]);

    // Second payroll record with overlapping dates: Jan 10 to Jan 20
    $record2 = PayrollRecord::create([
        'date_from' => '2026-01-10',
        'date_to' => '2026-01-20',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record2->id}/generate-entries");
    $response->assertStatus(422);
    $response->assertJson([
        'status' => -2,
        'message' => 'Cannot generate payroll: overlapping payroll entries detected for one or more employees.',
    ]);
    expect($response->json('conflicts'))->not->toBeEmpty();
    expect($response->json('conflicts.0'))->toContain('Jane Smith');
});

it('allows payroll entries generation when dates do not overlap', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Dept', 'code' => 'DP']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Alice',
        'lastname' => 'Wonderland',
        'birthdate' => '1990-01-01',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    $comp = \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'allowance' => 2000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // First payroll: Jan 1 to Jan 15
    $record1 = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $record1->id,
        'employee_id' => $employee->id,
        'employee_compensation_id' => $comp->id,
        'gross_basic' => 30000,
        'gross_allowance' => 2000,
        'days' => 15,
        'net_basic' => 30000,
        'net_allowance' => 2000,
    ]);

    // Second payroll: Jan 16 to Jan 31 (No overlap)
    $record2 = PayrollRecord::create([
        'date_from' => '2026-01-16',
        'date_to' => '2026-01-31',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record2->id}/generate-entries");
    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Payroll entries generated successfully.',
    ]);
});

it('renders rearranged columns with Employment Status after Position and Days input after Allowance on display page', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Operations', 'code' => 'OPS']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Developer', 'code' => 'DEV']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Clark',
        'lastname' => 'Kent',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Metropolis',
        'permanent_address' => 'Metropolis',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 45000,
        'allowance' => 5000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-04-01',
        'date_to' => '2026-04-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    $content = $response->getContent();

    // Verify header column ordering: Position < Employment Status < Basic Pay < Allowance < Regular Days < Overtime Days < Days < Net Basic < Net Overtime < Net Allowance < Gross Pay
    $posPosition = strpos($content, '<th>Position</th>');
    $posEmpStatus = strpos($content, 'Employment Status</th>');
    $posBasicPay = strpos($content, 'Basic Pay</th>');
    $posAllowance = strpos($content, 'Allowance</th>');
    $posRegularDays = strpos($content, 'Regular Days</th>');
    $posOvertimeDays = strpos($content, 'Overtime Days</th>');
    $posDays = strpos($content, 'Days Absent</th>');
    $posNetBasic = strpos($content, 'Net Basic</th>');
    $posNetOvertime = strpos($content, 'Net Overtime</th>');
    $posNetAllowance = strpos($content, 'Net Allowance</th>');
    $posGrossPay = strpos($content, 'Gross Pay</th>');

    expect($posPosition)->not->toBeFalse();
    expect($posEmpStatus)->not->toBeFalse();
    expect($posBasicPay)->not->toBeFalse();
    expect($posAllowance)->not->toBeFalse();
    expect($posRegularDays)->not->toBeFalse();
    expect($posOvertimeDays)->not->toBeFalse();
    expect($posDays)->not->toBeFalse();
    expect($posNetBasic)->not->toBeFalse();
    expect($posNetOvertime)->not->toBeFalse();
    expect($posNetAllowance)->not->toBeFalse();
    expect($posGrossPay)->not->toBeFalse();

    expect($posPosition)->toBeLessThan($posEmpStatus);
    expect($posEmpStatus)->toBeLessThan($posBasicPay);
    expect($posBasicPay)->toBeLessThan($posAllowance);
    expect($posAllowance)->toBeLessThan($posRegularDays);
    expect($posRegularDays)->toBeLessThan($posOvertimeDays);
    expect($posOvertimeDays)->toBeLessThan($posDays);
    expect($posDays)->toBeLessThan($posNetBasic);
    expect($posNetBasic)->toBeLessThan($posNetOvertime);
    expect($posNetOvertime)->toBeLessThan($posNetAllowance);
    expect($posNetAllowance)->toBeLessThan($posGrossPay);

    // Verify values rendered: Basic Pay (45,000.00), Allowance (5,000.00) and computed daily equivalents
    // With 313 working days per year: (45,000 * 12) / 313 = 1,725.24, (5,000 * 12) / 313 = 191.69
    // Hourly rates (8 hours/day): 1,725.24 / 8 = 215.65, 191.69 / 8 = 23.96
    $response->assertSee('45,000.00');
    $response->assertSee('5,000.00');
    $response->assertSee('Daily: 1,725.24');
    $response->assertSee('Daily: 191.69');
    $response->assertSee('Hourly: 215.65');
    $response->assertSee('Hourly: 23.96');

    // Net values based on 13 regular days (13 * 1,725.2396 = 22,428.12, 13 * 191.6933 = 2,492.01)
    $response->assertSee('22,428.12');
    $response->assertSee('2,492.01');

    // Verify Regular Days input is rendered for the employee with default calculated regular days (13)
    $response->assertSee('regular_days[' . $employee->id . ']');
    $response->assertSee('regular-days-input');
    $response->assertSee('value="13"', false);

    // Verify Overtime Days input is rendered for the employee with default value 0
    $response->assertSee('overtime_days[' . $employee->id . ']');
    $response->assertSee('overtime-days-input');

    // Verify Days input is rendered for the employee with daily and hourly data attributes
    $response->assertSee('days[' . $employee->id . ']');
    $response->assertSee('days-input');
    $response->assertSee('data-daily-basic');
    $response->assertSee('data-hourly-basic');
});

it('can generate payroll entries with custom days submitted from input fields for daily rate', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Logistics', 'code' => 'LOG']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Clerk', 'code' => 'CLK']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Bruce',
        'lastname' => 'Wayne',
        'birthdate' => '1988-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Gotham',
        'permanent_address' => 'Gotham',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Daily',
        'basic' => 800,
        'allowance' => 100,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $payload = [
        'days' => [
            $employee->id => 0.5,
        ],
    ];

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $response->assertOk();

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => '800.00',
        'gross_allowance' => '100.00',
        'days' => '0.50',
        'net_basic' => '10000.00',
        'net_allowance' => '1250.00',
    ]);
});

it('calculates net basic and net allowance for daily payroll pro-rata based on period excluding non-working days', function () {
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Sunday']), 'json');

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Operations', 'code' => 'OPS']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Technician', 'code' => 'TECH']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Pedro',
        'lastname' => 'Penduko',
        'birthdate' => '1995-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Daily',
        'basic' => 600,
        'allowance' => 50,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Period: Monday Jan 04, 2027 to Sunday Jan 10, 2027 (7 calendar days, 1 Sunday excluded -> 6 regular days)
    $record = PayrollRecord::create([
        'date_from' => '2027-01-04',
        'date_to' => '2027-01-10',
        'employee_rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    expect($record->calculateRegularDays())->toBe(6);

    // Case 1: 0 absences -> full 6 days paid (600 * 6 = 3600 basic, 50 * 6 = 300 allowance)
    $payload = [
        'days' => [
            $employee->id => 0,
        ],
    ];

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $response->assertOk();

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => '600.00',
        'gross_allowance' => '50.00',
        'days' => '0.00',
        'net_basic' => '3600.00',
        'net_allowance' => '300.00',
    ]);
});

it('calculates net basic and net allowance for bi-monthly payroll deducting absences from half-month base', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Engineering', 'code' => 'ENG']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Senior Dev', 'code' => 'SDEV']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Tony',
        'lastname' => 'Stark',
        'birthdate' => '1985-05-29',
        'gender' => 'M',
        'marital_status' => 'MARR',
        'current_address' => 'Malibu',
        'permanent_address' => 'Malibu',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2019-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 26000,
        'allowance' => 2600,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-06-01',
        'date_to' => '2026-06-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Input 2 days absent
    // Cutoff Basic: 26,000 / 2 = 13,000
    // Cutoff Allowance: 2,600 / 2 = 1,300
    // Daily Basic: (26,000 * 12) / 312 = 1,000
    // Daily Allowance: (2,600 * 12) / 312 = 100
    // Net Basic: 13,000 - (1,000 * 2) = 11,000
    // Net Allowance: 1,300 - (100 * 2) = 1,100
    $payload = [
        'days' => [
            $employee->id => 2,
        ],
    ];

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $response->assertOk();

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => '26000.00',
        'gross_allowance' => '2600.00',
        'days' => '2.00',
        'net_basic' => '11000.00',
        'net_allowance' => '1100.00',
    ]);

    $entry = \App\Models\PayrollEntry::where('payroll_record_id', $record->id)->first();
    expect($entry->gross_pay)->toBe(12100.00);
});

it('renders deduction columns based on priority order after gross pay', function () {
    // 1. Create deduction types with priorities
    $type1 = \App\Models\DeductionType::firstOrCreate(
        ['name' => 'Priority 1 SSS'],
        ['priority' => 1, 'is_active' => true, 'type' => 'Statutory']
    );
    $type2 = \App\Models\DeductionType::firstOrCreate(
        ['name' => 'Priority 2 PhilHealth'],
        ['priority' => 2, 'is_active' => true, 'type' => 'Statutory']
    );

    // 2. Create employee
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Engineering', 'code' => 'ENG']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Peter',
        'lastname' => 'Parker',
        'birthdate' => '1995-08-10',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Queens',
        'permanent_address' => 'Queens',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Give employee only Priority 1 deduction
    \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $type1->id,
        'type' => $type1->name,
        'amount_employee' => 500.00,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-07-01',
        'date_to' => '2026-07-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    $content = $response->getContent();

    // Verify ordering: Gross Pay < Priority 1 SSS < Priority 2 PhilHealth
    $posGrossPay = strpos($content, 'Gross Pay</th>');
    $posType1 = strpos($content, $type1->name . '</th>');
    $posType2 = strpos($content, $type2->name . '</th>');

    expect($posGrossPay)->not->toBeFalse();
    expect($posType1)->not->toBeFalse();
    expect($posType2)->not->toBeFalse();

    expect($posGrossPay)->toBeLessThan($posType1);
    expect($posType1)->toBeLessThan($posType2);

    // Verify amount for Priority 1 rendered
    $response->assertSee('500.00');
});

it('evaluates deduction formula using ScriptLite for deductions set to auto calculate on display and generation', function () {
    $type = \App\Models\DeductionType::create([
        'name' => 'Auto SSS Contribution',
        'type' => 'Statutory',
        'priority' => 1,
        'employee_formula' => 'Basic * 0.045',
        'employer_formula' => 'Basic * 0.095',
        'is_active' => true,
    ]);

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'IT', 'code' => 'IT']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Engineer', 'code' => 'ENG']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Miles',
        'lastname' => 'Morales',
        'birthdate' => '2000-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Brooklyn',
        'permanent_address' => 'Brooklyn',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2022-01-01',
        'created_by' => $this->user->id,
    ]);

    // Monthly Basic: 40,000
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 40000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Employee deduction set to auto calculate: true
    $empDed = \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $type->id,
        'type' => $type->name,
        'amount_employee' => 0.00,
        'auto_calculate_employee_share' => true,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-08-01',
        'date_to' => '2026-08-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // 1. Display test: 40,000 * 0.045 = 1,800.00
    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();
    $response->assertSee('Auto SSS Contribution');
    $response->assertSee('1,800.00');

    // 2. Generation test: generates payroll entry and payroll deduction record evaluated with ScriptLite
    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries");
    $genResponse->assertOk();

    $this->assertDatabaseHas('payroll_deductions', [
        'employee_deduction_id' => $empDed->id,
        'amount' => '1800.00',
    ]);
});

it('renders two columns with (Employee) and (Employer) when disable_employer_share is false and single column when true', function () {
    $typeDual = \App\Models\DeductionType::create([
        'name' => 'Dual SSS Contrib',
        'type' => 'Statutory',
        'priority' => 1,
        'disable_employer_share' => false,
        'is_active' => true,
    ]);

    $typeSingle = \App\Models\DeductionType::create([
        'name' => 'Uniform Loan',
        'type' => 'Internal',
        'priority' => 2,
        'disable_employer_share' => true,
        'is_active' => true,
    ]);

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Warehouse', 'code' => 'WH']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Gwen',
        'lastname' => 'Stacy',
        'birthdate' => '2001-02-02',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => 'Forest Hills',
        'permanent_address' => 'Forest Hills',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2023-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 35000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $typeDual->id,
        'type' => $typeDual->name,
        'amount_employee' => 1125.00,
        'amount_employer' => 2375.00,
        'status' => 'Active',
    ]);

    \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $typeSingle->id,
        'type' => $typeSingle->name,
        'amount_employee' => 300.00,
        'amount_employer' => 0.00,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    // Verify dual columns with identifiers
    $response->assertSee('Dual SSS Contrib (Employee)');
    $response->assertSee('Dual SSS Contrib (Employer)');

    // Verify single column without identifier
    $response->assertSee('Uniform Loan</th>', false);
    $response->assertDontSee('Uniform Loan (Employee)');
    $response->assertDontSee('Uniform Loan (Employer)');

    // Verify values rendered
    $response->assertSee('1,125.00');
    $response->assertSee('2,375.00');
    $response->assertSee('300.00');
});

it('evaluates deduction formula using NetBasic and NetAllowance in payroll display and generation', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');

    $type = \App\Models\DeductionType::create([
        'name' => 'Net Based Deduction',
        'type' => 'Statutory',
        'priority' => 1,
        'employee_formula' => 'NetBasic * 0.10',
        'employer_formula' => 'NetAllowance * 0.10',
        'disable_employer_share' => false,
        'is_active' => true,
    ]);

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'R&D', 'code' => 'RD']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Scientist', 'code' => 'SCI']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Otto',
        'lastname' => 'Octavius',
        'birthdate' => '1980-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Schenectady',
        'permanent_address' => 'Schenectady',
        'educational_attainment' => 'DR',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2021-01-01',
        'created_by' => $this->user->id,
    ]);

    // Monthly Basic: 50,000, Allowance: 10,000 -> bi-monthly cutoff basic: 25,000, cutoff allowance: 5,000
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 50000,
        'allowance' => 10000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $empDed = \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $type->id,
        'type' => $type->name,
        'amount_employee' => 0.00,
        'auto_calculate_employee_share' => true,
        'auto_calculate_employer_share' => true,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-10-01',
        'date_to' => '2026-10-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Display: NetBasic is 25,000 (50,000 / 2) -> 10% = 2,500.00
    // NetAllowance is 5,000 (10,000 / 2) -> 10% = 500.00
    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();
    $response->assertSee('2,500.00');
    $response->assertSee('500.00');

    // Generation: generates with NetBasic = 25,000 and NetAllowance = 5,000
    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries");
    $genResponse->assertOk();

    $this->assertDatabaseHas('payroll_deductions', [
        'employee_deduction_id' => $empDed->id,
        'amount' => '2500.00',
        'amount_employer' => '500.00',
    ]);
});

it('renders Net Pay as the last column deducting all employee share deductions from Gross Pay', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');

    $type1 = \App\Models\DeductionType::create([
        'name' => 'Govt SSS Contrib',
        'type' => 'Statutory',
        'priority' => 1,
        'disable_employer_share' => false,
        'is_active' => true,
    ]);

    $type2 = \App\Models\DeductionType::create([
        'name' => 'Salary Advance',
        'type' => 'Internal',
        'priority' => 2,
        'disable_employer_share' => true,
        'is_active' => true,
    ]);

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Finance', 'code' => 'FIN']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Analyst', 'code' => 'ANL']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Natasha',
        'lastname' => 'Romanoff',
        'birthdate' => '1984-11-22',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => 'Stalingrad',
        'permanent_address' => 'Stalingrad',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    // Monthly Basic: 30,000, Allowance: 2,000 -> bi-monthly cutoff basic: 15,000, cutoff allowance: 1,000 -> Gross Pay = 16,000.00
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'allowance' => 2000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Deduction 1: SSS EE = 900.00, ER = 1800.00
    \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $type1->id,
        'type' => $type1->name,
        'amount_employee' => 900.00,
        'amount_employer' => 1800.00,
        'status' => 'Active',
    ]);

    // Deduction 2: Advance EE = 600.00
    \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $type2->id,
        'type' => $type2->name,
        'amount_employee' => 600.00,
        'amount_employer' => 0.00,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-11-16',
        'date_to' => '2026-11-30',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // 1. Pre-generation check:
    // Gross Pay = 16,000.00
    // Total EE Deductions = 900 + 600 = 1,500.00 (ER 1800 is NOT deducted!)
    // Net Pay = 16,000 - 1,500 = 14,500.00
    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    $content = $response->getContent();

    // Verify Net Pay is after the deduction headers
    $posType2 = strpos($content, 'Salary Advance</th>');
    $posNetPay = strpos($content, 'Net Pay</th>');
    expect($posNetPay)->not->toBeFalse();
    expect($posType2)->toBeLessThan($posNetPay);

    // Verify calculated Net Pay and Grand Total are rendered
    $response->assertSee('14,500.00');
    $response->assertSee('Grand Total');

    // 2. Post-generation check:
    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries");
    $genResponse->assertOk();

    $entry = \App\Models\PayrollEntry::with('deductions')->where('payroll_record_id', $record->id)->first();
    expect($entry->gross_pay)->toBe(16000.00);
    expect($entry->total_employee_deductions)->toBe(1500.00);
    expect($entry->net_pay)->toBe(14500.00);

    // Display page with entries renders Net Pay and Grand Total
    $displayEntriesResponse = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $displayEntriesResponse->assertOk();
    $displayEntriesResponse->assertSee('14,500.00');
    $displayEntriesResponse->assertSee('Grand Total');
});

it('can exclude an employee from a pending payroll record', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Operations', 'code' => 'OPS']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'HR', 'code' => 'HR']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Test',
        'lastname' => 'ExclusionUser',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 20000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/exclude-employee/{$employee->id}");

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);
    expect($response->json('row_html'))->toBeString()->not->toBeEmpty();

    $this->assertDatabaseHas('payroll_record_exclusions', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'excluded_by' => $this->user->id,
    ]);
});

it('filters out excluded employees and shows them in the transparency section', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Operations', 'code' => 'OPS']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'HR', 'code' => 'HR']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $empIncluded = \App\Models\Employee::create([
        'firstname' => 'Included',
        'lastname' => 'Person',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empIncluded->id,
        'type' => 'Monthly',
        'basic' => 20000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $empExcluded = \App\Models\Employee::create([
        'firstname' => 'Excluded',
        'lastname' => 'Person',
        'birthdate' => '1990-01-01',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empExcluded->id,
        'type' => 'Monthly',
        'basic' => 22000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Exclude $empExcluded
    \App\Models\PayrollRecordExclusion::create([
        'payroll_record_id' => $record->id,
        'employee_id' => $empExcluded->id,
        'excluded_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    // Verify empIncluded is in the eligible inputs, but empExcluded is not in the days inputs
    $response->assertSee("name=\"days[{$empIncluded->id}]\"", false);
    $response->assertDontSee("name=\"days[{$empExcluded->id}]\"", false);

    // Verify empExcluded is displayed in the transparency section
    $response->assertSee('Removed Employees from Filter (Transparency Log)');
    $response->assertSee($empExcluded->full_name);
    $response->assertSee('Restore');

    // Generate entries and ensure empExcluded is not generated
    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries");
    $genResponse->assertOk();

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $empIncluded->id,
    ]);
    $this->assertDatabaseMissing('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $empExcluded->id,
    ]);
});

it('can restore an excluded employee to the payroll record filter', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Operations', 'code' => 'OPS']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'HR', 'code' => 'HR']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Restore',
        'lastname' => 'User',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 20000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    \App\Models\PayrollRecordExclusion::create([
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'excluded_by' => $this->user->id,
    ]);

    // Restore employee
    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/include-employee/{$employee->id}");
    $response->assertOk();
    $response->assertJson(['status' => 1]);
    expect($response->json('row_html'))->toBeString()->not->toBeEmpty();
    expect($response->json('department_name'))->toBe($department->name);

    $this->assertDatabaseMissing('payroll_record_exclusions', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
    ]);

    // Check display page has employee back in eligible days input
    $displayResponse = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $displayResponse->assertOk();
    $displayResponse->assertSee("name=\"days[{$employee->id}]\"", false);
});

it('prevents excluding or restoring employees once payroll entries are generated', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Operations', 'code' => 'OPS']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'HR', 'code' => 'HR']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Locked',
        'lastname' => 'User',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 20000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Generate entries
    $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries")->assertOk();

    // Attempt exclude
    $excludeResp = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/exclude-employee/{$employee->id}");
    $excludeResp->assertStatus(422);
    $excludeResp->assertJson(['status' => -1]);

    // Attempt include
    $includeResp = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/include-employee/{$employee->id}");
    $includeResp->assertStatus(422);
    $includeResp->assertJson(['status' => -1]);
});

it('renders deduction type checkboxes checked by default at the top of eligible employees', function () {
    \App\Models\DeductionType::truncate();
    $dt1 = \App\Models\DeductionType::create(['name' => 'SSS Contribution', 'status' => 'Active', 'priority' => 1]);
    $dt2 = \App\Models\DeductionType::create(['name' => 'PhilHealth', 'status' => 'Active', 'priority' => 2]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    // Verify checkbox section is present
    $response->assertSee('Active Deduction Types for this Payroll');
    $response->assertSee('SSS Contribution');
    $response->assertSee('PhilHealth');
    $response->assertSee("id=\"deduction_toggle_{$dt1->id}\"", false);
    $response->assertSee("id=\"deduction_toggle_{$dt2->id}\"", false);
    $response->assertSee("class=\"form-check-input deduction-type-toggle\"", false);
});

it('omits unchecked deduction types from being saved in database when generating payroll entries', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');
    \App\Models\DeductionType::truncate();
    $dt1 = \App\Models\DeductionType::create(['name' => 'SSS Contribution', 'status' => 'Active', 'priority' => 1]);
    $dt2 = \App\Models\DeductionType::create(['name' => 'PhilHealth', 'status' => 'Active', 'priority' => 2]);

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Operations', 'code' => 'OPS']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'HR', 'code' => 'HR']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Deduction',
        'lastname' => 'Tester',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $empDed1 = \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $dt1->id,
        'type' => $dt1->name,
        'amount_employee' => 500,
        'amount_employer' => 1000,
        'status' => 'Active',
    ]);

    $empDed2 = \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $dt2->id,
        'type' => $dt2->name,
        'amount_employee' => 300,
        'amount_employer' => 300,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Exclude PhilHealth ($dt2->id) via excluded_deduction_type_ids
    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", [
        'days' => [$employee->id => 0],
        'excluded_deduction_type_ids' => [$dt2->id],
    ]);

    $genResponse->assertOk();

    $entry = \App\Models\PayrollEntry::with('deductions')->where('payroll_record_id', $record->id)->first();
    expect($entry)->not->toBeNull();

    // Verify SSS ($dt1) IS saved in payroll_deductions
    $this->assertDatabaseHas('payroll_deductions', [
        'payroll_entry_id' => $entry->id,
        'employee_deduction_id' => $empDed1->id,
        'amount' => 500.00,
    ]);

    // Verify PhilHealth ($dt2) IS NOT saved in payroll_deductions
    $this->assertDatabaseMissing('payroll_deductions', [
        'payroll_entry_id' => $entry->id,
        'employee_deduction_id' => $empDed2->id,
    ]);

    // Verify net pay deduction only deducted SSS (500) and not PhilHealth (300)
    // Basic cutoff = 15,000. Net pay = 15,000 - 500 = 14,500.
    expect($entry->total_employee_deductions)->toBe(500.00);
    expect($entry->net_pay)->toBe(14500.00);
});

it('renders the overall grand total summary card for all columns before the excluded section', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Operations', 'code' => 'OPS']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'HR', 'code' => 'HR']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Summary',
        'lastname' => 'CardUser',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 40000,
        'allowance' => 4000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Exclude one employee to test relative placement before the excluded section
    $excludedEmp = \App\Models\Employee::create([
        'firstname' => 'Excluded',
        'lastname' => 'ForPlacement',
        'birthdate' => '1990-01-01',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\PayrollRecordExclusion::create([
        'payroll_record_id' => $record->id,
        'employee_id' => $excludedEmp->id,
        'excluded_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    // Verify grand total summary elements
    $response->assertSee('Overall Grand Total Summary');
    $response->assertSee('Total Employees');
    $response->assertSee('Item');
    $response->assertSee('Pay');
    $response->assertSee('Employee Share');
    $response->assertSee('Employer Share');
    $response->assertSee('Net Basic');
    $response->assertSee('Gross Pay');
    $response->assertSee('Grand Total');

    // Verify ordering: Overall Grand Total Summary appears BEFORE Removed Employees from Filter
    $content = $response->getContent();
    $posSummary = strpos($content, 'Overall Grand Total Summary');
    $posExcluded = strpos($content, 'Removed Employees from Filter (Transparency Log)');

    expect($posSummary)->not->toBeFalse();
    expect($posExcluded)->not->toBeFalse();
    expect($posSummary)->toBeLessThan($posExcluded);
});

it('uses Regular Days minus Absent Days as basis for net basic and net allowance when generating entries', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Sunday']), 'json');

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Logistics', 'code' => 'LOG']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Driver', 'code' => 'DRV']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Clark',
        'lastname' => 'Kent',
        'birthdate' => '1988-06-18',
        'gender' => 'M',
        'marital_status' => 'MARR',
        'current_address' => 'Metropolis',
        'permanent_address' => 'Metropolis',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2021-01-01',
        'created_by' => $this->user->id,
    ]);

    // Monthly Basic: 26,000 (Daily = 1,000), Allowance: 2,600 (Daily = 100)
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 26000,
        'allowance' => 2600,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Period with 13 regular days (Dec 1 to Dec 15, 2026)
    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Case 1: Custom regular days = 10, absent days = 2 -> Effective days = 8
    // Net Basic = 8 * 1,000 = 8,000
    // Net Allowance = 8 * 100 = 800
    $payload = [
        'regular_days' => [
            $employee->id => 10,
        ],
        'days' => [
            $employee->id => 2,
        ],
    ];

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $response->assertOk();

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => '26000.00',
        'gross_allowance' => '2600.00',
        'days' => '2.00',
        'net_basic' => '8000.00',
        'net_allowance' => '800.00',
    ]);

    $entry = \App\Models\PayrollEntry::where('payroll_record_id', $record->id)->first();
    expect($entry->gross_pay)->toBe(8800.00);
});

it('applies Overtime Days only to Net Basic Pay while Net Allowance remains unaffected', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Sunday']), 'json');

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Logistics', 'code' => 'LOG']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Operator', 'code' => 'OPR']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Bruce',
        'lastname' => 'Wayne',
        'birthdate' => '1980-02-19',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Gotham',
        'permanent_address' => 'Gotham',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    // Monthly Basic: 26,000 (Daily = 1,000), Allowance: 2,600 (Daily = 100)
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 26000,
        'allowance' => 2600,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Regular Days = 10, Overtime Days = 3, Absent Days = 2
    // Net Basic Pay: (10 + 3 - 2) * 1,000 = 11,000.00
    // Net Allowance: (10 - 2) * 100 = 800.00 (Overtime Days does NOT affect Allowance!)
    $payload = [
        'regular_days' => [
            $employee->id => 10,
        ],
        'overtime_days' => [
            $employee->id => 3,
        ],
        'days' => [
            $employee->id => 2,
        ],
    ];

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $response->assertOk();

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => '26000.00',
        'gross_allowance' => '2600.00',
        'days' => '2.00',
        'net_basic' => '8000.00',
        'net_overtime' => '3000.00',
        'net_allowance' => '800.00',
    ]);

    $entry = \App\Models\PayrollEntry::where('payroll_record_id', $record->id)->first();
    // Gross Pay = 8,000 + 3,000 + 800 = 11,800.00
    expect($entry->gross_pay)->toBe(11800.00);
});

it('renders input field and allows increasing deduction amount when enable_exceed_employee is true', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Sunday']), 'json');

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Logistics', 'code' => 'LOG']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Operator', 'code' => 'OPR']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Tony',
        'lastname' => 'Stark',
        'birthdate' => '1970-05-29',
        'gender' => 'M',
        'marital_status' => 'MARR',
        'current_address' => 'Malibu',
        'permanent_address' => 'Malibu',
        'educational_attainment' => 'DR',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'allowance' => 0,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $dt = \App\Models\DeductionType::create([
        'name' => 'Custom SSS Extra',
        'type' => 'Statutory',
        'priority' => 1,
        'disable_employer_share' => false,
        'enable_exceed_employee' => true,
        'enable_exceed_employer' => true,
        'is_active' => true,
    ]);

    $empDed = \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $dt->id,
        'type' => $dt->name,
        'amount_employee' => 500.00,
        'amount_employer' => 1000.00,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // 1. Verify input field is rendered with min and original amount 500
    $displayResponse = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $displayResponse->assertOk();
    $displayResponse->assertSee('custom-deduction-input');
    $displayResponse->assertSee('min="500"', false);

    // 2. Case A: Submit increased employee deduction (e.g. 750 instead of 500) and employer (1500 instead of 1000)
    $payload = [
        'custom_deductions' => [
            $employee->id => [
                $dt->id => [
                    'employee' => 750.00,
                    'employer' => 1500.00,
                ],
            ],
        ],
    ];

    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $genResponse->assertOk();

    $this->assertDatabaseHas('payroll_deductions', [
        'employee_deduction_id' => $empDed->id,
        'amount' => 750.00,
        'amount_employer' => 1500.00,
    ]);

    $entry = \App\Models\PayrollEntry::where('payroll_record_id', $record->id)->first();
    // Net Basic = 15,000, Deduction = 750 -> Net Pay = 14,250
    expect($entry->total_employee_deductions)->toBe(750.00);
    expect($entry->net_pay)->toBe(14250.00);
});

it('prevents custom deduction from going lower than original configured value', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Sunday']), 'json');

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div 1', 'code' => 'D1']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Logistics', 'code' => 'LOG']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Operator', 'code' => 'OPR']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Peter',
        'lastname' => 'Parker',
        'birthdate' => '2001-08-10',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Queens',
        'permanent_address' => 'Queens',
        'educational_attainment' => 'HS',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'allowance' => 0,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $dt = \App\Models\DeductionType::create([
        'name' => 'Strict Minimum Deduction',
        'type' => 'Internal',
        'priority' => 1,
        'disable_employer_share' => true,
        'enable_exceed_employee' => true,
        'is_active' => true,
    ]);

    $empDed = \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $dt->id,
        'type' => $dt->name,
        'amount_employee' => 600.00,
        'amount_employer' => 0.00,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Attempt to submit lower deduction (e.g. 400 when configured is 600)
    $payload = [
        'custom_deductions' => [
            $employee->id => [
                $dt->id => [
                    'employee' => 400.00,
                ],
            ],
        ],
    ];

    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $genResponse->assertOk();

    // Verify it clamped / defaulted to original 600.00 instead of accepting 400.00
    $this->assertDatabaseHas('payroll_deductions', [
        'employee_deduction_id' => $empDed->id,
        'amount' => 600.00,
    ]);
});

it('renders system registry transparency variables and calculated regular days in the top section', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '313', 'integer');
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Sunday']), 'json');

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    // Verify System Registry transparency labels and values
    $response->assertSee('Working Days / Year');
    $response->assertSee('313');
    $response->assertSee('Non-Working Days');
    $response->assertSee('Sunday');
    $response->assertSee('Calculated Regular Days');
    $response->assertSee('13 Days');
});

it('captures registry snapshot upon generating entries and protects record from future registry changes', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '313', 'integer');
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Sunday']), 'json');

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Operations', 'code' => 'OPS']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'HR', 'code' => 'HR']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Snap',
        'lastname' => 'User',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 20000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Generate entries
    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries");
    $genResponse->assertOk();

    // Verify record was updated with registry snapshot and status is Pending
    $record->refresh();
    expect($record->status)->toBe('Pending');
    expect($record->registry_snapshot)->toBeArray();
    expect($record->registry_snapshot['WORKING_DAYS_PER_YEAR'])->toEqual(313);
    expect($record->registry_snapshot['NON_WORKING_DAYS'])->toContain('Sunday');

    // Change the live system registry values
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '250', 'integer');
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Saturday', 'Sunday']), 'json');

    // The record should continue to compute regular days and render using the snapshot!
    expect($record->calculateRegularDays())->toBe(13); // Dec 1-15 2026 has 2 Sundays (15 - 2 = 13)

    $displayResponse = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $displayResponse->assertOk();
    $displayResponse->assertSee('313');
    $displayResponse->assertDontSee('250');
    $displayResponse->assertSee('13 Days');
});

it('captures toggle data and deduction column flags in snapshot upon generating entries and protects columns from master data changes', function () {
    \App\Models\DeductionType::truncate();

    $dt1 = \App\Models\DeductionType::create([
        'name' => 'Original Dual SSS',
        'type' => 'Statutory',
        'priority' => 1,
        'disable_employer_share' => false,
        'enable_exceed_employee' => true,
        'enable_exceed_employer' => false,
        'is_active' => true,
    ]);

    $dt2 = \App\Models\DeductionType::create([
        'name' => 'Uniform Allowance Deduction',
        'type' => 'Internal',
        'priority' => 2,
        'disable_employer_share' => true,
        'enable_exceed_employee' => false,
        'enable_exceed_employer' => false,
        'is_active' => true,
    ]);

    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Operations', 'code' => 'OPS']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'HR', 'code' => 'HR']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Snapshot',
        'lastname' => 'ColTester',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $dt1->id,
        'type' => $dt1->name,
        'amount_employee' => 900,
        'amount_employer' => 1800,
        'status' => 'Active',
    ]);

    \App\Models\EmployeeDeduction::create([
        'employee_id' => $employee->id,
        'deduction_type_id' => $dt2->id,
        'type' => $dt2->name,
        'amount_employee' => 200,
        'amount_employer' => 0,
        'status' => 'Active',
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Generate entries while toggling OFF $dt2 (Uniform) and toggling ON $dt1 (SSS)
    $genResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", [
        'excluded_deduction_type_ids' => [$dt2->id],
        'deduction_toggles' => [
            $dt1->id => true,
            $dt2->id => false,
        ],
    ]);
    $genResponse->assertOk();

    $record->refresh();

    // 1. Verify snapshot contains toggle data and column flags
    $snapshot = $record->registry_snapshot;
    expect($snapshot)->toBeArray();
    expect($snapshot['deduction_toggles'][$dt1->id])->toBeTrue();
    expect($snapshot['deduction_toggles'][$dt2->id])->toBeFalse();
    expect($snapshot['excluded_deduction_type_ids'])->toContain($dt2->id);
    expect($snapshot['included_deduction_type_ids'])->toContain($dt1->id);

    // Verify column flags stored in snapshot
    expect($snapshot['column_flags'][$dt1->id]['disable_employer_share'])->toBeFalse();
    expect($snapshot['column_flags'][$dt1->id]['enable_exceed_employee'])->toBeTrue();
    expect($snapshot['column_flags'][$dt1->id]['is_toggled'])->toBeTrue();
    expect($snapshot['column_flags'][$dt2->id]['disable_employer_share'])->toBeTrue();
    expect($snapshot['column_flags'][$dt2->id]['is_toggled'])->toBeFalse();
    expect($snapshot['column_flags']['standard'])->toBeArray();
    expect($snapshot['column_flags']['standard']['days']['visible'])->toBeTrue();

    // 2. Now alter master data:
    // Change $dt1 in master data to single column (disable_employer_share = true) and rename it
    $dt1->update([
        'name' => 'Altered Live SSS',
        'disable_employer_share' => true,
    ]);

    // Create a brand new deduction type that did NOT exist when payroll was generated
    $dt3 = \App\Models\DeductionType::create([
        'name' => 'Brand New Deduction Later',
        'type' => 'Statutory',
        'priority' => 0,
        'disable_employer_share' => true,
        'is_active' => true,
    ]);

    // Delete or deactivate $dt2
    $dt2->delete();

    // 3. Display page with generated entries should render columns based on the SNAPSHOT!
    $displayResponse = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $displayResponse->assertOk();

    // Must still render Dual SSS (Employee) and (Employer) because the snapshot preserved disable_employer_share = false!
    $displayResponse->assertSee('Original Dual SSS (Employee)');
    $displayResponse->assertSee('Original Dual SSS (Employer)');
    $displayResponse->assertDontSee('Altered Live SSS');

    // Must NOT render the newly created deduction type ($dt3) because it was not in the snapshot!
    $displayResponse->assertDontSee('Brand New Deduction Later');

    // Must NOT render Uniform column in the table headers because it was toggled OFF!
    $content = $displayResponse->getContent();
    // In table headers, Uniform should not appear
    expect(strpos($content, '<th class="text-end pe-2 text-danger" style="white-space: nowrap;">Uniform Allowance Deduction</th>'))->toBeFalse();

    // Verify snapshot badge section renders in the record info card
    $displayResponse->assertSee('Snapshotted Column Deductions & Flags');
    $displayResponse->assertSee('Original Dual SSS');
    $displayResponse->assertSee('(Dual: EE+ER)');
    $displayResponse->assertSee('(Excluded)');
});

it('replicates division and department grouping and alphabetical ordering in pending display view when entries exist', function () {
    $divB = \App\Models\Division::create(['name' => 'Bravo Division Entries', 'code' => 'DIV_BE']);
    $divA = \App\Models\Division::create(['name' => 'Alpha Division Entries', 'code' => 'DIV_AE']);

    $deptB2 = \App\Models\Department::create(['division_id' => $divB->id, 'name' => 'Zeta Operations', 'code' => 'ZETA_E']);
    $deptB1 = \App\Models\Department::create(['division_id' => $divB->id, 'name' => 'Beta Logistics', 'code' => 'BETA_E']);
    $deptA1 = \App\Models\Department::create(['division_id' => $divA->id, 'name' => 'Alpha Finance', 'code' => 'A_FIN_E']);

    $pos = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $deptA1->id, 'name' => 'Staff', 'code' => 'STF_E']);

    $createEmp = function ($first, $last, $divId, $deptId) use ($pos) {
        return \App\Models\Employee::create([
            'firstname' => $first,
            'lastname' => $last,
            'birthdate' => '1990-01-01',
            'gender' => 'M',
            'marital_status' => 'SING',
            'current_address' => '123 St',
            'permanent_address' => '123 St',
            'educational_attainment' => 'BD',
            'division_id' => $divId,
            'department_id' => $deptId,
            'position_id' => $pos->id,
            'employment_status' => 'REGU',
            'duty_status' => 'ONDU',
            'employment_start_date' => '2020-01-01',
            'created_by' => $this->user->id,
        ]);
    };

    // Alpha Division > Alpha Finance: Adam Alpha
    $empAlpha = $createEmp('Adam', 'Alpha', $divA->id, $deptA1->id);

    // Bravo Division > Beta Logistics: Zoe Beta, Alice Beta, Bob Beta
    $empZoe = $createEmp('Zoe', 'Beta', $divB->id, $deptB1->id);
    $empAlice = $createEmp('Alice', 'Beta', $divB->id, $deptB1->id);
    $empBob = $createEmp('Bob', 'Beta', $divB->id, $deptB1->id);

    // Bravo Division > Zeta Operations: David Zeta
    $empDavid = $createEmp('David', 'Zeta', $divB->id, $deptB2->id);

    $record = PayrollRecord::create([
        'date_from' => '2026-04-01',
        'date_to' => '2026-04-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_PENDING,
    ]);

    foreach ([$empAlpha, $empZoe, $empAlice, $empBob, $empDavid] as $emp) {
        \App\Models\PayrollEntry::create([
            'payroll_record_id' => $record->id,
            'employee_id' => $emp->id,
            'gross_basic' => 15000,
            'gross_allowance' => 1000,
            'days' => 13,
            'net_basic' => 14000,
            'net_allowance' => 1000,
        ]);
    }

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();

    // Verify division and department headers are rendered
    $response->assertSee('Alpha Division Entries');
    $response->assertSee('Bravo Division Entries');
    $response->assertSee('Alpha Finance');
    $response->assertSee('Beta Logistics');
    $response->assertSee('Zeta Operations');

    // Verify all employee entries are rendered
    $response->assertSee('Adam Alpha');
    $response->assertSee('Alice Beta');
    $response->assertSee('Bob Beta');
    $response->assertSee('Zoe Beta');
    $response->assertSee('David Zeta');

    $content = $response->getContent();

    // 1. Division alphabetical ordering: Alpha Division Entries appears before Bravo Division Entries
    $posDivA = strpos($content, 'Alpha Division Entries');
    $posDivB = strpos($content, 'Bravo Division Entries');
    expect($posDivA)->toBeLessThan($posDivB);

    // 2. Department alphabetical ordering within Bravo Division: Beta Logistics appears before Zeta Operations
    $posDeptBeta = strpos($content, 'Beta Logistics');
    $posDeptZeta = strpos($content, 'Zeta Operations');
    expect($posDeptBeta)->toBeLessThan($posDeptZeta);

    // 3. Employee entry alphabetical ordering within Beta Logistics: Alice < Bob < Zoe
    $posAlice = strpos($content, 'Alice Beta');
    $posBob = strpos($content, 'Bob Beta');
    $posZoe = strpos($content, 'Zoe Beta');
    expect($posAlice)->toBeLessThan($posBob);
    expect($posBob)->toBeLessThan($posZoe);
});

it('proactively displays overlap warning banner and inline conflict badge for employees with overlapping payroll entries on DRAFT display view', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div Overlap', 'code' => 'DIV_OVL']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Dept Overlap', 'code' => 'DEP_OVL']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF_OVL']);

    // Employee 1: will have conflict
    $empWithConflict = \App\Models\Employee::create([
        'firstname' => 'Conflict',
        'lastname' => 'User',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empWithConflict->id,
        'type' => 'Daily',
        'basic' => 800,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Employee 2: clean, no conflict
    $empClean = \App\Models\Employee::create([
        'firstname' => 'Clean',
        'lastname' => 'User',
        'birthdate' => '1992-01-01',
        'gender' => 'F',
        'marital_status' => 'SING',
        'current_address' => '456 St',
        'permanent_address' => '456 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $empClean->id,
        'type' => 'Daily',
        'basic' => 900,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    // Payroll #1: Dec 01 to Dec 15 with generated entry for Conflict User
    $payroll1 = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_PENDING,
    ]);
    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $payroll1->id,
        'employee_id' => $empWithConflict->id,
        'gross_basic' => 10000,
        'gross_allowance' => 500,
        'days' => 13,
        'net_basic' => 9500,
        'net_allowance' => 500,
    ]);

    // Payroll #2: Dec 14 to Dec 18 (overlaps with Payroll #1 on Dec 14-15), in DRAFT status
    $payroll2 = PayrollRecord::create([
        'date_from' => '2026-12-14',
        'date_to' => '2026-12-18',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$payroll2->id}");
    $response->assertOk();

    // 1. Verify warning banner appears
    $response->assertSee('Period Overlap Detected:');
    $response->assertSee('1 employee in this list already has generated entries in another payroll record overlapping this period');

    // 2. Verify inline conflict badge appears for Conflict User
    $response->assertSee("Overlap: Payroll #{$payroll1->id} (Dec 01, 2026 - Dec 15, 2026)");

    // 3. Verify clean user does NOT show conflict badge
    $content = $response->getContent();
    expect(strpos($content, 'Conflict User'))->not->toBeFalse();
    expect(strpos($content, 'Clean User'))->not->toBeFalse();

    // Row for clean user should not contain overlap badge
    $cleanUserSection = substr($content, strpos($content, 'Clean User'), 300);
    expect(strpos($cleanUserSection, 'Overlap: Payroll'))->toBeFalse();
});

it('allows updating payroll record filters while in DRAFT status', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'employment_status' => null,
        'status' => PayrollRecord::STATUS_DRAFT,
        'created_by' => $this->user->id,
    ]);

    $payload = [
        'date_from' => '2026-05-05',
        'date_to' => '2026-05-20',
        'rate_type' => 'monthly',
        'pay_type' => '13th Month',
        'employment_status' => 'Probationary',
    ];

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/update-filters", $payload);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Payroll record filters updated successfully.',
    ]);

    $record->refresh();
    expect($record->date_from->format('Y-m-d'))->toBe('2026-05-05');
    expect($record->date_to->format('Y-m-d'))->toBe('2026-05-20');
    expect($record->rate_type)->toBe('monthly');
    expect($record->pay_type)->toBe('13th Month');
    expect($record->employment_status)->toBe('Probationary');

    $this->assertDatabaseHas('payroll_records', [
        'id' => $record->id,
        'employee_rate_type' => 'monthly',
        'pay_type' => '13th Month',
        'employment_status' => 'Probationary',
    ]);
});

it('validates fields when updating payroll record filters', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    // date_to before date_from
    $response1 = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/update-filters", [
        'date_from' => '2026-05-15',
        'date_to' => '2026-05-01',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
    ]);
    $response1->assertStatus(422)->assertJson(['status' => -2]);
    expect($response1->json('data.date_to'))->not->toBeEmpty();

    // Invalid pay type
    $response2 = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/update-filters", [
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'daily',
        'pay_type' => 'InvalidPayType',
    ]);
    $response2->assertStatus(422)->assertJson(['status' => -2]);
    expect($response2->json('data.pay_type'))->not->toBeEmpty();

    // Invalid employment status
    $response3 = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/update-filters", [
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'employment_status' => 'NonExistentStatus',
    ]);
    $response3->assertStatus(422)->assertJson(['status' => -2]);
    expect($response3->json('data.employment_status'))->not->toBeEmpty();
});

it('prevents updating payroll record filters if entries already exist or record is not in DRAFT', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_PENDING,
    ]);

    // 1. Blocked because status is PENDING
    $response1 = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/update-filters", [
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
    ]);
    $response1->assertStatus(422)->assertJson([
        'status' => -1,
        'message' => 'Cannot update payroll record filters: payroll entries have already been generated or record is not in draft.',
    ]);

    // 2. Blocked because entries exist even if status were draft
    $record->update(['status' => PayrollRecord::STATUS_DRAFT]);
    $employee = \App\Models\Employee::create([
        'firstname' => 'Test',
        'lastname' => 'Emp',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => 10000,
        'gross_allowance' => 0,
        'days' => 10,
        'net_basic' => 10000,
        'net_allowance' => 0,
    ]);

    $response2 = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/update-filters", [
        'date_from' => '2026-05-01',
        'date_to' => '2026-05-15',
        'rate_type' => 'daily',
        'pay_type' => 'Regular',
    ]);
    $response2->assertStatus(422)->assertJson([
        'status' => -1,
        'message' => 'Cannot update payroll record filters: payroll entries have already been generated or record is not in draft.',
    ]);
});

it('renders Edit Filters button and modal on DRAFT display view and hides it when entries exist', function () {
    $draftRecord = PayrollRecord::create([
        'date_from' => '2026-06-01',
        'date_to' => '2026-06-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    // In DRAFT without entries: Edit Filters button and modal are visible
    $responseDraft = $this->actingAs($this->user)->get("/payroll/{$draftRecord->id}");
    $responseDraft->assertOk();
    $responseDraft->assertSee('Edit Filters');
    $responseDraft->assertSee('editPayrollRecordModal');

    // Create an entry so it has entries
    $employee = \App\Models\Employee::create([
        'firstname' => 'Entry',
        'lastname' => 'User',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $draftRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 15000,
        'gross_allowance' => 0,
        'days' => 12,
        'net_basic' => 15000,
        'net_allowance' => 0,
    ]);
    $draftRecord->update(['status' => PayrollRecord::STATUS_PENDING]);

    // In Pending with entries: Edit Filters button is NOT visible
    $responsePending = $this->actingAs($this->user)->get("/payroll/{$draftRecord->id}");
    $responsePending->assertOk();
    $responsePending->assertDontSee('Edit Filters');
    $responsePending->assertDontSee('editPayrollRecordModal');
});

it('allows printing a payroll record even on DRAFT status without entries', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div Draft Print', 'code' => 'DIV_DPRN']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Dept Draft Print', 'code' => 'DEP_DPRN']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF_DPRN']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Draft',
        'lastname' => 'Printer',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 25000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-07-01',
        'date_to' => '2026-07-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}/print");
    $response->assertOk();
    $response->assertViewIs('payroll.print');

    // 1. Verifies draft preview text
    $response->assertSee('(Draft Preview)');
    $response->assertSee('Draft Printer');

    // 2. Verifies registry keys used are displayed
    $response->assertSee('Registry Keys Used:');
    $response->assertSee('WORKING_DAYS_PER_YEAR');
    $response->assertSee('NON_WORKING_DAYS');
    $response->assertSee('LEAVES_PER_YEAR');
    $response->assertSee('CALCULATED_REGULAR_DAYS');

    // 3. Verifies no vertical lines in table styles
    $response->assertSee('border-left: none !important;', false);
    $response->assertSee('border-right: none !important;', false);
});

it('renders dedicated print view with landscape styling, no vertical lines, and registry keys when printing payroll record with entries', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div Print', 'code' => 'DIV_PRN']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Dept Print', 'code' => 'DEP_PRN']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Staff', 'code' => 'STF_PRN']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Print',
        'lastname' => 'Tester',
        'birthdate' => '1990-01-01',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => '123 St',
        'permanent_address' => '123 St',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-07-01',
        'date_to' => '2026-07-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_PENDING,
    ]);

    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => 20000,
        'gross_allowance' => 1500,
        'days' => 13,
        'net_basic' => 19000,
        'net_overtime' => 500,
        'net_allowance' => 1500,
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}/print");
    $response->assertOk();
    $response->assertViewIs('payroll.print');

    // Check landscape, 11px font, and no vertical lines
    $response->assertSee('size: landscape;', false);
    $response->assertSee('font-size: 11px;', false);
    $response->assertSee('border-left: none !important;', false);
    $response->assertSee('border-right: none !important;', false);
    $response->assertSee('padding-right: 14px !important;', false);

    // Check registry keys
    $response->assertSee('Registry Keys Used:');
    $response->assertSee('WORKING_DAYS_PER_YEAR');
    $response->assertSee('NON_WORKING_DAYS');

    // Check employee and metadata
    $response->assertSee('Print Tester');
    $response->assertSee('Payroll Sheet - Regular');
    $response->assertSee('Overall Grand Total Summary');
    $response->assertSee('SUB TOTAL');
});

it('renders Print button on the payroll display view even when in DRAFT status', function () {
    $draftRecord = PayrollRecord::create([
        'date_from' => '2026-08-01',
        'date_to' => '2026-08-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$draftRecord->id}");
    $response->assertOk();
    $response->assertSee(route('payroll.print', $draftRecord->id));
    $response->assertSee('Print');
});

it('renders columns reflecting payroll record view in both draft and generated print view', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div TestCol', 'code' => 'DTC']);
    $department = \App\Models\Department::first() ?? \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Dept TestCol', 'code' => 'DPTC']);
    $position = \App\Models\Position::first() ?? \App\Models\Position::create(['department_id' => $department->id, 'name' => 'Engineer', 'code' => 'ENG']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Col',
        'lastname' => 'Check',
        'birthdate' => '1992-05-10',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Test',
        'permanent_address' => 'Test',
        'educational_attainment' => 'BD',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2021-01-01',
        'created_by' => $this->user->id,
    ]);

    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000,
        'allowance' => 2000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $draftRecord = PayrollRecord::create([
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    $draftResponse = $this->actingAs($this->user)->get("/payroll/{$draftRecord->id}/print");
    $draftResponse->assertOk();
    $draftHtml = $draftResponse->getContent();

    // Verify draft columns matching payroll record view
    expect($draftHtml)->toContain('Position');
    expect($draftHtml)->toContain('Employment Status');
    expect($draftHtml)->toContain('Basic Pay');
    expect($draftHtml)->toContain('Allowance');
    expect($draftHtml)->toContain('Regular Days');
    expect($draftHtml)->toContain('Overtime Days');
    expect($draftHtml)->toContain('Days Absent');
    expect($draftHtml)->toContain('Net Basic');
    expect($draftHtml)->toContain('Net Overtime');
    expect($draftHtml)->toContain('Net Allowance');
    expect($draftHtml)->toContain('Gross Pay');
    expect($draftHtml)->toContain('Taxable Income');
    expect($draftHtml)->toContain('Total Net Overtime');
    expect($draftHtml)->toContain('Total Taxable Income');

    // Test generated entries print view
    $generatedRecord = PayrollRecord::create([
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_PENDING,
    ]);

    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $generatedRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 30000,
        'gross_allowance' => 2000,
        'days' => 13,
        'net_basic' => 28000,
        'net_overtime' => 1500,
        'net_allowance' => 2000,
        'gross_pay' => 31500,
        'taxable_income' => 30000,
        'net_pay' => 27000,
    ]);

    $genResponse = $this->actingAs($this->user)->get("/payroll/{$generatedRecord->id}/print");
    $genResponse->assertOk();
    $genHtml = $genResponse->getContent();

    // Verify generated entries columns matching payroll record view
    expect($genHtml)->toContain('Gross Basic');
    expect($genHtml)->toContain('Gross Allowance');
    expect($genHtml)->toContain('Days Absent');
    expect($genHtml)->toContain('Net Basic');
    expect($genHtml)->toContain('Net Overtime');
    expect($genHtml)->toContain('Net Allowance');
    expect($genHtml)->toContain('Gross Pay');
    expect($genHtml)->toContain('Taxable Income');
    expect($genHtml)->toContain('Total Taxable Income');
    expect($genHtml)->toContain('Total Net Overtime');
});

it('allows creating and updating a payroll record with calculation_type', function () {
    $response = $this->actingAs($this->user)->postJson('/api/payroll/create', [
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-15',
        'rate_type' => 'monthly',
        'calculation_type' => 'Bimonthly',
        'pay_type' => 'Regular',
    ]);

    $response->assertOk();
    $recordId = $response->json('data.id');

    $this->assertDatabaseHas('payroll_records', [
        'id' => $recordId,
        'calculation_type' => 'Bimonthly',
    ]);

    // Update filters to Monthly
    $updateResponse = $this->actingAs($this->user)->postJson("/api/payroll/{$recordId}/update-filters", [
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-15',
        'rate_type' => 'monthly',
        'calculation_type' => 'Monthly',
        'pay_type' => 'Regular',
    ]);

    $updateResponse->assertOk();
    $this->assertDatabaseHas('payroll_records', [
        'id' => $recordId,
        'calculation_type' => 'Monthly',
    ]);
});

it('computes entries based on Bimonthly and stores half_basic and half_allowance', function () {
    \App\Models\SystemRegistry::set('WORKING_DAYS_PER_YEAR', '312', 'integer');
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div Test', 'code' => 'DIV_T']);
    $dept = \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Bimonthly Dept', 'code' => 'BIM_D']);
    $pos = \App\Models\Position::create(['department_id' => $dept->id, 'name' => 'Bimonthly Pos', 'code' => 'BIM_P']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Peter',
        'lastname' => 'Parker',
        'birthdate' => '1995-08-10',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Queens',
        'permanent_address' => 'Queens',
        'educational_attainment' => 'BD',
        'department_id' => $dept->id,
        'position_id' => $pos->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    // Basic: 31,200, Allowance: 3,120
    // Daily Basic: (31200 * 12) / 312 = 1,200
    // Daily Allowance: (3120 * 12) / 312 = 120
    // Half Basic: 15,600
    // Half Allowance: 1,560
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 31200,
        'allowance' => 3120,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-15',
        'rate_type' => 'monthly',
        'calculation_type' => 'Bimonthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // 1 day absent
    // Net Basic: 15,600 - 1,200 = 14,400
    // Net Allowance: 1,560 - 120 = 1,440
    $payload = [
        'days' => [
            $employee->id => 1,
        ],
    ];

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $response->assertOk();

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => '31200.00',
        'half_basic' => '15600.00',
        'gross_allowance' => '3120.00',
        'half_allowance' => '1560.00',
        'days' => '1.00',
        'net_basic' => '14400.00',
        'net_allowance' => '1440.00',
    ]);

    // Verify UI view displays Half-Basic and Half-Allowance headers
    $displayResponse = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $displayResponse->assertOk();
    $displayResponse->assertSee('Half-Basic');
    $displayResponse->assertSee('Half-Allowance');
});

it('computes entries based on Monthly calculation type without regular days column', function () {
    $division = \App\Models\Division::first() ?? \App\Models\Division::create(['name' => 'Div Test', 'code' => 'DIV_T']);
    $dept = \App\Models\Department::create(['division_id' => $division->id, 'name' => 'Monthly Dept', 'code' => 'MON_D']);
    $pos = \App\Models\Position::create(['department_id' => $dept->id, 'name' => 'Monthly Pos', 'code' => 'MON_P']);

    $employee = \App\Models\Employee::create([
        'firstname' => 'Bruce',
        'lastname' => 'Banner',
        'birthdate' => '1980-12-18',
        'gender' => 'M',
        'marital_status' => 'SING',
        'current_address' => 'Dayton',
        'permanent_address' => 'Dayton',
        'educational_attainment' => 'DR',
        'department_id' => $dept->id,
        'position_id' => $pos->id,
        'employment_status' => 'REGU',
        'duty_status' => 'ONDU',
        'employment_start_date' => '2020-01-01',
        'created_by' => $this->user->id,
    ]);

    // Basic: 50,000, Allowance: 5,000
    // Daily Basic: (50000 * 12) / 312 = 1923.08
    // Daily Allowance: (5000 * 12) / 312 = 192.31
    \App\Models\EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 50000,
        'allowance' => 5000,
        'status' => \App\Models\EmployeeCompensation::STATUS_ACTIVE,
        'approved_by' => $this->user->id,
        'approved_at' => now(),
    ]);

    $record = PayrollRecord::create([
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-30',
        'rate_type' => 'monthly',
        'calculation_type' => 'Monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // 0 days absent -> Net Basic = 50,000, Net Allowance = 5,000
    $payload = [
        'days' => [
            $employee->id => 0,
        ],
    ];

    $response = $this->actingAs($this->user)->postJson("/api/payroll/{$record->id}/generate-entries", $payload);
    $response->assertOk();

    $this->assertDatabaseHas('payroll_entries', [
        'payroll_record_id' => $record->id,
        'employee_id' => $employee->id,
        'gross_basic' => '50000.00',
        'gross_allowance' => '5000.00',
        'days' => '0.00',
        'net_basic' => '50000.00',
        'net_allowance' => '5000.00',
    ]);
});

it('displays Employee Rate Type and dedicated Calculation Type field in the Record Information UI', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-10-01',
        'date_to' => '2026-10-15',
        'employee_rate_type' => 'monthly',
        'calculation_type' => 'Bimonthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    $response = $this->actingAs($this->user)->get("/payroll/{$record->id}");
    $response->assertOk();
    $response->assertSee('Employee Rate Type');
    $response->assertSee('Calculation Type');
    $response->assertSee('Bimonthly');

    // Also test creation with employee_rate_type directly
    $createResponse = $this->actingAs($this->user)->postJson('/api/payroll/create', [
        'date_from' => '2026-10-16',
        'date_to' => '2026-10-31',
        'employee_rate_type' => 'monthly',
        'calculation_type' => 'Monthly',
        'pay_type' => 'Regular',
    ]);
    $createResponse->assertOk();
    $this->assertDatabaseHas('payroll_records', [
        'employee_rate_type' => 'monthly',
        'calculation_type' => 'Monthly',
    ]);
});

it('allows deleting a DRAFT payroll record via POST /api/payroll/delete', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-11-01',
        'date_to' => '2026-11-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/payroll/delete', [
        'id' => $record->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Payroll record deleted successfully.',
    ]);

    $this->assertDatabaseMissing('payroll_records', ['id' => $record->id]);
});

it('allows deleting a DRAFT payroll record via DELETE /payroll/{id}', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-11-16',
        'date_to' => '2026-11-30',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->deleteJson("/payroll/{$record->id}");

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Payroll record deleted successfully.',
    ]);

    $this->assertDatabaseMissing('payroll_records', ['id' => $record->id]);
});

it('rejects deletion of non-DRAFT payroll records via API and returns 422', function () {
    $statuses = [
        PayrollRecord::STATUS_PENDING,
        PayrollRecord::STATUS_APPROVED,
        PayrollRecord::STATUS_REJECTED,
    ];

    foreach ($statuses as $status) {
        $record = PayrollRecord::create([
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-15',
            'rate_type' => 'monthly',
            'pay_type' => 'Regular',
            'status' => $status,
            'created_by' => $this->user->id,
        ]);

        $postResponse = $this->actingAs($this->user)->postJson('/api/payroll/delete', [
            'id' => $record->id,
        ]);
        $postResponse->assertStatus(422);
        $postResponse->assertJson([
            'status' => 0,
            'message' => 'Only payroll records with status DRAFT can be deleted.',
        ]);

        $delResponse = $this->actingAs($this->user)->deleteJson("/payroll/{$record->id}");
        $delResponse->assertStatus(422);
        $delResponse->assertJson([
            'status' => 0,
            'message' => 'Only payroll records with status DRAFT can be deleted.',
        ]);

        $this->assertDatabaseHas('payroll_records', ['id' => $record->id]);
    }
});

it('renders delete button on list view and display view for DRAFT records and hides it for non-DRAFT records', function () {
    $draftRecord = PayrollRecord::create([
        'date_from' => '2026-12-16',
        'date_to' => '2026-12-31',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
        'created_by' => $this->user->id,
    ]);

    $approvedRecord = PayrollRecord::create([
        'date_from' => '2026-12-16',
        'date_to' => '2026-12-31',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_APPROVED,
        'created_by' => $this->user->id,
    ]);

    // List view: check delete button present for draft and absent for approved
    $listResponse = $this->actingAs($this->user)->get('/payroll');
    $listResponse->assertOk();
    $listResponse->assertSee('btn-delete-payroll', false);
    $listResponse->assertSee("data-id=\"{$draftRecord->id}\"", false);
    $listResponse->assertDontSee("data-id=\"{$approvedRecord->id}\"", false);

    // Display view for DRAFT
    $draftDisplayResponse = $this->actingAs($this->user)->get("/payroll/{$draftRecord->id}");
    $draftDisplayResponse->assertOk();
    $draftDisplayResponse->assertSee('id="btn-delete-payroll-record"', false);

    // Display view for APPROVED
    $approvedDisplayResponse = $this->actingAs($this->user)->get("/payroll/{$approvedRecord->id}");
    $approvedDisplayResponse->assertOk();
    $approvedDisplayResponse->assertDontSee('id="btn-delete-payroll-record"', false);
});

