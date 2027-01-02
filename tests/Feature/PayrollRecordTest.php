<?php

use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Support\Carbon;

it('can create a payroll record with required fields', function () {
    $creator = User::factory()->create();
    $approver = User::factory()->create();
    $approvedAt = Carbon::now()->startOfSecond();

    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'employee_rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => 'approved',
        'created_by' => $creator->id,
        'approved_by' => $approver->id,
        'approved_at' => $approvedAt,
    ]);

    expect($record->exists)->toBeTrue();
    expect($record->date_from->format('Y-m-d'))->toBe('2026-01-01');
    expect($record->date_to->format('Y-m-d'))->toBe('2026-01-15');
    expect($record->employee_rate_type)->toBe('daily');
    expect($record->rate_type)->toBe('daily');
    expect($record->pay_type)->toBe('Regular');
    expect($record->status)->toBe('approved');
    expect($record->created_by)->toBe($creator->id);
    expect($record->createdBy->id)->toBe($creator->id);
    expect($record->created_at)->not->toBeNull();
    expect($record->approvedBy->id)->toBe($approver->id);

    $this->assertDatabaseHas('payroll_records', [
        'id' => $record->id,
        'employee_rate_type' => 'daily',
        'pay_type' => 'Regular',
        'status' => 'approved',
        'created_by' => $creator->id,
        'approved_by' => $approver->id,
    ]);
});

it('can create a payroll record without an approver', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-02-01',
        'date_to' => '2026-02-15',
        'employee_rate_type' => 'monthly',
        'status' => 'pending',
    ]);

    expect($record->exists)->toBeTrue();
    expect($record->approved_by)->toBeNull();
    expect($record->approved_at)->toBeNull();
    expect($record->approvedBy)->toBeNull();
    expect($record->pay_type)->toBe('Regular');
    expect($record->employee_rate_type)->toBe('monthly');
    expect($record->rate_type)->toBe('monthly');

    $this->assertDatabaseHas('payroll_records', [
        'id' => $record->id,
        'employee_rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
        'approved_by' => null,
        'approved_at' => null,
    ]);
});

it('defaults pay_type to Regular when creating record', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'daily',
        'status' => 'pending',
    ]);

    expect($record->pay_type)->toBe('Regular');

    $this->assertDatabaseHas('payroll_records', [
        'id' => $record->id,
        'pay_type' => 'Regular',
    ]);
});

it('defaults status to DRAFT when creating a payroll record', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-03-01',
        'date_to' => '2026-03-15',
        'rate_type' => 'daily',
    ]);

    expect($record->status)->toBe(PayrollRecord::STATUS_DRAFT);
    expect($record->status)->toBe('DRAFT');

    $this->assertDatabaseHas('payroll_records', [
        'id' => $record->id,
        'status' => 'DRAFT',
    ]);
});

it('provides status constants and statuses list on PayrollRecord model', function () {
    expect(PayrollRecord::STATUS_DRAFT)->toBe('DRAFT');
    expect(PayrollRecord::STATUS_PENDING)->toBe('Pending');
    expect(PayrollRecord::STATUS_APPROVED)->toBe('Approved');
    expect(PayrollRecord::STATUS_REJECTED)->toBe('Rejected');

    expect(PayrollRecord::statuses())->toBe([
        PayrollRecord::STATUS_DRAFT,
        PayrollRecord::STATUS_PENDING,
        PayrollRecord::STATUS_APPROVED,
        PayrollRecord::STATUS_REJECTED,
    ]);
});

it('can create a payroll record with various pay_type values like 13th Month, Separation, and Retirement', function ($payType) {
    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-31',
        'rate_type' => 'monthly',
        'pay_type' => $payType,
        'status' => 'pending',
    ]);

    expect($record->pay_type)->toBe($payType);

    $this->assertDatabaseHas('payroll_records', [
        'id' => $record->id,
        'pay_type' => $payType,
    ]);
})->with([
    'Regular',
    '13th Month',
    'Separation',
    'Retirement',
]);

it('provides pay_type constants and options array on PayrollRecord model', function () {
    expect(PayrollRecord::PAY_TYPE_REGULAR)->toBe('Regular');
    expect(PayrollRecord::PAY_TYPE_13TH_MONTH)->toBe('13th Month');
    expect(PayrollRecord::PAY_TYPE_SEPARATION)->toBe('Separation');
    expect(PayrollRecord::PAY_TYPE_RETIREMENT)->toBe('Retirement');

    $options = PayrollRecord::pay_type_options();
    expect($options)->toBe([
        'Regular' => 'Regular',
        '13th Month' => '13th Month',
        'Separation' => 'Separation',
        'Retirement' => 'Retirement',
    ]);

    $types = PayrollRecord::pay_types();
    expect($types)->toContain('Regular', '13th Month', 'Separation', 'Retirement');
});

