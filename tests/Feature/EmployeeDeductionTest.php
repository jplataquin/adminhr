<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\DeductionType;
use App\Models\Division;
use App\Models\Department;
use App\Models\Position;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->user = User::factory()->create(['is_admin' => true]);

    Storage::fake('local');
    Storage::fake('public');

    $division = Division::firstOrCreate(
        ['code' => 'ADMNHR'],
        ['name' => 'Admin & HR']
    );

    $department = Department::firstOrCreate(
        ['code' => 'PURCHA'],
        ['division_id' => $division->id, 'name' => 'Purchasing']
    );

    $position = Position::firstOrCreate(
        ['code' => 'ADHRDM'],
        ['department_id' => $department->id, 'name' => 'HR Manager']
    );

    $this->employee = new Employee();
    $this->employee->firstname = 'Jane';
    $this->employee->lastname = 'Smith';
    $this->employee->birthdate = '1992-05-10';
    $this->employee->religion = 'None';
    $this->employee->gender = 'F';
    $this->employee->marital_status = 'SING';
    $this->employee->current_address = '456 St';
    $this->employee->permanent_address = '456 St';
    $this->employee->educational_attainment = 'BD';
    $this->employee->position_id = $position->id;
    $this->employee->division_id = $division->id;
    $this->employee->department_id = $department->id;
    $this->employee->employment_status = 'REGU';
    $this->employee->duty_status = 'ONDU';
    $this->employee->employment_start_date = '2021-01-01';
    $this->employee->created_by = $this->user->id;
    $this->employee->save();
});

test('can create employee deduction via model with amount_employee and amount_employer', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'Pag-IBIG Loan'],
        ['description' => 'HDMF Salary Loan', 'is_active' => true]
    );

    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'Pag-IBIG Loan',
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'amount_employee' => 1500.50,
        'amount_employer' => 500.00,
        'description' => 'Monthly loan deduction amortized for 24 months',
        'created_by' => $this->user->id,
    ]);

    expect($deduction->employee->id)->toBe($this->employee->id)
        ->and($deduction->deductionType->id)->toBe($deductionType->id)
        ->and((float)$deduction->amount_employee)->toBe(1500.50)
        ->and((float)$deduction->amount_employer)->toBe(500.00)
        ->and((float)$deduction->total_amount)->toBe(2000.50)
        ->and($deduction->status)->toBe('Active');

    expect($this->employee->deductions)->toHaveCount(1)
        ->and($this->employee->activeDeductions)->toHaveCount(1);
});

test('can create employee deduction via API with amount_employee and amount_employer', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'SSS Loan'],
        ['description' => 'SSS Salary Loan', 'is_active' => true]
    );

    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/create', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'SSS Loan',
        'amount_employee' => 1800.00,
        'amount_employer' => 400.00,
        'status' => 'Active',
        'description' => 'Monthly deduction starting January 2027',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Deduction submitted for review.',
    ]);

    $this->assertDatabaseHas('employee_deductions', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'SSS Loan',
        'amount_employee' => 1800.00,
        'amount_employer' => 400.00,
        'status' => 'Pending',
    ]);
});

test('can create employee deduction using deduction_type_id when type label is omitted', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'Cash Advance'],
        ['description' => 'Advance salary repayment', 'is_active' => true]
    );

    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/create', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'amount_employee' => 1000.00,
        'amount_employer' => 0.00,
        'status' => 'Active',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $this->assertDatabaseHas('employee_deductions', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'Cash Advance',
        'amount_employee' => 1000.00,
        'amount_employer' => 0.00,
    ]);
});

test('validation error when amount fields are missing or invalid', function () {
    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/create', [
        'employee_id' => $this->employee->id,
        'type' => 'Cash Advance',
        'amount_employee' => -100,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => -2,
    ]);
});

