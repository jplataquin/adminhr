<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use App\Notifications\MagicLinkNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function createPortalEmployee(array $attributes = []): Employee {
    $creator = User::first() ?? User::factory()->create();

    $division = Division::first() ?? Division::create(['code' => 'DIV01', 'name' => 'Division 1', 'created_by' => $creator->id]);
    $department = Department::first() ?? Department::create(['division_id' => $division->id, 'code' => 'DEP01', 'name' => 'Department 1', 'created_by' => $creator->id]);
    $position = Position::first() ?? Position::create(['division_id' => $division->id, 'department_id' => $department->id, 'code' => 'POS01', 'name' => 'Position 1', 'created_by' => $creator->id]);

    $employee = new Employee();
    $employee->firstname = $attributes['firstname'] ?? 'Jane';
    $employee->lastname = $attributes['lastname'] ?? 'Doe';
    $employee->birthdate = '1990-01-01';
    $employee->religion = 'None';
    $employee->gender = 'F';
    $employee->marital_status = 'SING';
    $employee->current_address = '123 St';
    $employee->permanent_address = '123 St';
    $employee->educational_attainment = 'BD';
    $employee->position_id = $attributes['position_id'] ?? $position->id;
    $employee->division_id = $attributes['division_id'] ?? $division->id;
    $employee->department_id = array_key_exists('department_id', $attributes) ? $attributes['department_id'] : $department->id;
    $employee->employment_status = $attributes['employment_status'] ?? 'REGU';
    $employee->duty_status = 'ONDU';
    $employee->email = array_key_exists('email', $attributes) ? $attributes['email'] : 'jane.doe@example.com';
    $employee->employment_start_date = '2023-01-01';
    $employee->created_by = $creator->id;
    $employee->supervisor_employee_id = $attributes['supervisor_employee_id'] ?? null;
    if (!empty($attributes['portal_pin'])) {
        $employee->portal_pin = \Illuminate\Support\Facades\Hash::make($attributes['portal_pin']);
    }
    $employee->save();

    return $employee;
}

beforeEach(function () {
    $this->withoutVite();
});

it('renders the portal login page for guests', function () {
    $response = $this->get(route('portal.login'));

    $response->assertStatus(200);
    $response->assertSee('Employee Portal');
    $response->assertSee('Send Magic Link');
});

it('sends a magic link to active employees with allowed status', function () {
    Notification::fake();

    $employee = createPortalEmployee([
        'email' => 'active.emp@example.com',
        'employment_status' => 'REGU',
    ]);

    $response = $this->post(route('portal.login.send'), [
        'email' => 'active.emp@example.com',
    ]);

    $response->assertSessionHas('status');
    Notification::assertSentTo($employee, MagicLinkNotification::class);
});

it('denies magic link generation for disallowed employment status', function () {
    Notification::fake();

    $employee = createPortalEmployee([
        'email' => 'resigned.emp@example.com',
        'employment_status' => 'RSGN',
    ]);

    $response = $this->from(route('portal.login'))->post(route('portal.login.send'), [
        'email' => 'resigned.emp@example.com',
    ]);

    $response->assertSessionHasErrors('email');
    Notification::assertNothingSent();
});

it('denies magic link generation for non-existent emails', function () {
    Notification::fake();

    $response = $this->from(route('portal.login'))->post(route('portal.login.send'), [
        'email' => 'nobody@example.com',
    ]);

    $response->assertSessionHasErrors('email');
    Notification::assertNothingSent();
});

it('logs in an employee via a valid signed magic link', function () {
    $employee = createPortalEmployee([
        'email' => 'magic.login@example.com',
        'employment_status' => 'REGU',
    ]);

    $signedUrl = URL::temporarySignedRoute(
        'portal.verify',
        now()->addMinutes(15),
        [
            'id' => $employee->id,
            'hash' => sha1($employee->email),
        ]
    );

    $userCountBefore = User::count();

    $response = $this->get($signedUrl);

    $response->assertRedirect(route('portal.dashboard'));
    expect(Auth::guard('employee')->check())->toBeTrue();
    expect(Auth::guard('employee')->id())->toBe($employee->id);
    expect(Auth::guard('web')->check())->toBeFalse();
    // Verify no new user is added to the users table
    expect(User::count())->toBe($userCountBefore);
});

