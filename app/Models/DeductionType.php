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
        'description',
        'is_active',
    ];

    protected $casts = [
        'priority' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $attributes = [
        'type' => self::TYPE_STATUTORY,
        'priority' => 0,
        'is_active' => true,
    ];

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
}