test('can update employee deduction via API with amount_employee and amount_employer', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Uniform',
        'amount_employee' => 500.00,
        'amount_employer' => 250.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'description' => 'PPE deduction batch 1',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/update', [
        'id' => $deduction->id,
        'type' => 'Uniform & Safety Gear',
        'amount_employee' => 600.00,
        'amount_employer' => 300.00,
        'status' => 'Inactive',
        'description' => 'Updated deduction notes',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Deduction updated successfully.',
    ]);

    $deduction->refresh();
    expect($deduction->type)->toBe('Uniform & Safety Gear')
        ->and((float)$deduction->amount_employee)->toBe(600.00)
        ->and((float)$deduction->amount_employer)->toBe(300.00)
        ->and((float)$deduction->total_amount)->toBe(900.00)
        ->and($deduction->status)->toBe('Inactive')
        ->and($deduction->description)->toBe('Updated deduction notes');
});

test('can delete employee deduction via API', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Miscellaneous',
        'amount_employee' => 300.00,
        'amount_employer' => 0.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->postJson('/api/employee/deduction/delete', [
        'id' => $deduction->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
        'message' => 'Deduction deleted successfully.',
    ]);

    $this->assertSoftDeleted('employee_deductions', [
        'id' => $deduction->id,
    ]);
});

test('can list deductions for an employee via API', function () {
    EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'SSS Loan',
        'amount_employee' => 1200.00,
        'amount_employer' => 300.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'created_by' => $this->user->id,
    ]);

    EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Pag-IBIG Loan',
        'amount_employee' => 800.00,
        'amount_employer' => 200.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->getJson("/api/employee/{$this->employee->id}/deductions");

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);
    expect(count($response->json('data')))->toBe(2);
});

test('employee display view renders Deductions tab and separated amounts', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'SSS Calamity Loan',
        'amount_employee' => 1500.00,
        'amount_employer' => 500.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'description' => 'Monthly salary deduction',
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");

    $response->assertOk();
    $response->assertSee('Deductions');
    $response->assertSee('employee_deductions_display_view');
    $response->assertSee('SSS Calamity Loan');
    $response->assertSee('1,500.00');
    $response->assertSee('500.00');
    $response->assertSee('2,000.00');
    $response->assertSee('Total EE:');
    $response->assertSee('Total ER:');
    $response->assertSee('Add Deduction');

    // Assert Add Employee Deduction modal fields are one row each (col-12)
    $response->assertSee('createDeductionModal');
    $response->assertSee('Add Employee Deduction');
    $content = $response->getContent();
    expect($content)->toMatch('/<div class="col-12">\s*<label for="deduction_amount_employee"/');
    expect($content)->toMatch('/<div class="col-12">\s*<label for="deduction_amount_employer"/');
    expect($content)->toMatch('/<div class="col-12">\s*<label for="deduction_status"/');
    expect($content)->toMatch('/<div class="col-12">\s*<label for="edit_deduction_amount_employee"/');
    expect($content)->toMatch('/<div class="col-12">\s*<label for="edit_deduction_amount_employer"/');
    expect($content)->toMatch('/<div class="col-12">\s*<label for="edit_deduction_status"/');
});