it('rejects an invalid or expired signed URL', function () {
    $employee = createPortalEmployee([
        'email' => 'expired.test@example.com',
    ]);

    $invalidUrl = route('portal.verify', [
        'id' => $employee->id,
        'hash' => sha1($employee->email),
        'signature' => 'invalid_signature',
    ]);

    $response = $this->get($invalidUrl);

    $response->assertRedirect(route('portal.login'));
    expect(Auth::guard('employee')->check())->toBeFalse();
});

it('allows non-supervisors to access employee dashboard but denies supervisor dashboard', function () {
    $employee = createPortalEmployee([
        'email' => 'nonsupervisor@example.com',
        'employment_status' => 'REGU',
    ]);

    $response = $this->actingAs($employee, 'employee')->get(route('portal.dashboard'));
    $response->assertStatus(200);
    $response->assertDontSee('Supervisor Mode');

    $supervisorResponse = $this->actingAs($employee, 'employee')->get(route('supervisor.dashboard'));
    $supervisorResponse->assertStatus(403);
});

it('allows supervisors to access supervisor dashboard and view their subordinates', function () {
    $supervisor = createPortalEmployee([
        'firstname' => 'Super',
        'lastname' => 'Visor',
        'email' => 'supervisor@example.com',
        'employment_status' => 'REGU',
    ]);

    $subordinate = createPortalEmployee([
        'firstname' => 'Sub',
        'lastname' => 'Ordinate',
        'email' => 'subordinate@example.com',
        'employment_status' => 'REGU',
        'supervisor_employee_id' => $supervisor->id,
    ]);

    $portalResponse = $this->actingAs($supervisor, 'employee')->get(route('portal.dashboard'));
    $portalResponse->assertStatus(200);
    $portalResponse->assertSee('Supervisor Portal');

    $supervisorResponse = $this->actingAs($supervisor, 'employee')->get(route('supervisor.dashboard'));
    $supervisorResponse->assertStatus(200);
    $supervisorResponse->assertSee('Supervisor Mode');
    $supervisorResponse->assertSee('Sub Ordinate');
});

it('allows employees to logout from the portal', function () {
    $employee = createPortalEmployee([
        'email' => 'logout.test@example.com',
    ]);

    $response = $this->actingAs($employee, 'employee')->post(route('portal.logout'));

    $response->assertRedirect(route('portal.login'));
    expect(Auth::guard('employee')->check())->toBeFalse();
});

it('inherits supervisor from department head when employee has no individual override', function () {
    $deptHead = createPortalEmployee([
        'firstname' => 'Dept',
        'lastname' => 'Head',
        'email' => 'depthead@example.com',
    ]);

    $creator = User::first() ?? User::factory()->create();
    $division = Division::first();
    $department = Department::create([
        'division_id' => $division->id,
        'code' => 'DEPT_TEST',
        'name' => 'Test Department',
        'supervisor_employee_id' => $deptHead->id,
        'created_by' => $creator->id,
    ]);

    $employee = createPortalEmployee([
        'firstname' => 'Staff',
        'lastname' => 'Member',
        'email' => 'staff@example.com',
        'department_id' => $department->id,
        'supervisor_employee_id' => null,
    ]);

    expect($deptHead->isSupervisor())->toBeTrue();
    expect($employee->effective_supervisor->id)->toBe($deptHead->id);
    expect($deptHead->subordinates->pluck('id')->all())->toContain($employee->id);
});