it('supports optional employment_status field for Regular, Probationary, and Contractual', function ($status) {
    $record = PayrollRecord::create([
        'date_from' => '2026-01-01',
        'date_to' => '2026-01-15',
        'rate_type' => 'daily',
        'employment_status' => $status,
    ]);

    expect($record->employment_status)->toBe($status);
    $this->assertDatabaseHas('payroll_records', [
        'id' => $record->id,
        'employment_status' => $status,
    ]);
})->with([
    'Regular',
    'Probationary',
    'Contractual',
    null,
]);

it('hardcodes allowed employment statuses strictly to Regular, Probationary, and Contractual', function () {
    expect(PayrollRecord::EMPLOYMENT_STATUS_REGULAR)->toBe('Regular');
    expect(PayrollRecord::EMPLOYMENT_STATUS_PROBATIONARY)->toBe('Probationary');
    expect(PayrollRecord::EMPLOYMENT_STATUS_CONTRACTUAL)->toBe('Contractual');

    $statuses = PayrollRecord::allowed_employment_statuses();
    expect($statuses)->toBe([
        'Regular' => 'Regular',
        'Probationary' => 'Probationary',
        'Contractual' => 'Contractual',
    ]);

    expect(PayrollRecord::mapEmploymentStatusToCode('Regular'))->toBe('REGU');
    expect(PayrollRecord::mapEmploymentStatusToCode('Probationary'))->toBe('PROB');
    expect(PayrollRecord::mapEmploymentStatusToCode('Contractual'))->toBe('CONT');
    expect(PayrollRecord::mapEmploymentStatusToCode('Resigned'))->toBeNull();
});

