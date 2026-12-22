<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;

class EmployeeCompensation extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 'PEND';
    public const STATUS_ACTIVE = 'ACTV';
    public const STATUS_INACTIVE = 'INAC';
    public const STATUS_REJECTED = 'REJC';

    public const TYPE_DAILY = 'Daily';
    public const TYPE_MONTHLY = 'Monthly';

    protected $table = 'employee_compensations';

    protected $fillable = [
        'employee_id',
        'type',
        'basic',
        'basic_notes',
        'allowance',
        'allowance_notes',
        'overtime',
        'thirteenth_month',
        'sss',
        'philhealth',
        'pagibig',
        'package_notes',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
    ];

    protected $casts = [
        'basic' => 'decimal:2',
        'allowance' => 'decimal:2',
        'overtime' => 'boolean',
        'thirteenth_month' => 'boolean',
        'sss' => 'boolean',
        'philhealth' => 'boolean',
        'pagibig' => 'boolean',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    protected $attributes = [
        'overtime' => true,
        'thirteenth_month' => true,
        'sss' => true,
        'philhealth' => true,
        'pagibig' => true,
        'status' => self::STATUS_PENDING,
    ];

    protected static function booted(): void
    {
        static::creating(function (EmployeeCompensation $compensation) {
            if (Auth::check() && empty($compensation->created_by)) {
                $compensation->created_by = Auth::id();
            }
        });

        static::updating(function (EmployeeCompensation $compensation) {
            if (Auth::check() && empty($compensation->updated_by)) {
                $compensation->updated_by = Auth::id();
            }
        });

        static::saving(function (EmployeeCompensation $compensation) {
            if (strtoupper($compensation->status) === self::STATUS_ACTIVE) {
                // Ensure only one compensation package is active at any given time for this employee
                static::where('employee_id', $compensation->employee_id)
                    ->where('id', '!=', $compensation->id ?? 0)
                    ->where('status', self::STATUS_ACTIVE)
                    ->update([
                        'status' => self::STATUS_INACTIVE,
                        'updated_by' => Auth::id() ?? $compensation->updated_by,
                    ]);
            }
        });

        static::deleting(function (EmployeeCompensation $compensation) {
            if (Auth::check() && empty($compensation->deleted_by)) {
                $compensation->deleted_by = Auth::id();
                $compensation->saveQuietly();
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function CreatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function UpdatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function ApprovedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function RejectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function deductionTypes(): BelongsToMany
    {
        return $this->belongsToMany(DeductionType::class, 'employee_compensation_deduction_types', 'employee_compensation_id', 'deduction_type_id')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeHistorical($query)
    {
        return $query->where('status', '!=', self::STATUS_ACTIVE)->orderBy('id', 'desc');
    }

    public function getTotalCompensationAttribute(): float
    {
        return (float) $this->basic + (float) ($this->allowance ?? 0);
    }
}