test('options in employee deduction pull strictly from active list of master data deduction types', function () {
    // 1. Create active deduction type
    $activeType = DeductionType::create([
        'name' => 'Active Medical Insurance',
        'type' => 'Statutory',
        'priority' => 1,
        'is_active' => true,
    ]);

    // 2. Create inactive deduction type
    $inactiveType = DeductionType::create([
        'name' => 'Deprecated Uniform Deduction',
        'type' => 'Internal',
        'priority' => 2,
        'is_active' => false,
    ]);

    // 3. Create soft-deleted deduction type
    $deletedType = DeductionType::create([
        'name' => 'Deleted Old Fee',
        'type' => 'Internal',
        'priority' => 3,
        'is_active' => true,
    ]);
    $deletedType->delete();

    // 4. Request employee display view
    $response = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");
    $response->assertOk();

    // The active type MUST be present in the options
    $response->assertSee('Active Medical Insurance');
    $response->assertSee("data-name=\"{$activeType->name}\"", false);

    // Inactive and deleted types MUST NOT be present in the options
    $response->assertDontSee('Deprecated Uniform Deduction');
    $response->assertDontSee("data-name=\"{$inactiveType->name}\"", false);
    $response->assertDontSee('Deleted Old Fee');
    $response->assertDontSee("data-name=\"{$deletedType->name}\"", false);

    // Custom option MUST NOT be in the deduction type select options
    $content = $response->getContent();
    expect($content)->not->toContain('<option value="custom">');

    // 5. API rejects creating employee deduction with inactive deduction type id
    $apiResponse = $this->actingAs($this->user)->postJson('/api/employee/deduction/create', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $inactiveType->id,
        'amount_employee' => 100.00,
    ]);
    $apiResponse->assertOk();
    $apiResponse->assertJson([
        'status' => -2,
        'data' => [
            'deduction_type_id' => ['The selected deduction type is invalid or inactive.'],
        ],
    ]);
});

test('can create and update employee deduction with auto calculate flags via API', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'PhilHealth'],
        ['description' => 'PhilHealth Statutory', 'is_active' => true]
    );

    // Create with auto calculate flags
    $createResponse = $this->actingAs($this->user)->postJson('/api/employee/deduction/create', [
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'PhilHealth',
        'amount_employee' => 500.00,
        'auto_calculate_employee_share' => true,
        'amount_employer' => 500.00,
        'auto_calculate_employer_share' => true,
        'status' => 'Active',
    ]);

    $createResponse->assertOk();
    $createResponse->assertJson([
        'status' => 1,
        'message' => 'Deduction submitted for review.',
    ]);

    $deduction = EmployeeDeduction::where('employee_id', $this->employee->id)
        ->where('type', 'PhilHealth')
        ->first();

    expect($deduction)->not->toBeNull()
        ->and($deduction->auto_calculate_employee_share)->toBeTrue()
        ->and($deduction->auto_calculate_employer_share)->toBeTrue();

    // Update auto calculate flags
    $updateResponse = $this->actingAs($this->user)->postJson('/api/employee/deduction/update', [
        'id' => $deduction->id,
        'amount_employee' => 600.00,
        'auto_calculate_employee_share' => false,
        'amount_employer' => 600.00,
        'auto_calculate_employer_share' => true,
        'status' => 'Active',
    ]);

    $updateResponse->assertOk();
    $updateResponse->assertJson([
        'status' => 1,
        'message' => 'Deduction updated successfully.',
    ]);

    $deduction->refresh();
    expect($deduction->auto_calculate_employee_share)->toBeFalse()
        ->and($deduction->auto_calculate_employer_share)->toBeTrue();
});

test('renders auto calculate checkboxes in employee deduction modals and auto badge in display table', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'SSS Contribution'],
        ['description' => 'Social Security System', 'is_active' => true]
    );

    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'SSS Contribution',
        'amount_employee' => 900.00,
        'auto_calculate_employee_share' => true,
        'amount_employer' => 1800.00,
        'auto_calculate_employer_share' => false,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");
    $response->assertOk();

    // Verify modal checkboxes exist
    $response->assertSee('name="auto_calculate_employee_share"', false);
    $response->assertSee('name="auto_calculate_employer_share"', false);

    // Verify data attributes on edit button
    $response->assertSee('data-auto-calculate-employee-share="1"', false);
    $response->assertSee('data-auto-calculate-employer-share="0"', false);

    // Verify Auto badge is shown in table
    $response->assertSee('Auto');
});

