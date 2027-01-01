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
    $employee->position_id = $position->id;
    $employee->division_id = $division->id;
    $employee->department_id = $department->id;
    $employee->employment_status = $attributes['employment_status'] ?? 'REGU';
    $employee->duty_status = 'ONDU';
    $employee->email = $attributes['email'] ?? 'jane.doe@example.com';
    $employee->employment_start_date = '2023-01-01';
    $employee->created_by = $creator->id;
    $employee->supervisor_employee_id = $attributes['supervisor_employee_id'] ?? null;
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
