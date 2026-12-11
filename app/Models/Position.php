<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Position extends Model
{
    use SoftDeletes;

    protected $table = 'positions';

    protected $fillable = ['division_id', 'department_id', 'name', 'code'];

    public function division()
    {
        return $this->belongsTo(Division::class, 'division_id')->withTrashed();
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id')->withTrashed();
    }

    public function setDepartmentIdAttribute($value)
    {
        $this->attributes['department_id'] = !empty($value) ? $value : null;
    }

    public function employees()
    {
        return $this->hasMany(Employee::class, 'position_id');
    }
}