test('employee deduction seeder attaches all deduction types to all employees with SSS auto-calculate and others fixed', function () {
    $this->seed(\Database\Seeders\EmployeeDeductionSeeder::class);

    $deductionTypesCount = DeductionType::active()->count();
    expect($deductionTypesCount)->toBeGreaterThanOrEqual(6);

    $employees = Employee::all();
    expect($employees)->not->toBeEmpty();

    foreach ($employees as $employee) {
        $deductions = EmployeeDeduction::where('employee_id', $employee->id)->get();
        expect($deductions->count())->toBeGreaterThanOrEqual($deductionTypesCount);

        // Verify SSS deduction is auto-calculated
        $sssDeduction = $deductions->first(fn ($d) => stripos($d->type, 'SSS') !== false && stripos($d->type, 'Loan') === false);
        expect($sssDeduction)->not->toBeNull()
            ->and($sssDeduction->auto_calculate_employee_share)->toBeTrue()
            ->and($sssDeduction->auto_calculate_employer_share)->toBeTrue();

        // Verify non-SSS deductions (like PhilHealth) have auto-calculate as false and positive amounts
        $philhealth = $deductions->firstWhere('type', 'PhilHealth');
        if ($philhealth) {
            expect($philhealth->auto_calculate_employee_share)->toBeFalse()
                ->and($philhealth->auto_calculate_employer_share)->toBeFalse()
                ->and((float) $philhealth->amount_employee)->toBeGreaterThan(0);
        }
    }
});

test('employee deduction seeder sets 2025 statutory formulas for SSS, PhilHealth, and Pag-IBIG', function () {
    $this->seed(\Database\Seeders\EmployeeDeductionSeeder::class);

    $sss = DeductionType::where('name', 'SSS Contribution')->first();
    expect($sss)->not->toBeNull()
        ->and($sss->employee_formula)->not->toBeEmpty()
        ->and($sss->employer_formula)->not->toBeEmpty()
        ->and($sss->disable_employer_share)->toBeFalse();

    // SSS 25,000 Monthly: MSC 25,000 -> EE 1,250 (5%), ER 2,530 (10% + 30 EC)
    expect($sss->evaluateEmployeeFormula(25000.00, 0, 'Monthly', null, null, null, 'Monthly'))->toBe(1250.0)
        ->and($sss->evaluateEmployerFormula(25000.00, 0, 'Monthly', null, null, null, 'Monthly'))->toBe(2530.0)
        // Bimonthly cutoff: half
        ->and($sss->evaluateEmployeeFormula(25000.00, 0, 'Monthly', null, null, null, 'Bimonthly'))->toBe(625.0)
        ->and($sss->evaluateEmployerFormula(25000.00, 0, 'Monthly', null, null, null, 'Bimonthly'))->toBe(1265.0);

    $philhealth = DeductionType::where('name', 'PhilHealth')->first();
    expect($philhealth)->not->toBeNull()
        ->and($philhealth->employee_formula)->not->toBeEmpty()
        ->and($philhealth->employer_formula)->not->toBeEmpty()
        ->and($philhealth->disable_employer_share)->toBeFalse();

    // PhilHealth 25,000: 2.5% = 625.00 monthly, 312.50 bimonthly
    expect($philhealth->evaluateEmployeeFormula(25000.00, 0, 'Monthly', null, null, null, 'Monthly'))->toBe(625.0)
        ->and($philhealth->evaluateEmployerFormula(25000.00, 0, 'Monthly', null, null, null, 'Monthly'))->toBe(625.0)
        ->and($philhealth->evaluateEmployeeFormula(25000.00, 0, 'Monthly', null, null, null, 'Bimonthly'))->toBe(312.5)
        ->and($philhealth->evaluateEmployerFormula(25000.00, 0, 'Monthly', null, null, null, 'Bimonthly'))->toBe(312.5);

    $pagibig = DeductionType::where('name', 'Pag-IBIG Contribution')->first();
    expect($pagibig)->not->toBeNull()
        ->and($pagibig->employee_formula)->not->toBeEmpty()
        ->and($pagibig->employer_formula)->not->toBeEmpty()
        ->and($pagibig->disable_employer_share)->toBeFalse();

    // Pag-IBIG capped at 10k: 2% = 200.00 monthly, 100.00 bimonthly
    expect($pagibig->evaluateEmployeeFormula(25000.00, 0, 'Monthly', null, null, null, 'Monthly'))->toBe(200.0)
        ->and($pagibig->evaluateEmployerFormula(25000.00, 0, 'Monthly', null, null, null, 'Monthly'))->toBe(200.0)
        ->and($pagibig->evaluateEmployeeFormula(25000.00, 0, 'Monthly', null, null, null, 'Bimonthly'))->toBe(100.0)
        ->and($pagibig->evaluateEmployerFormula(25000.00, 0, 'Monthly', null, null, null, 'Bimonthly'))->toBe(100.0);

    // Daily Rate Type evaluations (weekly 4-way split):
    // Daily Basic = 1,000 (monthly projected = 26,000)
    // SSS MSC 26,000: EE 1,300 monthly -> weekly / 4 = 325.0; ER 2,630 monthly -> weekly / 4 = 657.5
    expect($sss->evaluateEmployeeFormula(1000.00, 0, 'Daily', null, null, null, 'Pro Rata'))->toBe(325.0)
        ->and($sss->evaluateEmployerFormula(1000.00, 0, 'Daily', null, null, null, 'Pro Rata'))->toBe(657.5);

    // PhilHealth 26,000: 2.5% = 650 monthly -> weekly / 4 = 162.5
    expect($philhealth->evaluateEmployeeFormula(1000.00, 0, 'Daily', null, null, null, 'Pro Rata'))->toBe(162.5)
        ->and($philhealth->evaluateEmployerFormula(1000.00, 0, 'Daily', null, null, null, 'Pro Rata'))->toBe(162.5);

    // Pag-IBIG capped at 10k: 200 monthly -> weekly / 4 = 50.0
    expect($pagibig->evaluateEmployeeFormula(1000.00, 0, 'Daily', null, null, null, 'Pro Rata'))->toBe(50.0)
        ->and($pagibig->evaluateEmployerFormula(1000.00, 0, 'Daily', null, null, null, 'Pro Rata'))->toBe(50.0);

    // Withholding Tax:
    $tax = DeductionType::where('name', 'Withholding Tax')->first();
    expect($tax)->not->toBeNull();
    // Daily with 6,000 weekly taxable income (projected to 24,000 monthly): tax = (24,000 - 20,833.33) * 0.15 = 475.0005 -> weekly / 4 = 118.750125
    expect(round($tax->evaluateEmployeeFormula(1000.00, 0, 'Daily', null, null, null, 'Pro Rata', 6000.00), 2))->toBe(118.75);
});

