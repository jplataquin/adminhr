<?php

namespace Database\Seeders;

use App\Models\DeductionType;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeDeductionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::first() ?? User::factory()->create([
            'name' => 'Local Admin',
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        // 1. Ensure standard deduction types exist
        $standardTypes = [
            [
                'name' => 'SSS Contribution',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 1,
                'employee_formula' => 'Basic * 0.045',
                'employer_formula' => 'Basic * 0.095',
                'description' => 'Social Security System statutory contribution',
                'is_active' => true,
            ],
            [
                'name' => 'PhilHealth',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 2,
                'employee_formula' => 'Basic * 0.025',
                'employer_formula' => 'Basic * 0.025',
                'description' => 'PhilHealth national health insurance contribution',
                'is_active' => true,
            ],
            [
                'name' => 'Pag-IBIG Contribution',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 3,
                'employee_formula' => '200',
                'employer_formula' => '200',
                'description' => 'Home Development Mutual Fund contribution',
                'is_active' => true,
            ],
            [
                'name' => 'Withholding Tax',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 4,
                'description' => 'Bureau of Internal Revenue withholding tax',
                'is_active' => true,
            ],
            [
                'name' => 'SSS Loan',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 5,
                'description' => 'SSS salary loan amortization',
                'is_active' => true,
            ],
            [
                'name' => 'Pag-IBIG Loan',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 6,
                'description' => 'Pag-IBIG multi-purpose loan amortization',
                'is_active' => true,
            ],
            [
                'name' => 'Cash Advance',
                'type' => DeductionType::TYPE_INTERNAL,
                'priority' => 7,
                'description' => 'Company short-term cash advance repayment',
                'is_active' => true,
            ],
            [
                'name' => 'Uniform',
                'type' => DeductionType::TYPE_INTERNAL,
                'priority' => 8,
                'description' => 'Company uniform and equipment deduction',
                'is_active' => true,
            ],
        ];

        foreach ($standardTypes as $typeData) {
            DeductionType::firstOrCreate(
                ['name' => $typeData['name']],
                $typeData
            );
        }

        $allDeductionTypes = DeductionType::active()->ordered()->get();
        $employees = Employee::all();

        if ($employees->isEmpty()) {
            return;
        }

        // Fixed amounts for non-auto calculated deduction types
        $fixedAmounts = [
            'PhilHealth' => ['employee' => 250.00, 'employer' => 250.00],
            'Pag-IBIG Contribution' => ['employee' => 200.00, 'employer' => 200.00],
            'Pag-IBIG' => ['employee' => 200.00, 'employer' => 200.00],
            'Withholding Tax' => ['employee' => 500.00, 'employer' => 0.00],
            'SSS Loan' => ['employee' => 750.00, 'employer' => 0.00],
            'Pag-IBIG Loan' => ['employee' => 500.00, 'employer' => 0.00],
            'Cash Advance' => ['employee' => 1000.00, 'employer' => 0.00],
            'Uniform' => ['employee' => 150.00, 'employer' => 0.00],
        ];

        foreach ($employees as $employee) {
            foreach ($allDeductionTypes as $dt) {
                // SSS Contribution is auto calculated
                $isSss = (stripos($dt->name, 'SSS') !== false && stripos($dt->name, 'Loan') === false)
                    || strcasecmp($dt->name, 'SSS') === 0
                    || stripos($dt->name, 'SSS Contribution') !== false;

                if ($isSss) {
                    $autoCalc = true;
                    $amountEe = 0.00;
                    $amountEr = 0.00;
                } else {
                    $autoCalc = false;
                    $defaultPair = $fixedAmounts[$dt->name] ?? ['employee' => 200.00, 'employer' => 0.00];
                    $amountEe = $defaultPair['employee'];
                    $amountEr = $defaultPair['employer'];
                }

                EmployeeDeduction::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'deduction_type_id' => $dt->id,
                    ],
                    [
                        'type' => $dt->name,
                        'status' => EmployeeDeduction::STATUS_ACTIVE,
                        'amount_employee' => $amountEe,
                        'amount_employer' => $amountEr,
                        'auto_calculate_employee_share' => $autoCalc,
                        'auto_calculate_employer_share' => $autoCalc,
                        'description' => "Standard {$dt->name} deduction",
                        'created_by' => $admin->id,
                    ]
                );
            }
        }
    }
}
