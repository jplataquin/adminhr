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

    protected $table = 'deduction_types';

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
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
}