test('can approve a pending deduction via review API', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Health Insurance',
        'amount_employee' => 1200.00,
        'amount_employer' => 800.00,
        'status' => EmployeeDeduction::STATUS_PENDING,
        'created_by' => $this->user->id,
    ]);

    $checker = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($checker)->postJson('/api/review/employee-deduction/approve', [
        'employee_id' => $this->employee->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $deduction->refresh();
    expect($deduction->status)->toBe('Active')
        ->and($deduction->approved_by)->toBe($checker->id)
        ->and($deduction->approved_at)->not->toBeNull()
        ->and($deduction->rejected_by)->toBeNull();
});

test('can reject a pending deduction via review API', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Disputed Loan',
        'amount_employee' => 5000.00,
        'amount_employer' => 0.00,
        'status' => EmployeeDeduction::STATUS_PENDING,
        'created_by' => $this->user->id,
    ]);

    $checker = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($checker)->postJson('/api/review/employee-deduction/reject', [
        'employee_id' => $this->employee->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 1,
    ]);

    $deduction->refresh();
    expect($deduction->status)->toBe('Rejected')
        ->and($deduction->rejected_by)->toBe($checker->id)
        ->and($deduction->rejected_at)->not->toBeNull()
        ->and($deduction->approved_by)->toBeNull();
});

