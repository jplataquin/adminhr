<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use App\Models\EmployeeCompensation;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('app layout renders global bootstrap modal dialog component', function () {
    $response = $this->actingAs($this->user)->get('/dashboard');

    $response->assertOk();
    $response->assertSee('id="global-modal-dialog"', false);
    $response->assertSee('class="modal-title-text"', false);
    $response->assertSee('class="modal-message', false);
    $response->assertSee('class="btn btn-secondary btn-cancel"', false);
    $response->assertSee('class="btn btn-primary btn-confirm"', false);
});

test('admin pages render data-confirm attributes on delete actions', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($admin)->get('/admin/master-data/positions');
    $response->assertOk();
    $response->assertDontSee('onsubmit="return confirm(', false);
    $response->assertSee('data-confirm="Are you sure you want to delete this position?"', false);

    $this->seed(RolesAndPermissionsSeeder::class);
    \Spatie\Permission\Models\Role::create(['name' => 'Custom Role']);
    $responseRoles = $this->actingAs($admin)->get('/admin/roles');
    $responseRoles->assertOk();
    $responseRoles->assertDontSee('onclick="return confirm(', false);
    $responseRoles->assertSee('data-confirm="Are you sure you want to delete role Custom Role?"', false);
});

test('review compensation display page uses $ui.confirm and $ui.alert', function () {
    $division = Division::first() ?? Division::create(['name' => 'Admin Div', 'code' => 'ADMDIV']);
    $department = Department::first() ?? Department::create(['name' => 'HR Dept', 'code' => 'HRDEPT', 'division_id' => $division->id]);
    $position = Position::first() ?? Position::create(['name' => 'Staff', 'code' => 'STAFF']);

    $employee = new Employee();
    $employee->firstname = 'John';
    $employee->lastname = 'Doe';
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
    $employee->employment_start_date = '2020-01-01';
    $employee->created_by = $this->user->id;
    $employee->save();

    $comp = EmployeeCompensation::create([
        'employee_id' => $employee->id,
        'type' => 'Monthly',
        'basic' => 30000.00,
        'status' => 'PEND',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/review/employee-compensation/{$comp->id}");
    $response->assertOk();

    $response->assertSee('$ui.confirm(', false);
    $response->assertSee('$ui.alert(', false);
    $response->assertDontSee('if (!confirm(', false);
});
