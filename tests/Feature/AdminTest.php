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

    public function test_non_admin_cannot_create_new_user(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->post('/admin/users', [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.com',
            'is_admin' => false,
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error', 'You do not have administrative access.');
        $this->assertDatabaseMissing('users', [
            'email' => 'unauthorized@example.com',
        ]);
    }

    public function test_guest_cannot_create_new_user(): void
    {
        $response = $this->post('/admin/users', [
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'is_admin' => false,
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseMissing('users', [
            'email' => 'guest@example.com',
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

    public function test_admin_can_filter_positions_by_wildcard_asterisk_search(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dept = Department::first();

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Senior Lead Software Architect',
            'code' => 'SR_LEAD_SW_ARCH',
        ]);

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Junior Frontend Specialist',
            'code' => 'JR_FRONTEND_SPEC',
        ]);

        // Middle wildcard (Senior*Architect)
        $response1 = $this->actingAs($admin)->get('/admin/master-data/positions?search=Senior*Architect');
        $response1->assertStatus(200);
        $response1->assertSee('Senior Lead Software Architect');
        $response1->assertDontSee('Junior Frontend Specialist');

        // Leading wildcard (*Specialist)
        $response2 = $this->actingAs($admin)->get('/admin/master-data/positions?search=*Specialist');
        $response2->assertStatus(200);
        $response2->assertSee('Junior Frontend Specialist');
        $response2->assertDontSee('Senior Lead Software Architect');

        // Trailing wildcard (Senior*)
        $response3 = $this->actingAs($admin)->get('/admin/master-data/positions?search=Senior*');
        $response3->assertStatus(200);
        $response3->assertSee('Senior Lead Software Architect');
        $response3->assertDontSee('Junior Frontend Specialist');
    }

    public function test_admin_can_filter_positions_by_wildcard_question_mark_search(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dept = Department::first();

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Grade A Officer',
            'code' => 'GRADE_A_OFF',
        ]);

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Grade BC Officer',
            'code' => 'GRADE_BC_OFF',
        ]);

        // Single character wildcard (Grade ? Officer)
        $response = $this->actingAs($admin)->get('/admin/master-data/positions?search=Grade ? Officer');
        $response->assertStatus(200);
        $response->assertSee('Grade A Officer');
        $response->assertDontSee('Grade BC Officer');
    }

    public function test_admin_can_filter_positions_by_multi_word_search(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dept = Department::first();

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Administrative & Human Resource Division Manager',
            'code' => 'ADMIN_HR_DIV_MGR',
        ]);

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Warehouseman 1',
            'code' => 'WH_MAN_01',
        ]);

        $response = $this->actingAs($admin)->get('/admin/master-data/positions?search=Administrative Manager');
        $response->assertStatus(200);
        $response->assertSee('Administrative & Human Resource Division Manager');
        $response->assertDontSee('Warehouseman 1');
    }

    public function test_admin_can_filter_positions_by_wildcard_keywords_in_any_order(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dept = Department::first();

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Administrative & Human Resource Division Manager',
            'code' => 'ADMIN_HR_DIV_MGR',
        ]);

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Junior Frontend Specialist',
            'code' => 'JR_FRONTEND_SPEC',
        ]);

        // Wildcard in first keyword (Admin* Manager)
        $response1 = $this->actingAs($admin)->get('/admin/master-data/positions?search=Admin* Manager');
        $response1->assertStatus(200);
        $response1->assertSee('Administrative & Human Resource Division Manager');
        $response1->assertDontSee('Junior Frontend Specialist');

        // Reverse word order with wildcards (Manager Admin*)
        $response2 = $this->actingAs($admin)->get('/admin/master-data/positions?search=Manager Admin*');
        $response2->assertStatus(200);
        $response2->assertSee('Administrative & Human Resource Division Manager');
        $response2->assertDontSee('Junior Frontend Specialist');

        // Multiple wildcards across keywords (Admin* *Res* *Mgr)
        $response3 = $this->actingAs($admin)->get('/admin/master-data/positions?search=Admin* *Res*');
        $response3->assertStatus(200);
        $response3->assertSee('Administrative & Human Resource Division Manager');
        $response3->assertDontSee('Junior Frontend Specialist');
    }

    public function test_admin_can_filter_positions_by_wildcard_code_search(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dept = Department::first();

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Senior Lead Software Architect',
            'code' => 'SR_LEAD_SW_ARCH',
        ]);

        Position::create([
            'department_id' => $dept->id,
            'name' => 'Warehouseman 1',
            'code' => 'WH_MAN_01',
        ]);

        // Code prefix with wildcard (SR_LEAD*)
        $response1 = $this->actingAs($admin)->get('/admin/master-data/positions?search=SR_LEAD*');
        $response1->assertStatus(200);
        $response1->assertSee('Senior Lead Software Architect');
        $response1->assertDontSee('Warehouseman 1');

        // Code suffix with wildcard (*SW_ARCH)
        $response2 = $this->actingAs($admin)->get('/admin/master-data/positions?search=*SW_ARCH');
        $response2->assertStatus(200);
        $response2->assertSee('Senior Lead Software Architect');
        $response2->assertDontSee('Warehouseman 1');

        // Multi-keyword wildcard targeting code parts (SR_* ARCH*)
        $response3 = $this->actingAs($admin)->get('/admin/master-data/positions?search=SR_* ARCH*');
        $response3->assertStatus(200);
        $response3->assertSee('Senior Lead Software Architect');
        $response3->assertDontSee('Warehouseman 1');
    }

    public function test_admin_can_view_create_position_page_with_optional_department(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get('/admin/master-data/positions/create');
        $response->assertStatus(200);
        $response->assertSee('Department <span class="text-muted fw-normal">(Optional)</span>', false);
        $response->assertSee('-- None (Direct to Division) --');
        $response->assertDontSee('id="department_id" name="department_id" required', false);
    }

    public function test_admin_can_create_position_without_department(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $division = Division::first();

        $response = $this->actingAs($admin)->post('/admin/master-data/positions', [
            'division_id'   => $division->id,
            'department_id' => '',
            'name'          => 'Executive VP Direct Officer',
        ]);

        $response->assertRedirect('/admin/master-data/positions');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('positions', [
            'division_id'   => $division->id,
            'department_id' => null,
            'name'          => 'Executive VP Direct Officer',
        ]);

        // Check it displays properly on the index page
        $indexResponse = $this->actingAs($admin)->get('/admin/master-data/positions?search=Executive VP Direct Officer');
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Executive VP Direct Officer');
        $indexResponse->assertSee($division->name);
    }

    public function test_admin_can_create_position_with_valid_department(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $division = Division::first();
        $dept = Department::where('division_id', $division->id)->first() ?? Department::first();

        $response = $this->actingAs($admin)->post('/admin/master-data/positions', [
            'division_id'   => $dept->division_id,
            'department_id' => $dept->id,
            'name'          => 'Specialized Department Specialist',
        ]);

        $response->assertRedirect('/admin/master-data/positions');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('positions', [
            'division_id'   => $dept->division_id,
            'department_id' => $dept->id,
            'name'          => 'Specialized Department Specialist',
        ]);
    }

    public function test_admin_cannot_create_position_with_mismatched_department(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $division1 = Division::first();
        $division2 = Division::skip(1)->first();

        $deptOfDiv2 = Department::where('division_id', $division2->id)->first();

        if ($deptOfDiv2) {
            $response = $this->actingAs($admin)->post('/admin/master-data/positions', [
                'division_id'   => $division1->id,
                'department_id' => $deptOfDiv2->id,
                'name'          => 'Invalid Mismatched Position',
            ]);

            $response->assertSessionHasErrors(['department_id']);
        }
    }

    public function test_admin_can_update_position_to_clear_department_to_null(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $division = Division::first();
        $dept = Department::where('division_id', $division->id)->first() ?? Department::first();

        $position = Position::create([
            'division_id'   => $division->id,
            'department_id' => $dept->id,
            'name'          => 'Initially Departmental Position',
            'code'          => 'INIT_DEPT_POS_' . uniqid(),
        ]);

        $response = $this->actingAs($admin)->put("/admin/master-data/positions/{$position->id}", [
            'division_id'   => $division->id,
            'department_id' => '',
            'name'          => 'Now Direct Division Position',
        ]);

        $response->assertRedirect('/admin/master-data/positions');
        $response->assertSessionHas('success');

        $position->refresh();
        $this->assertNull($position->department_id);
        $this->assertEquals('Now Direct Division Position', $position->name);
    }

    public function test_filtering_positions_by_division_includes_positions_without_department(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $division = Division::where('code', 'TOPMGT')->first() ?? Division::first();

        $position = Position::create([
            'division_id'   => $division->id,
            'department_id' => null,
            'name'          => 'Top Management Direct Assistant',
            'code'          => 'TM_DIR_ASST_' . uniqid(),
        ]);

        $response = $this->actingAs($admin)->get("/admin/master-data/positions?division_id={$division->id}");
        $response->assertStatus(200);
        $response->assertSee('Top Management Direct Assistant');
    }
}

