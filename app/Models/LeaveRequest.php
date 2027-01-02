<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING_SUPERVISOR = 'PENDING_SUPERVISOR';
    public const STATUS_PENDING_ADMIN      = 'PENDING_ADMIN';
    public const STATUS_APPROVED           = 'APPROVED';
    public const STATUS_ACTUALIZED         = 'ACTUALIZED';
    public const STATUS_REJECTED           = 'REJECTED';
    public const STATUS_CANCELLED          = 'CANCELLED';

    protected $table = 'leave_requests';

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'days',
        'reason',
        'status',
        'supervisor_employee_id',
        'supervisor_action_at',
        'supervisor_remarks',
        'admin_user_id',
        'admin_action_at',
        'admin_remarks',
        'actualized_by_type',
        'actualized_by_id',
        'actualized_days',
        'actualized_at',
        'actualized_remarks',
    ];

    protected $casts = [
        'start_date'           => 'date',
        'end_date'             => 'date',
        'days'                 => 'decimal:1',
        'actualized_days'      => 'decimal:1',
        'supervisor_action_at' => 'datetime',
        'admin_action_at'      => 'datetime',
        'actualized_at'        => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withTrashed();
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id')->withTrashed();
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_employee_id')->withTrashed();
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_SUPERVISOR => 'Pending Supervisor',
            self::STATUS_PENDING_ADMIN      => 'Pending Admin',
            self::STATUS_APPROVED           => 'Approved',
            self::STATUS_ACTUALIZED         => 'Done (Actualized)',
            self::STATUS_REJECTED           => 'Rejected',
            self::STATUS_CANCELLED          => 'Cancelled',
            default                         => $this->status,
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_SUPERVISOR => 'bg-warning-subtle text-warning border border-warning',
            self::STATUS_PENDING_ADMIN      => 'bg-info-subtle text-info border border-info',
            self::STATUS_APPROVED           => 'bg-primary-subtle text-primary border border-primary',
            self::STATUS_ACTUALIZED         => 'bg-success-subtle text-success border border-success',
            self::STATUS_REJECTED           => 'bg-danger-subtle text-danger border border-danger',
            self::STATUS_CANCELLED          => 'bg-secondary-subtle text-secondary border border-secondary',
            default                         => 'bg-body-secondary text-secondary-emphasis',
        };
    }

    /**
     * Helper to get who actualized the leave.
     */
    public function actualizedByModel()
    {
        if ($this->actualized_by_type === 'supervisor') {
            return Employee::find($this->actualized_by_id);
        }

        if ($this->actualized_by_type === 'admin') {
            return User::find($this->actualized_by_id);
        }

        return null;
    }
}
