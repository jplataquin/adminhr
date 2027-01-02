<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollEntry extends Model
{
    use HasFactory;

    protected $table = 'payroll_entries';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'payroll_record_id',
        'employee_id',
        'employee_compensation_id',
        'gross_basic',
        'half_basic',
        'gross_allowance',
        'half_allowance',
        'days',
        'net_basic',
        'net_overtime',
        'net_allowance',
        'taxable_income',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gross_basic' => 'decimal:2',
            'half_basic' => 'decimal:2',
            'gross_allowance' => 'decimal:2',
            'half_allowance' => 'decimal:2',
            'days' => 'decimal:2',
            'net_basic' => 'decimal:2',
            'net_overtime' => 'decimal:2',
            'net_allowance' => 'decimal:2',
            'taxable_income' => 'decimal:2',
        ];
    }

    /**
     * Get the payroll record that owns the entry.
     */
    public function payrollRecord(): BelongsTo
    {
        return $this->belongsTo(PayrollRecord::class, 'payroll_record_id');
    }

    /**
     * Get the employee that owns the entry.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Get the employee compensation package that was active when this entry was created.
     */
    public function employeeCompensation(): BelongsTo
    {
        return $this->belongsTo(EmployeeCompensation::class, 'employee_compensation_id');
    }

    /**
     * Get the deductions for the payroll entry.
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(PayrollDeduction::class, 'payroll_entry_id');
    }

    /**
     * Get calculated gross pay (Net Basic + Net Overtime + Net Allowance).
     */
    public function getGrossPayAttribute(): float
    {
        return (float) $this->net_basic + (float) $this->net_overtime + (float) $this->net_allowance;
    }

    /**
     * Get calculated total employee deductions (excluding employer share).
     */
    public function getTotalEmployeeDeductionsAttribute(): float
    {
        return (float) $this->deductions->sum('amount');
    }

    /**
     * Get calculated net pay (Gross Pay minus employee deductions).
     */
    public function getNetPayAttribute(): float
    {
        $net = $this->gross_pay - $this->total_employee_deductions;
        return max(0.0, (float) $net);
    }
}
