<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRecord extends Model
{
    use HasFactory;

    protected $table = 'payroll_records';

    public const PAY_TYPE_REGULAR = 'Regular';
    public const PAY_TYPE_13TH_MONTH = '13th Month';
    public const PAY_TYPE_SEPARATION = 'Separation';
    public const PAY_TYPE_RETIREMENT = 'Retirement';

    public const EMPLOYMENT_STATUS_REGULAR = 'Regular';
    public const EMPLOYMENT_STATUS_PROBATIONARY = 'Probationary';
    public const EMPLOYMENT_STATUS_CONTRACTUAL = 'Contractual';

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_PENDING = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_REJECTED = 'Rejected';

    public const CALC_BIMONTHLY = 'Bimonthly';
    public const CALC_MONTHLY = 'Monthly';
    public const CALC_PRO_RATA = 'Pro Rata';

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'pay_type' => self::PAY_TYPE_REGULAR,
        'status' => self::STATUS_DRAFT,
    ];

    /**
     * Available calculation types for monthly rate records.
     *
     * @return array<string, string>
     */
    public static function calculation_types(): array
    {
        return [
            self::CALC_BIMONTHLY => 'Bimonthly',
            self::CALC_MONTHLY   => 'Monthly',
            self::CALC_PRO_RATA  => 'Pro Rata',
        ];
    }

    /**
     * Available payroll record statuses.
     *
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
        ];
    }

    /**
     * Available pay types.
     *
     * @return list<string>
     */
    public static function pay_types(): array
    {
        return [
            self::PAY_TYPE_REGULAR,
            self::PAY_TYPE_13TH_MONTH,
            self::PAY_TYPE_SEPARATION,
            self::PAY_TYPE_RETIREMENT,
        ];
    }

    /**
     * Available pay type options.
     *
     * @return array<string, string>
     */
    public static function pay_type_options(): array
    {
        return [
            self::PAY_TYPE_REGULAR => 'Regular',
            self::PAY_TYPE_13TH_MONTH => '13th Month',
            self::PAY_TYPE_SEPARATION => 'Separation',
            self::PAY_TYPE_RETIREMENT => 'Retirement',
        ];
    }

    /**
     * Hard-coded allowed employment statuses for payroll records.
     *
     * @return array<string, string>
     */
    public static function allowed_employment_statuses(): array
    {
        return [
            self::EMPLOYMENT_STATUS_REGULAR => 'Regular',
            self::EMPLOYMENT_STATUS_PROBATIONARY => 'Probationary',
            self::EMPLOYMENT_STATUS_CONTRACTUAL => 'Contractual',
        ];
    }

    /**
     * Map allowed employment status value to employee record codes.
     */
    public static function mapEmploymentStatusToCode(?string $status): ?string
    {
        if (!$status) {
            return null;
        }

        return match (strtolower(trim($status))) {
            'regular', 'regu' => 'REGU',
            'probationary', 'probation', 'prob' => 'PROB',
            'contractual', 'cont' => 'CONT',
            default => null,
        };
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'date_from',
        'date_to',
        'employee_rate_type',
        'rate_type',
        'calculation_type',
        'pay_type',
        'employment_status',
        'status',
        'registry_snapshot',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::deleting(function (PayrollRecord $record) {
            if (strtoupper($record->status) !== self::STATUS_DRAFT) {
                return false;
            }

            foreach ($record->entries as $entry) {
                $entry->deductions()->delete();
                $entry->delete();
            }
            $record->exclusions()->delete();
        });
    }

    /**
     * Backward-compatible accessor for rate_type.
     */
    public function getRateTypeAttribute(): ?string
    {
        return $this->attributes['employee_rate_type'] ?? null;
    }

    /**
     * Backward-compatible mutator for rate_type.
     */
    public function setRateTypeAttribute(?string $value): void
    {
        $this->attributes['employee_rate_type'] = $value;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'registry_snapshot' => 'array',
        ];
    }

    /**
     * Get the entries for the payroll record.
     */
    public function entries(): HasMany
    {
        return $this->hasMany(PayrollEntry::class, 'payroll_record_id');
    }

    /**
     * Get the excluded employees for the payroll record.
     */
    public function exclusions(): HasMany
    {
        return $this->hasMany(PayrollRecordExclusion::class, 'payroll_record_id');
    }

    /**
     * Get the user who created the payroll record.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function CreatedByUser()
    {
        $user = User::find($this->created_by);

        if (!$user) {
            return User::defaultAttirbutes();
        }

        return $user;
    }

    /**
     * Calculate regular working days in the payroll period by excluding non-working days
     * defined in the system registry (NON_WORKING_DAYS).
     */
    public function calculateRegularDays(): int
    {
        if (!$this->date_from || !$this->date_to) {
            return 0;
        }

        $start = \Carbon\Carbon::parse($this->date_from);
        $end = \Carbon\Carbon::parse($this->date_to);

        if ($start->gt($end)) {
            return 0;
        }

        $snapshot = $this->registry_snapshot;
        if (is_array($snapshot) && isset($snapshot['NON_WORKING_DAYS'])) {
            $nonWorking = $snapshot['NON_WORKING_DAYS'];
        } else {
            $nonWorking = SystemRegistry::get('NON_WORKING_DAYS', ['Sunday']);
        }

        if (!is_array($nonWorking)) {
            $nonWorking = json_decode((string) $nonWorking, true) ?: ['Sunday'];
        }
        $normalized = array_map(fn($d) => strtolower(trim((string) $d)), $nonWorking);

        $regularDays = 0;
        $current = $start->copy();
        while ($current->lte($end)) {
            $dayOfWeek = strtolower($current->format('l'));
            if (!in_array($dayOfWeek, $normalized, true)) {
                $regularDays++;
            }
            $current->addDay();
        }

        return $regularDays;
    }

    /**
     * Get the user who approved the payroll record.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function ApprovedByUser()
    {
        $user = User::find($this->approved_by);

        if (!$user) {
            return User::defaultAttirbutes();
        }

        return $user;
    }

    /**
     * Get the user who rejected the payroll record.
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function RejectedByUser()
    {
        $user = User::find($this->rejected_by);

        if (!$user) {
            return User::defaultAttirbutes();
        }

        return $user;
    }

    /**
     * Get calculated total gross pay across all entries.
     */
    public function getTotalGrossPayAttribute(): float
    {
        return (float) $this->entries->sum(fn ($entry) => $entry->gross_pay);
    }

    /**
     * Get calculated total employee deductions across all entries.
     */
    public function getTotalDeductionsAttribute(): float
    {
        return (float) $this->entries->sum(fn ($entry) => $entry->total_employee_deductions);
    }

    /**
     * Get calculated total net pay across all entries.
     */
    public function getTotalNetPayAttribute(): float
    {
        return (float) $this->entries->sum(fn ($entry) => $entry->net_pay);
    }

    /**
     * Alias accessor for registry_snapshot.
     */
    public function getSnapshotAttribute(): ?array
    {
        return $this->registry_snapshot;
    }

    /**
     * Alias mutator for registry_snapshot.
     */
    public function setSnapshotAttribute($value): void
    {
        $this->attributes['registry_snapshot'] = is_array($value) ? json_encode($value) : $value;
    }

    /**
     * Get snapshotted deduction types with their column flags and toggle status.
     *
     * @param bool $onlyToggled If true, returns only deduction types that were toggled on
     * @return \Illuminate\Support\Collection<int, DeductionType>|null
     */
    public function getSnapshotDeductionTypes(bool $onlyToggled = true): ?\Illuminate\Support\Collection
    {
        $snapshot = $this->registry_snapshot;
        if (!is_array($snapshot) || empty($snapshot['deduction_types'])) {
            return null;
        }

        $items = collect($snapshot['deduction_types'])->map(function ($item) {
            $dt = (new DeductionType())->forceFill((array) $item);
            if (isset($item['id'])) {
                $dt->id = (int) $item['id'];
            }
            if (isset($item['is_toggled'])) {
                $dt->is_toggled = (bool) $item['is_toggled'];
            }
            return $dt;
        });

        if ($onlyToggled) {
            $items = $items->filter(fn($dt) => !isset($dt->is_toggled) || $dt->is_toggled);
        }

        return $items->sortBy('priority')->values();
    }

    /**
     * Get snapshotted column flags (both deduction and standard columns).
     */
    public function getSnapshotColumnFlags(): ?array
    {
        $snapshot = $this->registry_snapshot;
        if (!is_array($snapshot) || empty($snapshot['column_flags'])) {
            return null;
        }

        return $snapshot['column_flags'];
    }

    /**
     * Get snapshotted toggle states.
     */
    public function getSnapshotToggles(): ?array
    {
        $snapshot = $this->registry_snapshot;
        if (!is_array($snapshot)) {
            return null;
        }

        return $snapshot['deduction_toggles'] ?? $snapshot['toggles'] ?? null;
    }
}