test('review views render employee deduction list and display page', function () {
    $deduction = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'type' => 'Emergency Loan',
        'amount_employee' => 2500.00,
        'amount_employer' => 0.00,
        'status' => EmployeeDeduction::STATUS_PENDING,
        'created_by' => $this->user->id,
    ]);

    // Test review list view
    $listResponse = $this->actingAs($this->user)->get('/review/employee-deductions');
    $listResponse->assertOk();
    $listResponse->assertSee('Review Employee Deductions');

    // Test review display view for employee
    $displayResponse = $this->actingAs($this->user)->get("/review/employee-deduction/{$this->employee->id}");
    $displayResponse->assertOk();
    $displayResponse->assertSee('Review Pending Deductions for Jane Smith');
    $displayResponse->assertSee('Emergency Loan');
    $displayResponse->assertSee('2,500.00');
    $displayResponse->assertSee('Approve All Deductions');
    $displayResponse->assertSee('Reject All Deductions');
});

test('employee record deduction tab renders table with all active deduction types including unconfigured', function () {
    $activeType = DeductionType::firstOrCreate(
        ['name' => 'Retirement Fund'],
        ['description' => 'Voluntary retirement plan', 'is_active' => true]
    );

    $unconfiguredType = DeductionType::firstOrCreate(
        ['name' => 'Gym Membership'],
        ['description' => 'Wellness benefit deduction', 'is_active' => true]
    );

    // Only assign Retirement Fund, leave Gym Membership unconfigured
    EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $activeType->id,
        'type' => 'Retirement Fund',
        'amount_employee' => 1000.00,
        'amount_employer' => 1000.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get("/employee/{$this->employee->id}");
    $response->assertOk();

    // Verify configured deduction is rendered
    $response->assertSee('Retirement Fund');
    $response->assertSee('1,000.00');

    // Verify unconfigured deduction type is also rendered in the table with Not Configured and Configure button
    $response->assertSee('Gym Membership');
    $response->assertSee('Not Configured');
    $response->assertSee('configure-deduction-btn');
    $response->assertSee('data-deduction-type-id="' . $unconfiguredType->id . '"', false);
});

test('activating a new deduction deactivates previous active deduction of the same type', function () {
    $deductionType = DeductionType::firstOrCreate(
        ['name' => 'Company Loan'],
        ['description' => 'Employee loan', 'is_active' => true]
    );

    $checker = User::factory()->create(['is_admin' => true]);

    // First deduction: approved and active
    $ded1 = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'Company Loan',
        'amount_employee' => 1000.00,
        'amount_employer' => 0.00,
        'status' => EmployeeDeduction::STATUS_ACTIVE,
        'approved_by' => $checker->id,
        'approved_at' => now()->subDays(10),
        'created_by' => $this->user->id,
    ]);

    expect($ded1->status)->toBe('Active');

    // Second deduction of same type: submitted as Pending
    $ded2 = EmployeeDeduction::create([
        'employee_id' => $this->employee->id,
        'deduction_type_id' => $deductionType->id,
        'type' => 'Company Loan',
        'amount_employee' => 1500.00,
        'amount_employer' => 0.00,
        'status' => EmployeeDeduction::STATUS_PENDING,
        'created_by' => $this->user->id,
    ]);

    // While ded2 is pending, ded1 remains active
    $ded1->refresh();
    expect($ded1->status)->toBe('Active');

    // Now approve ded2 via Review API
    $approveResponse = $this->actingAs($checker)->postJson('/api/review/employee-deduction/approve', [
        'employee_id' => $this->employee->id,
    ]);
    $approveResponse->assertOk();

    // Verify ded2 is Active and ded1 was automatically set to Inactive
    $ded1->refresh();
    $ded2->refresh();

    expect($ded2->status)->toBe('Active')
        ->and($ded1->status)->toBe('Inactive');

    // Verify employee activeDeductions only returns the latest approved deduction
    $activeDeds = $this->employee->activeDeductions()->get();
    expect($activeDeds)->toHaveCount(1)
        ->and($activeDeds->first()->id)->toBe($ded2->id)
        ->and((float) $activeDeds->first()->amount_employee)->toBe(1500.00);
});
