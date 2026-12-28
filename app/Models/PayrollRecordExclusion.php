<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRecordExclusion extends Model
{
    use HasFactory;

    protected $table = 'payroll_record_exclusions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'payroll_record_id',
        'employee_id',
        'excluded_by',
    ];

    /**
     * Get the payroll record for the exclusion.
     */
    public function payrollRecord(): BelongsTo
    {
        return $this->belongsTo(PayrollRecord::class, 'payroll_record_id');
    }

    /**
     * Get the excluded employee.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Get the user who excluded the employee.
     */
    public function excludedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'excluded_by');
    }

    /**
     * Get the user or fallback to default attributes.
     */
    public function ExcludedByUser()
    {
        $user = User::find($this->excluded_by);

        if (!$user) {
            return User::defaultAttirbutes();
        }

        return $user;
    }
}