it('inherits supervisor from division head when department has no supervisor', function () {
    $divHead = createPortalEmployee([
        'firstname' => 'Div',
        'lastname' => 'Head',
        'email' => 'divhead@example.com',
    ]);

    $creator = User::first() ?? User::factory()->create();
    $division = Division::create([
        'code' => 'DIV_TEST',
        'name' => 'Test Division',
        'supervisor_employee_id' => $divHead->id,
        'created_by' => $creator->id,
    ]);

    $department = Department::create([
        'division_id' => $division->id,
        'code' => 'DEPT_NO_SUP',
        'name' => 'Department With No Head',
        'supervisor_employee_id' => null,
        'created_by' => $creator->id,
    ]);

    $employee = createPortalEmployee([
        'firstname' => 'Div',
        'lastname' => 'Staff',
        'email' => 'divstaff@example.com',
        'division_id' => $division->id,
        'department_id' => $department->id,
        'supervisor_employee_id' => null,
    ]);

    expect($divHead->isSupervisor())->toBeTrue();
    expect($employee->effective_supervisor->id)->toBe($divHead->id);
    expect($divHead->subordinates->pluck('id')->all())->toContain($employee->id);
});

it('prioritizes explicit supervisor override over department supervisor', function () {
    $deptHead = createPortalEmployee([
        'firstname' => 'Dept',
        'lastname' => 'Boss',
        'email' => 'deptboss@example.com',
    ]);

    $specialSupervisor = createPortalEmployee([
        'firstname' => 'Special',
        'lastname' => 'Lead',
        'email' => 'special@example.com',
    ]);

    $creator = User::first() ?? User::factory()->create();
    $division = Division::first();
    $department = Department::create([
        'division_id' => $division->id,
        'code' => 'DEPT_OVR',
        'name' => 'Override Department',
        'supervisor_employee_id' => $deptHead->id,
        'created_by' => $creator->id,
    ]);

    $employee = createPortalEmployee([
        'firstname' => 'Special',
        'lastname' => 'Staff',
        'email' => 'specialstaff@example.com',
        'department_id' => $department->id,
        'supervisor_employee_id' => $specialSupervisor->id, // Individual override!
    ]);

    // Employee must report to the special supervisor, NOT the department head
    expect($employee->effective_supervisor->id)->toBe($specialSupervisor->id);
    expect($specialSupervisor->subordinates->pluck('id')->all())->toContain($employee->id);
    expect($deptHead->subordinates->pluck('id')->all())->not->toContain($employee->id);
});

it('allows admin to set supervisor when creating and updating a department', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $division = Division::first();
    $employee = createPortalEmployee(['email' => 'deptadminhead@example.com']);

    // Create department with supervisor
    $response = $this->actingAs($admin)->post(route('admin.departments.store'), [
        'division_id' => $division->id,
        'code' => 'NEWDEPT',
        'name' => 'New Department',
        'supervisor_employee_id' => $employee->id,
    ]);

    $response->assertRedirect(route('admin.departments.index'));
    $department = Department::where('code', 'NEWDEPT')->first();
    expect($department)->not->toBeNull();
    expect($department->supervisor_employee_id)->toBe($employee->id);

    // Update department to clear supervisor
    $updateResponse = $this->actingAs($admin)->put(route('admin.departments.update', $department->id), [
        'division_id' => $division->id,
        'code' => 'NEWDEPT',
        'name' => 'New Department Updated',
        'supervisor_employee_id' => '',
    ]);

    $updateResponse->assertRedirect(route('admin.departments.index'));
    expect($department->fresh()->supervisor_employee_id)->toBeNull();
});

