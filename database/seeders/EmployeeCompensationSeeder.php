<?php

namespace Database\Seeders;

use App\Models\DeductionType;
use App\Models\Employee;
use App\Models\EmployeeCompensation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EmployeeCompensationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure test employees exist
        if (Employee::count() === 0) {
            $this->call(EmployeeSeeder::class);
        }

        $admin = User::first() ?? User::factory()->create([
            'name' => 'System Admin',
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        $employees = Employee::orderBy('id')->get();
        if ($employees->isEmpty()) {
            if ($this->command) {
                $this->command->warn('No employees available to seed compensations.');
            }
            return;
        }

        // Available deduction types for optional association
        $deductionTypes = DeductionType::all();
        $sssLoan = $deductionTypes->firstWhere('name', 'SSS Loan');
        $tax = $deductionTypes->firstWhere('name', 'Withholding Tax');
        $uniform = $deductionTypes->firstWhere('name', 'Uniform');

        // Map test employees by email for deterministic seeding
        $employeeByEmail = $employees->keyBy('email');

        // 1. Active Compensations for key test employees
        $activePackages = [
            'test.juan.delacruz@example.com' => [
                'type' => EmployeeCompensation::TYPE_MONTHLY,
                'basic' => 45000.00,
                'basic_notes' => 'Base monthly salary for Senior Civil Engineer',
                'allowance' => 3000.00,
                'allowance_notes' => 'Monthly communication and transport allowance',
                'overtime' => true,
                'thirteenth_month' => true,
                'sss' => true,
                'philhealth' => true,
                'pagibig' => true,
                'package_notes' => 'Regular employee compensation package with standard statutory benefits',
                'deduction_type_ids' => array_values(array_filter([$tax?->id, $sssLoan?->id])),
            ],
            'test.maria.santos@example.com' => [
                'type' => EmployeeCompensation::TYPE_MONTHLY,
                'basic' => 32000.00,
                'basic_notes' => 'Base monthly salary for Senior Accountant',
                'allowance' => 2500.00,
                'allowance_notes' => 'Monthly professional allowance',
                'overtime' => true,
                'thirteenth_month' => true,
                'sss' => true,
                'philhealth' => true,
                'pagibig' => true,
                'package_notes' => 'Standard compensation package for Accounting Department',
                'deduction_type_ids' => array_values(array_filter([$tax?->id])),
            ],
            'test.jose.rizal@example.com' => [
                'type' => EmployeeCompensation::TYPE_MONTHLY,
                'basic' => 24000.00,
                'basic_notes' => 'Probationary monthly base pay for HR Associate',
                'allowance' => 1500.00,
                'allowance_notes' => 'Monthly meal allowance',
                'overtime' => true,
                'thirteenth_month' => true,
                'sss' => true,
                'philhealth' => true,
                'pagibig' => true,
                'package_notes' => 'Probationary compensation package with standard benefits',
                'deduction_type_ids' => array_values(array_filter([$uniform?->id])),
            ],
            'test.gabriela.silang@example.com' => [
                'type' => EmployeeCompensation::TYPE_DAILY,
                'basic' => 650.00,
                'basic_notes' => 'Daily minimum rate for Warehouse Operations',
                'allowance' => 100.00,
                'allowance_notes' => 'Daily hazard and transportation allowance',
                'overtime' => true,
                'thirteenth_month' => false,
                'sss' => true,
                'philhealth' => true,
                'pagibig' => true,
                'package_notes' => 'Contractual daily rate package',
                'deduction_type_ids' => [],
            ],
            'test.melchora.ramos@example.com' => [
                'type' => EmployeeCompensation::TYPE_MONTHLY,
                'basic' => 55000.00,
                'basic_notes' => 'Executive base pay for Operations Manager',
                'allowance' => 6000.00,
                'allowance_notes' => 'Executive vehicle and representation allowance',
                'overtime' => false,
                'thirteenth_month' => true,
                'sss' => true,
                'philhealth' => true,
                'pagibig' => true,
                'package_notes' => 'Managerial compensation package (exempt from overtime)',
                'deduction_type_ids' => array_values(array_filter([$tax?->id])),
            ],
        ];

        foreach ($activePackages as $email => $data) {
            $employee = $employeeByEmail->get($email) ?? $employees->first();
            if (!$employee) {
                continue;
            }

            $deductionIds = $data['deduction_type_ids'];
            unset($data['deduction_type_ids']);

            $compensation = EmployeeCompensation::where('employee_id', $employee->id)
                ->where('status', EmployeeCompensation::STATUS_ACTIVE)
                ->first();

            if (!$compensation) {
                $compensation = new EmployeeCompensation();
            }

            $compensation->fill(array_merge($data, [
                'employee_id' => $employee->id,
                'status' => EmployeeCompensation::STATUS_ACTIVE,
                'created_by' => $admin->id,
                'approved_by' => $admin->id,
                'approved_at' => Carbon::now()->subDays(30),
            ]));
            $compensation->save();

            if (!empty($deductionIds)) {
                $compensation->deductionTypes()->sync($deductionIds);
            }
        }

        // 2. Pending Compensations (awaiting review/approval)
        // Scenario A: Pending promotion/adjustment for an existing employee who has an active package
        // Scenario B: Pending initial compensation for an employee without an active package
        $pendingPackages = [
            'test.juan.delacruz@example.com' => [
                'type' => EmployeeCompensation::TYPE_MONTHLY,
                'basic' => 52000.00,
                'basic_notes' => 'Proposed salary adjustment for Lead Civil Engineer role',
                'allowance' => 4500.00,
                'allowance_notes' => 'Updated representation allowance',
                'overtime' => false,
                'thirteenth_month' => true,
                'sss' => true,
                'philhealth' => true,
                'pagibig' => true,
                'package_notes' => 'Pending annual promotion review and salary increase',
                'deduction_type_ids' => array_values(array_filter([$tax?->id])),
            ],
            'test.andres.bonifacio@example.com' => [
                'type' => EmployeeCompensation::TYPE_MONTHLY,
                'basic' => 38000.00,
                'basic_notes' => 'Proposed regular employment rate for Mechanical Engineer',
                'allowance' => 2000.00,
                'allowance_notes' => 'Standard monthly engineering allowance',
                'overtime' => true,
                'thirteenth_month' => true,
                'sss' => true,
                'philhealth' => true,
                'pagibig' => true,
                'package_notes' => 'Initial onboarding compensation package submitted for review',
                'deduction_type_ids' => array_values(array_filter([$uniform?->id])),
            ],
            'test.melchora.ramos@example.com' => [
                'type' => EmployeeCompensation::TYPE_MONTHLY,
                'basic' => 62000.00,
                'basic_notes' => 'Annual merit increase adjustment',
                'allowance' => 7000.00,
                'allowance_notes' => 'Executive allowance adjustment',
                'overtime' => false,
                'thirteenth_month' => true,
                'sss' => true,
                'philhealth' => true,
                'pagibig' => true,
                'package_notes' => 'Pending executive committee review',
                'deduction_type_ids' => array_values(array_filter([$tax?->id])),
            ],
        ];

        foreach ($pendingPackages as $email => $data) {
            $employee = $employeeByEmail->get($email) ?? $employees->last();
            if (!$employee) {
                continue;
            }

            $deductionIds = $data['deduction_type_ids'];
            unset($data['deduction_type_ids']);

            $compensation = EmployeeCompensation::where('employee_id', $employee->id)
                ->where('status', EmployeeCompensation::STATUS_PENDING)
                ->where('basic_notes', $data['basic_notes'])
                ->first();

            if (!$compensation) {
                $compensation = new EmployeeCompensation();
            }

            $compensation->fill(array_merge($data, [
                'employee_id' => $employee->id,
                'status' => EmployeeCompensation::STATUS_PENDING,
                'created_by' => $admin->id,
                'approved_by' => null,
                'approved_at' => null,
            ]));
            $compensation->save();

            if (!empty($deductionIds)) {
                $compensation->deductionTypes()->sync($deductionIds);
            }
        }

        // 3. Ensure all other employees have appropriate compensation packages
        foreach ($employees as $employee) {
            $hasActive = EmployeeCompensation::where('employee_id', $employee->id)
                ->where('status', EmployeeCompensation::STATUS_ACTIVE)
                ->exists();

            $hasPending = EmployeeCompensation::where('employee_id', $employee->id)
                ->where('status', EmployeeCompensation::STATUS_PENDING)
                ->exists();

            if (!$hasActive && !$hasPending) {
                $isContractual = $employee->employment_status === 'CONT';
                $isProbationary = $employee->employment_status === 'PROB';

                $comp = new EmployeeCompensation();
                $comp->fill([
                    'employee_id' => $employee->id,
                    'type' => $isContractual ? EmployeeCompensation::TYPE_DAILY : EmployeeCompensation::TYPE_MONTHLY,
                    'basic' => $isContractual ? 680.00 : ($isProbationary ? 22000.00 : 30000.00),
                    'basic_notes' => $isContractual ? 'Standard contractual daily rate' : 'Standard monthly base salary',
                    'allowance' => $isContractual ? 100.00 : 2000.00,
                    'allowance_notes' => 'Standard allowance',
                    'overtime' => true,
                    'thirteenth_month' => !$isContractual,
                    'sss' => true,
                    'philhealth' => true,
                    'pagibig' => true,
                    'package_notes' => 'Standard compensation package for ' . $employee->employment_status,
                    'status' => EmployeeCompensation::STATUS_ACTIVE,
                    'created_by' => $admin->id,
                    'approved_by' => $admin->id,
                    'approved_at' => Carbon::now()->subDays(15),
                ]);
                $comp->save();

                if ($tax) {
                    $comp->deductionTypes()->sync([$tax->id]);
                }
            }
        }

        if ($this->command) {
            $this->command->info('Employee compensation packages (active and pending) seeded successfully.');
        }
    }
}
