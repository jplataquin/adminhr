<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\LeaveRequest;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

function createTestEmployee(array $attributes = []): Employee {
    $creator = User::first() ?? User::factory()->create();

    $division = Division::first() ?? Division::create(['code' => 'DIV' . uniqid(), 'name' => 'Division 1', 'created_by' => $creator->id]);
    $department = Department::first() ?? Department::create(['division_id' => $division->id, 'code' => 'DEP' . uniqid(), 'name' => 'Department 1', 'created_by' => $creator->id]);
    $position = Position::first() ?? Position::create(['division_id' => $division->id, 'department_id' => $department->id, 'code' => 'POS' . uniqid(), 'name' => 'Position 1', 'created_by' => $creator->id]);

    $employee = new Employee();
    $employee->firstname = $attributes['firstname'] ?? 'John';
    $employee->lastname = $attributes['lastname'] ?? 'Doe';
    $employee->birthdate = '1990-01-01';
    $employee->religion = 'None';
    $employee->gender = 'M';
    $employee->marital_status = 'SING';
    $employee->current_address = '123 St';
    $employee->permanent_address = '123 St';
    $employee->educational_attainment = 'BD';
    $employee->position_id = $position->id;
    $employee->division_id = $division->id;
    $employee->department_id = $department->id;
    $employee->employment_status = 'REGU';
    $employee->duty_status = 'ONDU';
    $employee->email = $attributes['email'] ?? ('test.' . uniqid() . '@example.com');
    $employee->employment_start_date = '2023-01-01';
    $employee->yearly_leave_credits = $attributes['yearly_leave_credits'] ?? 15.0;
    $employee->created_by = $creator->id;
    $employee->supervisor_employee_id = $attributes['supervisor_employee_id'] ?? null;
    $employee->save();

    return $employee;
}

function createAdminUser(): User {
    $user = User::factory()->create(['is_admin' => true]);
    $permission = Permission::firstOrCreate(['name' => 'employees.review']);
    $user->givePermissionTo($permission);
    return $user;
}

beforeEach(function () {
    $this->withoutVite();
    (new \Database\Seeders\LeaveTypeSeeder())->run();
});

it('allows an employee to file a leave application and routes to supervisor if assigned', function () {
    $supervisor = createTestEmployee(['firstname' => 'Super', 'lastname' => 'Visor']);
    $subordinate = createTestEmployee([
        'firstname' => 'Sub',
        'lastname' => 'Ordinate',
        'supervisor_employee_id' => $supervisor->id,
        'yearly_leave_credits' => 10.0,
    ]);

    $leaveType = LeaveType::where('code', 'VL')->first();

    $response = $this->actingAs($subordinate, 'employee')
        ->post(route('portal.leave.store'), [
            'leave_type_id' => $leaveType->id,
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-03',
            'days' => 3.0,
            'reason' => 'Annual family vacation',
        ]);

    $leaveRequest = LeaveRequest::where('employee_id', $subordinate->id)->first();

    expect($leaveRequest)->not->toBeNull();
    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_PENDING_SUPERVISOR);
    expect((float) $leaveRequest->days)->toBe(3.0);
    $response->assertRedirect(route('portal.leave.show', $leaveRequest->id));

    // Verify detail page displays progress tracker
    $showResp = $this->actingAs($subordinate, 'employee')
        ->get(route('portal.leave.show', $leaveRequest->id));

    $showResp->assertStatus(200);
    $showResp->assertSee('Supervisor Review');
    $showResp->assertSee('Pending Review');
});

it('routes leave application directly to Admin if employee has no supervisor', function () {
    $employee = createTestEmployee([
        'firstname' => 'Solo',
        'lastname' => 'Worker',
        'supervisor_employee_id' => null,
    ]);

    $leaveType = LeaveType::where('code', 'SL')->first();

    $this->actingAs($employee, 'employee')
        ->post(route('portal.leave.store'), [
            'leave_type_id' => $leaveType->id,
            'start_date' => '2027-02-05',
            'end_date' => '2027-02-05',
            'days' => 1.0,
            'reason' => 'Medical appointment',
        ]);

    $leaveRequest = LeaveRequest::where('employee_id', $employee->id)->first();
    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_PENDING_ADMIN);
});

