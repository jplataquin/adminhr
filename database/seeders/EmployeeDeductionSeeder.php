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
                'employee_formula' => "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\n"
                    . "let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n"
                    . "// Map salary to 2025 MSC brackets (₱5,000 min, ₱35,000 max in ₱500 steps)\n"
                    . "let msc = Math.min(35000, Math.max(5000, Math.round(salary / 500) * 500));\n\n"
                    . "// Compute 5% employee monthly share (covers Regular SSS + WISP)\n"
                    . "let eeMonthly = msc * 0.05;\n\n"
                    . "// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\n"
                    . "RateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);",
                'employer_formula' => "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\n"
                    . "let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n"
                    . "// Map salary to 2025 MSC brackets (₱5,000 min, ₱35,000 max in ₱500 steps)\n"
                    . "let msc = Math.min(35000, Math.max(5000, Math.round(salary / 500) * 500));\n\n"
                    . "// Determine EC (Employees' Compensation): ₱10 if MSC < ₱15,000; ₱30 if MSC >= ₱15,000\n"
                    . "let ec = msc >= 15000 ? 30 : 10;\n\n"
                    . "// Compute 10% employer share (covers Regular SSS + WISP) and add EC premium\n"
                    . "let erMonthly = (msc * 0.10) + ec;\n\n"
                    . "// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\n"
                    . "RateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);",
                'description' => 'Social Security System statutory contribution',
                'disable_employer_share' => false,
                'is_active' => true,
            ],
            [
                'name' => 'PhilHealth',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 2,
                'employee_formula' => "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\n"
                    . "let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n"
                    . "// Bound salary to PhilHealth statutory floor (₱10,000) and ceiling (₱100,000)\n"
                    . "let base = Math.min(100000, Math.max(10000, salary));\n\n"
                    . "// Compute 2.5% employee monthly share\n"
                    . "let eeMonthly = base * 0.025;\n\n"
                    . "// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\n"
                    . "RateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);",
                'employer_formula' => "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\n"
                    . "let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n"
                    . "// Bound salary to PhilHealth statutory floor (₱10,000) and ceiling (₱100,000)\n"
                    . "let base = Math.min(100000, Math.max(10000, salary));\n\n"
                    . "// Compute 2.5% employer counterpart monthly share\n"
                    . "let erMonthly = base * 0.025;\n\n"
                    . "// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\n"
                    . "RateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);",
                'description' => 'PhilHealth national health insurance contribution',
                'disable_employer_share' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Pag-IBIG Contribution',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 3,
                'employee_formula' => "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\n"
                    . "let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n"
                    . "// Cap salary basis to Pag-IBIG maximum compensation ceiling of ₱10,000\n"
                    . "let base = Math.min(10000, salary);\n\n"
                    . "// Employee rate: 1% if income <= ₱1,500, or 2% if income > ₱1,500 (max ₱200/mo)\n"
                    . "let eeMonthly = base <= 1500 ? (base * 0.01) : (base * 0.02);\n\n"
                    . "// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\n"
                    . "RateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);",
                'employer_formula' => "// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)\n"
                    . "let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;\n\n"
                    . "// Cap salary basis to Pag-IBIG maximum compensation ceiling of ₱10,000\n"
                    . "let base = Math.min(10000, salary);\n\n"
                    . "// Employer counterpart rate is fixed at 2% of the salary basis (max ₱200/mo)\n"
                    . "let erMonthly = base * 0.02;\n\n"
                    . "// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\n"
                    . "RateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);",
                'description' => 'Home Development Mutual Fund contribution',
                'disable_employer_share' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Withholding Tax',
                'type' => DeductionType::TYPE_STATUTORY,
                'priority' => 4,
                'employee_formula' => "// Determine monthly taxable income (scale weekly [x4] or bimonthly [x2] cutoff to monthly equivalent)\n"
                    . "let monthlyTaxable = RateType === 'Daily' ? (TaxableIncome * 4) : (CalculationType === 'Bimonthly' ? (TaxableIncome * 2) : TaxableIncome);\n\n"
                    . "// Calculate monthly tax based on 2023+ BIR TRAIN Law graduated tax brackets\n"
                    . "let tax = 0;\n"
                    . "if (monthlyTaxable <= 20833.33) {\n"
                    . "    tax = 0;\n"
                    . "} else if (monthlyTaxable <= 33333.33) {\n"
                    . "    tax = (monthlyTaxable - 20833.33) * 0.15;\n"
                    . "} else if (monthlyTaxable <= 66666.67) {\n"
                    . "    tax = 1875 + ((monthlyTaxable - 33333.33) * 0.20);\n"
                    . "} else if (monthlyTaxable <= 166666.67) {\n"
                    . "    tax = 8541.67 + ((monthlyTaxable - 66666.67) * 0.25);\n"
                    . "} else if (monthlyTaxable <= 666666.67) {\n"
                    . "    tax = 33541.67 + ((monthlyTaxable - 166666.67) * 0.30);\n"
                    . "} else {\n"
                    . "    tax = 183541.67 + ((monthlyTaxable - 666666.67) * 0.35);\n"
                    . "}\n\n"
                    . "// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount\n"
                    . "RateType === 'Daily' ? (tax / 4) : (CalculationType === 'Bimonthly' ? (tax / 2) : tax);",
                'employer_formula' => null,
                'disable_employer_share' => true,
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
            DeductionType::updateOrCreate(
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
