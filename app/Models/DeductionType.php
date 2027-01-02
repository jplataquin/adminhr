<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DeductionType extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_STATUTORY = 'Statutory';
    public const TYPE_INTERNAL = 'Internal';

    protected $table = 'deduction_types';

    protected $fillable = [
        'name',
        'type',
        'priority',
        'employee_formula',
        'employer_formula',
        'description',
        'is_active',
        'disable_employer_share',
        'enable_exceed_employee',
        'enable_exceed_employer',
    ];

    protected $casts = [
        'priority' => 'integer',
        'is_active' => 'boolean',
        'disable_employer_share' => 'boolean',
        'enable_exceed_employee' => 'boolean',
        'enable_exceed_employer' => 'boolean',
    ];

    protected $attributes = [
        'type' => self::TYPE_STATUTORY,
        'priority' => 0,
        'is_active' => true,
        'disable_employer_share' => true,
        'enable_exceed_employee' => false,
        'enable_exceed_employer' => false,
    ];

    public function getFormulaAttribute(): ?string
    {
        return $this->employee_formula;
    }

    public function setFormulaAttribute(?string $value): void
    {
        $this->attributes['employee_formula'] = $value;
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(EmployeeDeduction::class, 'deduction_type_id');
    }

    public function compensations(): BelongsToMany
    {
        return $this->belongsToMany(EmployeeCompensation::class, 'employee_compensation_deduction_types', 'deduction_type_id', 'employee_compensation_id')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeStatutory($query)
    {
        return $query->where('type', self::TYPE_STATUTORY);
    }

    public function scopeInternal($query)
    {
        return $query->where('type', self::TYPE_INTERNAL);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('priority', 'asc')->orderBy('name', 'asc');
    }

    public function evaluateEmployeeFormula(
        float $basic = 0.0,
        float $allowance = 0.0,
        string|Employee|EmployeeCompensation|\ScriptLite\Engine|null $rateType = 'Monthly',
        ?\ScriptLite\Engine $engine = null,
        ?float $netBasic = null,
        ?float $netAllowance = null,
        ?string $calculationType = null,
        ?float $taxableIncome = null,
        ?float $dailyFactor = null
    ): float {
        if (empty($this->employee_formula)) {
            return 0.0;
        }

        $actualRateType = 'Monthly';

        if ($rateType instanceof \ScriptLite\Engine) {
            $engine = $rateType;
        } elseif ($rateType instanceof Employee) {
            $latest = $rateType->latestApprovedCompensation();
            $actualRateType = $latest ? $latest->type : 'Monthly';
            if ($basic === 0.0 && $latest) {
                $basic = (float) $latest->basic;
            }
            if ($allowance === 0.0 && $latest && $latest->allowance) {
                $allowance = (float) $latest->allowance;
            }
        } elseif ($rateType instanceof EmployeeCompensation) {
            $actualRateType = $rateType->type;
        } elseif (is_string($rateType) && !empty($rateType)) {
            $actualRateType = $rateType;
        }

        $resolvedNetBasic = $netBasic !== null ? $netBasic : $basic;
        $resolvedNetAllowance = $netAllowance !== null ? $netAllowance : $allowance;
        $resolvedCalculationType = $calculationType ?? 'Pro Rata';
        $resolvedTaxableIncome = $taxableIncome !== null ? $taxableIncome : ($resolvedNetBasic + $resolvedNetAllowance);
        $resolvedDailyFactor = $dailyFactor !== null ? $dailyFactor : (float) SystemRegistry::get('DAILY_RATE_MONTH_FACTOR', 26.0);
        if ($resolvedDailyFactor <= 0) {
            $resolvedDailyFactor = 26.0;
        }

        $engine = $engine ?? new \ScriptLite\Engine();
        $result = $engine->eval($this->employee_formula, [
            'Basic' => $basic,
            'Allowance' => $allowance,
            'RateType' => $actualRateType,
            'NetBasic' => $resolvedNetBasic,
            'NetAllowance' => $resolvedNetAllowance,
            'CalculationType' => $resolvedCalculationType,
            'TaxableIncome' => $resolvedTaxableIncome,
            'DailyFactor' => $resolvedDailyFactor,
        ]);

        return is_numeric($result) ? (float) $result : 0.0;
    }

    public function evaluateEmployerFormula(
        float $basic = 0.0,
        float $allowance = 0.0,
        string|Employee|EmployeeCompensation|\ScriptLite\Engine|null $rateType = 'Monthly',
        ?\ScriptLite\Engine $engine = null,
        ?float $netBasic = null,
        ?float $netAllowance = null,
        ?string $calculationType = null,
        ?float $taxableIncome = null,
        ?float $dailyFactor = null
    ): float {
        if (empty($this->employer_formula)) {
            return 0.0;
        }

        $actualRateType = 'Monthly';

        if ($rateType instanceof \ScriptLite\Engine) {
            $engine = $rateType;
        } elseif ($rateType instanceof Employee) {
            $latest = $rateType->latestApprovedCompensation();
            $actualRateType = $latest ? $latest->type : 'Monthly';
            if ($basic === 0.0 && $latest) {
                $basic = (float) $latest->basic;
            }
            if ($allowance === 0.0 && $latest && $latest->allowance) {
                $allowance = (float) $latest->allowance;
            }
        } elseif ($rateType instanceof EmployeeCompensation) {
            $actualRateType = $rateType->type;
        } elseif (is_string($rateType) && !empty($rateType)) {
            $actualRateType = $rateType;
        }

        $resolvedNetBasic = $netBasic !== null ? $netBasic : $basic;
        $resolvedNetAllowance = $netAllowance !== null ? $netAllowance : $allowance;
        $resolvedCalculationType = $calculationType ?? 'Pro Rata';
        $resolvedTaxableIncome = $taxableIncome !== null ? $taxableIncome : ($resolvedNetBasic + $resolvedNetAllowance);
        $resolvedDailyFactor = $dailyFactor !== null ? $dailyFactor : (float) SystemRegistry::get('DAILY_RATE_MONTH_FACTOR', 26.0);
        if ($resolvedDailyFactor <= 0) {
            $resolvedDailyFactor = 26.0;
        }

        $engine = $engine ?? new \ScriptLite\Engine();
        $result = $engine->eval($this->employer_formula, [
            'Basic' => $basic,
            'Allowance' => $allowance,
            'RateType' => $actualRateType,
            'NetBasic' => $resolvedNetBasic,
            'NetAllowance' => $resolvedNetAllowance,
            'CalculationType' => $resolvedCalculationType,
            'TaxableIncome' => $resolvedTaxableIncome,
            'DailyFactor' => $resolvedDailyFactor,
        ]);

        return is_numeric($result) ? (float) $result : 0.0;
    }

    public function evaluateFormula(
        float $basic = 0.0,
        float $allowance = 0.0,
        string|Employee|EmployeeCompensation|\ScriptLite\Engine|null $rateType = 'Monthly',
        ?\ScriptLite\Engine $engine = null,
        ?float $netBasic = null,
        ?float $netAllowance = null,
        ?string $calculationType = null,
        ?float $taxableIncome = null
    ): float {
        return $this->evaluateEmployeeFormula($basic, $allowance, $rateType, $engine, $netBasic, $netAllowance, $calculationType, $taxableIncome);
    }

    public function evaluateForEmployee(
        Employee $employee,
        ?\ScriptLite\Engine $engine = null,
        ?float $netBasic = null,
        ?float $netAllowance = null,
        ?string $calculationType = null,
        ?float $taxableIncome = null
    ): array {
        $comp = $employee->latestApprovedCompensation();
        $basic = $comp ? (float) $comp->basic : 0.0;
        $allowance = $comp && $comp->allowance ? (float) $comp->allowance : 0.0;
        $rateType = $comp ? $comp->type : 'Monthly';

        return [
            'employee' => $this->evaluateEmployeeFormula($basic, $allowance, $rateType, $engine, $netBasic, $netAllowance, $calculationType, $taxableIncome),
            'employer' => $this->evaluateEmployerFormula($basic, $allowance, $rateType, $engine, $netBasic, $netAllowance, $calculationType, $taxableIncome),
            'rate_type' => $rateType,
            'basic' => $basic,
            'allowance' => $allowance,
            'taxable_income' => $taxableIncome,
        ];
    }
}
