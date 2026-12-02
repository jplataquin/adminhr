<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->get('/admin');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error', 'You do not have administrative access.');
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('Admin Dashboard');
    }

    public function test_admin_can_access_user_management(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($user)->get('/admin/users');

        $response->assertStatus(200);
        $response->assertSee('User Management');
    }

    public function test_admin_can_create_new_user(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'is_admin' => false,
        ]);

        $response->assertSessionHas('status');
        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'is_admin' => false,
        ]);
    }

    public function test_admin_can_reset_user_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['password' => 'old-password']);
        $oldPasswordHash = $user->password;

        $response = $this->actingAs($admin)->post("/admin/users/{$user->id}/reset-password");

        $response->assertSessionHas('status');
        $user->refresh();
        $this->assertNotEquals($oldPasswordHash, $user->password);
    }

    public function test_non_admin_cannot_access_master_data(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->get('/admin/master-data');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error', 'You do not have administrative access.');
    }

    public function test_admin_can_access_master_data(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($user)->get('/admin/master-data');

        $response->assertStatus(200);
        $response->assertSee('Master Data');
    }

    public function test_admin_can_access_positions_index_with_deleted_or_null_department(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $position = Position::first();
        if ($position && $position->department) {
            $position->department->delete();
        }

        $response = $this->actingAs($admin)->get('/admin/master-data/positions');

        $response->assertStatus(200);
        $response->assertSee('Positions');
        if ($position) {
            $response->assertSee($position->name);
        }
    }

    public function test_admin_can_access_positions_edit_with_deleted_department(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $position = Position::first();
        if ($position && $position->department) {
            $position->department->delete();
        }

        $response = $this->actingAs($admin)->get("/admin/master-data/positions/{$position->id}/edit");

        $response->assertStatus(200);
        $response->assertSee('Edit Position');
        $response->assertSee($position->name);
    }

    public function test_admin_can_access_departments_index_with_deleted_division(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $department = Department::first();
        if ($department && $department->division) {
            $department->division->delete();
        }

        $response = $this->actingAs($admin)->get('/admin/master-data/departments');

        $response->assertStatus(200);
        $response->assertSee('Departments');
        if ($department) {
            $response->assertSee($department->name);
        }
    }

    public function test_positions_index_renders_filter_inputs_and_dropdowns(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get('/admin/master-data/positions');

        $response->assertStatus(200);
        $response->assertSee('id="search"', false);
        $response->assertSee('id="division_id"', false);
        $response->assertSee('id="department_id"', false);
        $response->assertSee('All Divisions');
        $response->assertSee('All Departments');
    }

    public function test_admin_can_filter_positions_by_title_search(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dept = Department::first();

        $pos1 = Position::create([
            'department_id' => $dept->id,
            'name' => 'AlphaQuantumLeadSpecialist',
            'code' => 'ALPHA_QUANTUM_LEAD_01',
        ]);

        $pos2 = Position::create([
            'department_id' => $dept->id,
            'name' => 'BetaCyberneticSupportClerk',
            'code' => 'BETA_CYBERNETIC_02',
        ]);

        $response = $this->actingAs($admin)->get('/admin/master-data/positions?search=AlphaQuantumLead');

        $response->assertStatus(200);
        $response->assertSee('AlphaQuantumLeadSpecialist');
        $response->assertDontSee('BetaCyberneticSupportClerk');
    }

    public function test_admin_can_filter_positions_by_division(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $division1 = Division::where('code', 'ADMNHR')->first() ?? Division::first();
        $division2 = Division::where('code', 'ACCFIN')->first() ?? Division::skip(1)->first();

        $department1 = Department::where('division_id', $division1->id)->first() ?? Department::first();
        $department2 = Department::where('division_id', $division2->id)->first() ?? Department::skip(1)->first();

        $pos1 = Position::create([
            'department_id' => $department1->id,
            'name' => 'DivisionOnePositionUnique',
            'code' => 'DIV_ONE_POS_01',
        ]);

        $pos2 = Position::create([
            'department_id' => $department2->id,
            'name' => 'DivisionTwoPositionUnique',
            'code' => 'DIV_TWO_POS_02',
        ]);

        $response = $this->actingAs($admin)->get("/admin/master-data/positions?division_id={$division1->id}");

        $response->assertStatus(200);
        $response->assertSee('DivisionOnePositionUnique');
        $response->assertDontSee('DivisionTwoPositionUnique');
    }

    public function test_admin_can_filter_positions_by_department(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $division = Division::first();
        $department1 = Department::where('division_id', $division->id)->first() ?? Department::first();
        $department2 = Department::where('division_id', $division->id)->skip(1)->first() ?? Department::skip(1)->first();

        $pos1 = Position::create([
            'department_id' => $department1->id,
            'name' => 'DepartmentOnePositionUnique',
            'code' => 'DEPT_ONE_POS_01',
        ]);

        $pos2 = Position::create([
            'department_id' => $department2->id,
            'name' => 'DepartmentTwoPositionUnique',
            'code' => 'DEPT_TWO_POS_02',
        ]);

        $response = $this->actingAs($admin)->get("/admin/master-data/positions?department_id={$department1->id}");

        $response->assertStatus(200);
        $response->assertSee('DepartmentOnePositionUnique');
        $response->assertDontSee('DepartmentTwoPositionUnique');
    }

    public function test_positions_index_shows_empty_message_when_no_match(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get('/admin/master-data/positions?search=TotallyNonExistentPosition99999');

        $response->assertStatus(200);
        $response->assertSee('No positions found matching your criteria.');
    }
}