it('allows admin to set supervisor when creating and updating a division', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $employee = createPortalEmployee(['email' => 'divadminhead@example.com']);

    // Create division with supervisor
    $response = $this->actingAs($admin)->post(route('admin.divisions.store'), [
        'code' => 'NEWDIV',
        'name' => 'New Division',
        'supervisor_employee_id' => $employee->id,
    ]);

    $response->assertRedirect(route('admin.divisions.index'));
    $division = Division::where('code', 'NEWDIV')->first();
    expect($division)->not->toBeNull();
    expect($division->supervisor_employee_id)->toBe($employee->id);

    // Update division to clear supervisor
    $updateResponse = $this->actingAs($admin)->put(route('admin.divisions.update', $division->id), [
        'code' => 'NEWDIV',
        'name' => 'New Division Updated',
        'supervisor_employee_id' => '',
    ]);

    $updateResponse->assertRedirect(route('admin.divisions.index'));
    expect($division->fresh()->supervisor_employee_id)->toBeNull();
});

it('logs in an employee via employee ID and valid PIN without needing email', function () {
    $employee = createPortalEmployee([
        'firstname' => 'Field',
        'lastname' => 'Worker',
        'email' => null, // No email
        'portal_pin' => '123456',
        'employment_status' => 'REGU',
    ]);

    $response = $this->post(route('portal.login.pin'), [
        'employee_id' => $employee->id,
        'pin' => '123456',
    ]);

    $response->assertRedirect(route('portal.dashboard'));
    expect(Auth::guard('employee')->check())->toBeTrue();
    expect(Auth::guard('employee')->id())->toBe($employee->id);
});

it('denies login via employee ID with incorrect PIN', function () {
    $employee = createPortalEmployee([
        'firstname' => 'Field',
        'lastname' => 'Worker',
        'email' => null,
        'portal_pin' => '123456',
        'employment_status' => 'REGU',
    ]);

    $response = $this->from(route('portal.login'))->post(route('portal.login.pin'), [
        'employee_id' => $employee->id,
        'pin' => '999999', // Wrong PIN
    ]);

    $response->assertSessionHasErrors('pin');
    expect(Auth::guard('employee')->check())->toBeFalse();
});

it('denies login via employee ID when employment status is inactive', function () {
    $employee = createPortalEmployee([
        'firstname' => 'Terminated',
        'lastname' => 'Worker',
        'email' => null,
        'portal_pin' => '123456',
        'employment_status' => 'TRMN',
    ]);

    $response = $this->from(route('portal.login'))->post(route('portal.login.pin'), [
        'employee_id' => $employee->id,
        'pin' => '123456',
    ]);

    $response->assertSessionHasErrors('employee_id');
    expect(Auth::guard('employee')->check())->toBeFalse();
});

it('denies login via employee ID when employee has no PIN set', function () {
    $employee = createPortalEmployee([
        'firstname' => 'NoPin',
        'lastname' => 'Worker',
        'email' => null,
        'portal_pin' => null,
        'employment_status' => 'REGU',
    ]);

    $response = $this->from(route('portal.login'))->post(route('portal.login.pin'), [
        'employee_id' => $employee->id,
        'pin' => '123456',
    ]);

    $response->assertSessionHasErrors('pin');
    expect(Auth::guard('employee')->check())->toBeFalse();
});

it('rejects portal pin login when PIN is not 6 digits', function () {
    $employee = createPortalEmployee([
        'firstname' => 'ShortPin',
        'lastname' => 'Worker',
        'email' => null,
        'portal_pin' => '123456',
        'employment_status' => 'REGU',
    ]);

    $response = $this->from(route('portal.login'))->post(route('portal.login.pin'), [
        'employee_id' => $employee->id,
        'pin' => '12345', // 5 digits
    ]);

    $response->assertSessionHasErrors('pin');
    expect(Auth::guard('employee')->check())->toBeFalse();
});