it('allows supervisor to approve subordinate leave request and route it to admin', function () {
    $supervisor = createTestEmployee(['firstname' => 'Boss', 'lastname' => 'Man']);
    $subordinate = createTestEmployee([
        'firstname' => 'Worker',
        'lastname' => 'Bee',
        'supervisor_employee_id' => $supervisor->id,
    ]);

    $leaveType = LeaveType::where('code', 'VL')->first();
    $leaveRequest = LeaveRequest::create([
        'employee_id' => $subordinate->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-02-10',
        'end_date' => '2027-02-12',
        'days' => 3.0,
        'reason' => 'Rest',
        'status' => LeaveRequest::STATUS_PENDING_SUPERVISOR,
    ]);

    $response = $this->actingAs($supervisor, 'employee')
        ->post(route('supervisor.leave.approve', $leaveRequest->id), [
            'remarks' => 'Approved, well deserved.',
        ]);

    $leaveRequest->refresh();
    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_PENDING_ADMIN);
    expect($leaveRequest->supervisor_employee_id)->toBe($supervisor->id);
    expect($leaveRequest->supervisor_remarks)->toBe('Approved, well deserved.');
});

it('allows supervisor to reject subordinate leave request with remarks', function () {
    $supervisor = createTestEmployee(['firstname' => 'Boss', 'lastname' => 'Two']);
    $subordinate = createTestEmployee([
        'firstname' => 'Staff',
        'lastname' => 'One',
        'supervisor_employee_id' => $supervisor->id,
    ]);

    $leaveType = LeaveType::where('code', 'VL')->first();
    $leaveRequest = LeaveRequest::create([
        'employee_id' => $subordinate->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-02-15',
        'end_date' => '2027-02-16',
        'days' => 2.0,
        'reason' => 'Rest',
        'status' => LeaveRequest::STATUS_PENDING_SUPERVISOR,
    ]);

    $response = $this->actingAs($supervisor, 'employee')
        ->post(route('supervisor.leave.reject', $leaveRequest->id), [
            'remarks' => 'Critical production release during these dates.',
        ]);

    $leaveRequest->refresh();
    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_REJECTED);
    expect($leaveRequest->supervisor_remarks)->toBe('Critical production release during these dates.');
});

it('allows admin to approve leave request routed from supervisor', function () {
    $admin = createAdminUser();
    $employee = createTestEmployee();
    $leaveType = LeaveType::where('code', 'VL')->first();

    $leaveRequest = LeaveRequest::create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-03-01',
        'end_date' => '2027-03-02',
        'days' => 2.0,
        'reason' => 'Vacation',
        'status' => LeaveRequest::STATUS_PENDING_ADMIN,
    ]);

    $response = $this->actingAs($admin)
        ->postJson('/api/review/leave-request/approve', [
            'id' => $leaveRequest->id,
            'remarks' => 'HR approved.',
        ]);

    $response->assertJson(['status' => 1]);

    $leaveRequest->refresh();
    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_APPROVED);
    expect($leaveRequest->admin_user_id)->toBe($admin->id);
    expect($leaveRequest->admin_remarks)->toBe('HR approved.');
});

it('allows admin to override supervisor and approve directly from pending supervisor status', function () {
    $admin = createAdminUser();
    $supervisor = createTestEmployee();
    $subordinate = createTestEmployee(['supervisor_employee_id' => $supervisor->id]);
    $leaveType = LeaveType::where('code', 'VL')->first();

    $leaveRequest = LeaveRequest::create([
        'employee_id' => $subordinate->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-03-05',
        'end_date' => '2027-03-06',
        'days' => 2.0,
        'reason' => 'Urgent travel',
        'status' => LeaveRequest::STATUS_PENDING_SUPERVISOR,
    ]);

    $response = $this->actingAs($admin)
        ->postJson('/api/review/leave-request/approve', [
            'id' => $leaveRequest->id,
            'remarks' => 'Executive override.',
        ]);

    $response->assertJson(['status' => 1]);

    $leaveRequest->refresh();
    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_APPROVED);
    expect($leaveRequest->admin_user_id)->toBe($admin->id);
});