it('calculates regular days using NON_WORKING_DAYS system registry key', function () {
    // Period: Dec 1, 2026 (Tue) to Dec 15, 2026 (Tue) -> 15 calendar days
    // Sundays: Dec 6, Dec 13 -> 2 Sundays
    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // With default NON_WORKING_DAYS = ['Sunday']
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Sunday']), 'json');
    expect($record->calculateRegularDays())->toBe(13);

    // With NON_WORKING_DAYS = ['Saturday', 'Sunday'] -> 2 Saturdays + 2 Sundays = 4 weekend days
    \App\Models\SystemRegistry::set('NON_WORKING_DAYS', json_encode(['Saturday', 'Sunday']), 'json');
    expect($record->calculateRegularDays())->toBe(11);

    // With inverted dates
    $invalidRecord = PayrollRecord::create([
        'date_from' => '2026-12-15',
        'date_to' => '2026-12-01',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);
    expect($invalidRecord->calculateRegularDays())->toBe(0);
});

it('supports snapshot accessor, mutator, and deduction types / column flags helper methods', function () {
    $record = PayrollRecord::create([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => 'pending',
    ]);

    // Initially snapshot helpers return null
    expect($record->snapshot)->toBeNull();
    expect($record->getSnapshotDeductionTypes())->toBeNull();
    expect($record->getSnapshotColumnFlags())->toBeNull();
    expect($record->getSnapshotToggles())->toBeNull();

    // Assign snapshot via accessor
    $record->snapshot = [
        'WORKING_DAYS_PER_YEAR' => 313,
        'deduction_toggles' => [
            1 => true,
            2 => false,
        ],
        'column_flags' => [
            1 => ['disable_employer_share' => false, 'is_toggled' => true],
            2 => ['disable_employer_share' => true, 'is_toggled' => false],
        ],
        'deduction_types' => [
            [
                'id' => 1,
                'name' => 'SSS',
                'priority' => 1,
                'disable_employer_share' => false,
                'is_toggled' => true,
            ],
            [
                'id' => 2,
                'name' => 'PhilHealth',
                'priority' => 2,
                'disable_employer_share' => true,
                'is_toggled' => false,
            ],
        ],
    ];
    $record->save();
    $record->refresh();

    expect($record->snapshot)->toBeArray();
    expect($record->registry_snapshot)->toBeArray();
    expect($record->getSnapshotToggles())->toBe([
        1 => true,
        2 => false,
    ]);
    expect($record->getSnapshotColumnFlags()[1]['disable_employer_share'])->toBeFalse();

    // onlyToggled = true (default) returns only toggled deduction types
    $toggledOnly = $record->getSnapshotDeductionTypes();
    expect($toggledOnly)->toHaveCount(1);
    expect($toggledOnly->first()->name)->toBe('SSS');
    expect($toggledOnly->first()->id)->toBe(1);
    expect($toggledOnly->first()->disable_employer_share)->toBeFalse();

    // onlyToggled = false returns all snapshotted deduction types
    $allSnapTypes = $record->getSnapshotDeductionTypes(onlyToggled: false);
    expect($allSnapTypes)->toHaveCount(2);
    expect($allSnapTypes->pluck('name')->toArray())->toBe(['SSS', 'PhilHealth']);
});

it('shows print payslips 2x2 grid button on approved payroll record and renders batch print page', function () {
    $admin = \App\Models\User::factory()->create(['is_admin' => true]);

    $record = PayrollRecord::create([
        'date_from' => '2026-06-01',
        'date_to' => '2026-06-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_APPROVED,
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    // Create 5 employees with entries so it spans 2 pages (Page 1: 4, Page 2: 1)
    for ($i = 1; $i <= 5; $i++) {
        $emp = \App\Models\Employee::factory()->create([
            'prefix'     => null,
            'firstname'  => "Emp{$i}",
            'middlename' => null,
            'lastname'   => "Worker",
        ]);

        \App\Models\PayrollEntry::create([
            'payroll_record_id' => $record->id,
            'employee_id'       => $emp->id,
            'gross_basic'       => 20000,
            'gross_allowance'   => 1500,
            'days'              => 0,
            'net_basic'         => 20000,
            'net_overtime'      => 0,
            'net_allowance'     => 1500,
        ]);
    }

    // Check display page shows the 2x2 print button
    $displayResponse = $this->actingAs($admin)->get("/payroll/{$record->id}");
    $displayResponse->assertOk();
    $displayResponse->assertSee(route('payroll.payslips.print', $record->id));
    $displayResponse->assertSee('Print Payslips (2x2)');

    // Access the batch 2x2 payslips print page
    $printResponse = $this->actingAs($admin)->get("/payroll/{$record->id}/payslips/print");
    $printResponse->assertOk();

    // Verify 2x2 grid container and page breakdown
    $printResponse->assertSee('Batch Payslips Print Preview (A4 2x2 Grid)');
    $printResponse->assertSee('5 Employees');
    $printResponse->assertSee('2 Pages');
    $printResponse->assertSee('a4-sheet', false);
    $printResponse->assertSee('payslip-cell', false);

    // Verify employee names are rendered on their respective 1/4 A4 quadrant slips
    $printResponse->assertSee('Emp1 Worker');
    $printResponse->assertSee('Emp5 Worker');
    $printResponse->assertSee('NET TAKE-HOME PAY');
});

it('does not show print payslips 2x2 grid button on unapproved draft payroll records', function () {
    $admin = \App\Models\User::factory()->create(['is_admin' => true]);

    $draftRecord = PayrollRecord::create([
        'date_from' => '2026-06-01',
        'date_to' => '2026-06-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
    ]);

    $response = $this->actingAs($admin)->get("/payroll/{$draftRecord->id}");
    $response->assertOk();
    $response->assertDontSee('Print Payslips (2x2)');
});

it('allows deleting a payroll record with status DRAFT and cascades related records', function () {
    $user = User::factory()->create();
    $employee = \App\Models\Employee::factory()->create();

    $draftRecord = PayrollRecord::create([
        'date_from' => '2026-07-01',
        'date_to' => '2026-07-15',
        'rate_type' => 'monthly',
        'pay_type' => 'Regular',
        'status' => PayrollRecord::STATUS_DRAFT,
        'created_by' => $user->id,
    ]);

    $entry = \App\Models\PayrollEntry::create([
        'payroll_record_id' => $draftRecord->id,
        'employee_id' => $employee->id,
        'gross_basic' => 15000.00,
        'gross_allowance' => 1000.00,
        'days' => 0,
        'net_basic' => 15000.00,
        'net_allowance' => 1000.00,
    ]);

    $exclusion = \App\Models\PayrollRecordExclusion::create([
        'payroll_record_id' => $draftRecord->id,
        'employee_id' => $employee->id,
    ]);

    $result = $draftRecord->delete();

    expect($result)->toBeTrue();
    $this->assertDatabaseMissing('payroll_records', ['id' => $draftRecord->id]);
    $this->assertDatabaseMissing('payroll_entries', ['id' => $entry->id]);
    $this->assertDatabaseMissing('payroll_record_exclusions', ['id' => $exclusion->id]);
});

it('prevents deleting a payroll record when status is not DRAFT', function () {
    $user = User::factory()->create();

    $nonDraftStatuses = [
        PayrollRecord::STATUS_PENDING,
        PayrollRecord::STATUS_APPROVED,
        PayrollRecord::STATUS_REJECTED,
    ];

    foreach ($nonDraftStatuses as $status) {
        $record = PayrollRecord::create([
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-15',
            'rate_type' => 'monthly',
            'pay_type' => 'Regular',
            'status' => $status,
            'created_by' => $user->id,
        ]);

        $result = $record->delete();

        expect($result)->toBeFalse();
        $this->assertDatabaseHas('payroll_records', [
            'id' => $record->id,
            'status' => $status,
        ]);
    }
});