it('seeds employees with default 6-digit portal PIN 123456 in EmployeeSeeder and EmployeeFactory', function () {
    // 1. Verify factory creates employee with working 123456 PIN
    $factoryEmp = Employee::factory()->create();
    expect($factoryEmp->verifyPin('123456'))->toBeTrue();

    // 2. Verify EmployeeSeeder seeds employees with working 123456 PIN
    $this->seed(\Database\Seeders\EmployeeSeeder::class);
    $seededEmp = Employee::where('email', 'test.juan.delacruz@example.com')->first();
    expect($seededEmp)->not->toBeNull();
    expect($seededEmp->verifyPin('123456'))->toBeTrue();
    expect($seededEmp->verifyPin('654321'))->toBeFalse();
});

it('displays available approved payslips on the portal dashboard', function () {
    $employee = createPortalEmployee([
        'firstname' => 'Pedro',
        'lastname' => 'Penduko',
        'email' => 'pedro@example.com',
        'employment_status' => 'REGU',
    ]);

    $approvedRecord = \App\Models\PayrollRecord::create([
        'date_from' => '2026-06-01',
        'date_to' => '2026-06-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => \App\Models\PayrollRecord::STATUS_APPROVED,
    ]);

    $payslip = \App\Models\PayrollEntry::create([
        'payroll_record_id' => $approvedRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 25000,
        'gross_allowance' => 2000,
        'days' => 0,
        'net_basic' => 25000,
        'net_overtime' => 0,
        'net_allowance' => 2000,
    ]);

    // Draft record for same employee should NOT appear
    $draftRecord = \App\Models\PayrollRecord::create([
        'date_from' => '2026-06-16',
        'date_to' => '2026-06-30',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => \App\Models\PayrollRecord::STATUS_DRAFT,
    ]);

    \App\Models\PayrollEntry::create([
        'payroll_record_id' => $draftRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 25000,
        'gross_allowance' => 2000,
        'days' => 0,
        'net_basic' => 25000,
        'net_overtime' => 0,
        'net_allowance' => 2000,
    ]);

    $response = $this->actingAs($employee, 'employee')->get(route('portal.dashboard'));
    $response->assertOk();

    // Verify Available Payslips section
    $response->assertSee('Available Payslips');
    $response->assertSee('Jun 01, 2026 — Jun 15, 2026');
    $response->assertSee('₱ 27,000.00'); // Gross pay: 25000 + 2000
    $response->assertSee(route('portal.payslip.show', $payslip->id));
    $response->assertSee(route('portal.payslip.print', $payslip->id));

    // Verify draft is not rendered
    $response->assertDontSee('Jun 16, 2026 — Jun 30, 2026');

    // Access portal payslip view
    $showResponse = $this->actingAs($employee, 'employee')->get(route('portal.payslip.show', $payslip->id));
    $showResponse->assertOk();
    $showResponse->assertSee('EMPLOYEE PAYSLIP');
    $showResponse->assertSee($employee->full_name);
    $showResponse->assertSee('₱ 27,000.00');

    // Access portal payslip print view
    $printResponse = $this->actingAs($employee, 'employee')->get(route('portal.payslip.print', $payslip->id));
    $printResponse->assertOk();
    $printResponse->assertSee('EMPLOYEE PAYSLIP');
    $printResponse->assertSee('1/4 A4 Size');

    // Verify another employee cannot view this payslip in the portal
    $otherEmployee = createPortalEmployee([
        'firstname' => 'Other',
        'lastname' => 'Employee',
        'email' => 'other.portal@example.com',
        'employment_status' => 'REGU',
    ]);

    $this->actingAs($otherEmployee, 'employee')
        ->get(route('portal.payslip.show', $payslip->id))
        ->assertNotFound();
});

it('displays empty state on portal dashboard when no approved payslips exist', function () {
    $employee = createPortalEmployee([
        'firstname' => 'NoPayslip',
        'lastname' => 'Emp',
        'email' => 'nopayslip@example.com',
        'employment_status' => 'REGU',
    ]);

    $response = $this->actingAs($employee, 'employee')->get(route('portal.dashboard'));
    $response->assertOk();
    $response->assertSee('No Payslips Available Yet');
});
