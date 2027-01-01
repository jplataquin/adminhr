<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class EmployeeDeduction extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'Active';
    public const STATUS_INACTIVE = 'Inactive';
    public const STATUS_PENDING = 'Pending';
    public const STATUS_REJECTED = 'Rejected';

    protected $table = 'employee_deductions';

    protected $fillable = [
        'employee_id',
        'deduction_type_id',
        'type',
        'status',
        'amount_employee',
        'auto_calculate_employee_share',
        'amount_employer',
        'auto_calculate_employer_share',
        'description',
        'created_by',
        'updated_by',
        'deleted_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
    ];

    protected $casts = [
        'amount_employee' => 'decimal:2',
        'amount_employer' => 'decimal:2',
        'auto_calculate_employee_share' => 'boolean',
        'auto_calculate_employer_share' => 'boolean',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'amount_employee' => 0.00,
        'amount_employer' => 0.00,
        'auto_calculate_employee_share' => false,
        'auto_calculate_employer_share' => false,
    ];

    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->amount_employee + $this->amount_employer);
    }

    public function getAmountAttribute(): float
    {
        return (float) $this->amount_employee;
    }

    protected static function booted(): void
    {
        static::creating(function (EmployeeDeduction $deduction) {
            if (Auth::check() && empty($deduction->created_by)) {
                $deduction->created_by = Auth::id();
            }
        });

        static::updating(function (EmployeeDeduction $deduction) {
            if (Auth::check() && empty($deduction->updated_by)) {
                $deduction->updated_by = Auth::id();
            }
        });

        static::saving(function (EmployeeDeduction $deduction) {
            if (in_array(strtoupper((string) $deduction->status), ['ACTIVE', 'ACTV'])) {
                // Ensure only the latest approved record of the same deduction type is active for this employee
                $query = static::where('employee_id', $deduction->employee_id)
                    ->where('id', '!=', $deduction->id ?? 0)
                    ->whereIn('status', [self::STATUS_ACTIVE, 'Active', 'ACTV']);

                if (!empty($deduction->deduction_type_id)) {
                    $query->where(function ($q) use ($deduction) {
                        $q->where('deduction_type_id', $deduction->deduction_type_id)
                          ->orWhere('type', $deduction->type);
                    });
                } else {
                    $query->where('type', $deduction->type);
                }

                $query->update([
                    'status' => self::STATUS_INACTIVE,
                    'updated_by' => Auth::id() ?? $deduction->updated_by,
                ]);
            }
        });

        static::deleting(function (EmployeeDeduction $deduction) {
            if (Auth::check() && empty($deduction->deleted_by)) {
                $deduction->deleted_by = Auth::id();
                $deduction->saveQuietly();
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function deductionType(): BelongsTo
    {
        return $this->belongsTo(DeductionType::class, 'deduction_type_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeInactive($query)
    {
        return $query->where('status', self::STATUS_INACTIVE);
    }
}