it('allows supervisor or admin to actualize leave after employee returns and deducts credits', function () {
    $admin = createAdminUser();
    $supervisor = createTestEmployee(['firstname' => 'Sup', 'lastname' => 'Lead']);
    $subordinate = createTestEmployee([
        'firstname' => 'Emp',
        'lastname' => 'Returner',
        'supervisor_employee_id' => $supervisor->id,
        'yearly_leave_credits' => 15.0,
    ]);

    $leaveType = LeaveType::where('code', 'VL')->first(); // is_paid = true

    $leaveRequest = LeaveRequest::create([
        'employee_id' => $subordinate->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-01-10',
        'end_date' => '2027-01-12',
        'days' => 3.0,
        'reason' => 'Vacation',
        'status' => LeaveRequest::STATUS_APPROVED,
    ]);

    // Subordinate returned, supervisor actualizes 3 days
    $response = $this->actingAs($supervisor, 'employee')
        ->post(route('supervisor.leave.actualize', $leaveRequest->id), [
            'actualized_days' => 3.0,
            'remarks' => 'Employee returned on time.',
        ]);

    $leaveRequest->refresh();
    $subordinate->refresh();

    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_ACTUALIZED);
    expect($leaveRequest->actualized_by_type)->toBe('supervisor');
    expect((float) $leaveRequest->actualized_days)->toBe(3.0);
    expect((float) $subordinate->yearly_leave_credits)->toBe(12.0); // 15 - 3 = 12
});

it('allows admin to actualize leave and deduct credits', function () {
    $admin = createAdminUser();
    $employee = createTestEmployee(['yearly_leave_credits' => 10.0]);
    $leaveType = LeaveType::where('code', 'VL')->first();

    $leaveRequest = LeaveRequest::create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-01-05',
        'end_date' => '2027-01-06',
        'days' => 2.0,
        'reason' => 'Vacation',
        'status' => LeaveRequest::STATUS_APPROVED,
    ]);

    $response = $this->actingAs($admin)
        ->postJson('/api/review/leave-request/actualize', [
            'id' => $leaveRequest->id,
            'actualized_days' => 2.0,
            'remarks' => 'Admin finalized return.',
        ]);

    $response->assertJson(['status' => 1]);

    $leaveRequest->refresh();
    $employee->refresh();

    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_ACTUALIZED);
    expect($leaveRequest->actualized_by_type)->toBe('admin');
    expect((float) $employee->yearly_leave_credits)->toBe(8.0);
});

it('allows admin to reject leave request', function () {
    $admin = createAdminUser();
    $employee = createTestEmployee();
    $leaveType = LeaveType::where('code', 'VL')->first();

    $leaveRequest = LeaveRequest::create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-04-01',
        'end_date' => '2027-04-02',
        'days' => 2.0,
        'reason' => 'Vacation',
        'status' => LeaveRequest::STATUS_PENDING_ADMIN,
    ]);

    $response = $this->actingAs($admin)
        ->postJson('/api/review/leave-request/reject', [
            'id' => $leaveRequest->id,
            'remarks' => 'Staffing shortage on these dates.',
        ]);

    $response->assertJson(['status' => 1]);

    $leaveRequest->refresh();
    expect($leaveRequest->status)->toBe(LeaveRequest::STATUS_REJECTED);
    expect($leaveRequest->admin_remarks)->toBe('Staffing shortage on these dates.');
});

it('prevents supervisor from acting on non-subordinate leave requests', function () {
    $supervisor1 = createTestEmployee(['firstname' => 'Supervisor', 'lastname' => 'Alpha']);
    $ownSubordinate = createTestEmployee([
        'firstname' => 'Own',
        'lastname' => 'Subordinate',
        'supervisor_employee_id' => $supervisor1->id,
    ]);

    $supervisor2 = createTestEmployee(['firstname' => 'Supervisor', 'lastname' => 'Beta']);
    $subordinate2 = createTestEmployee([
        'firstname' => 'Subordinate',
        'lastname' => 'Beta',
        'supervisor_employee_id' => $supervisor2->id,
    ]);

    $leaveType = LeaveType::where('code', 'VL')->first();
    $leaveRequest = LeaveRequest::create([
        'employee_id' => $subordinate2->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-05-01',
        'end_date' => '2027-05-02',
        'days' => 2.0,
        'reason' => 'Vacation',
        'status' => LeaveRequest::STATUS_PENDING_SUPERVISOR,
    ]);

    // Supervisor 1 tries to approve Subordinate of Supervisor 2
    $response = $this->actingAs($supervisor1, 'employee')
        ->post(route('supervisor.leave.approve', $leaveRequest->id));

    $response->assertStatus(404);
});

it('displays leave requests count on review dashboard', function () {
    $admin = createAdminUser();
    $employee = createTestEmployee();
    $leaveType = LeaveType::where('code', 'VL')->first();

    LeaveRequest::create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2027-06-01',
        'end_date' => '2027-06-02',
        'days' => 2.0,
        'reason' => 'Rest',
        'status' => LeaveRequest::STATUS_PENDING_ADMIN,
    ]);

    $response = $this->actingAs($admin)->get(route('review'));
    $response->assertStatus(200);
    $response->assertSee('Leave Applications');
});
