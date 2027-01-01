<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use SoftDeletes;

    protected $table = 'departments';

    protected $fillable = ['division_id', 'name', 'code', 'supervisor_employee_id'];

    public function division()
    {
        return $this->belongsTo(Division::class, 'division_id')->withTrashed();
    }

    public function supervisor()
    {
        return $this->belongsTo(Employee::class, 'supervisor_employee_id')->withTrashed();
    }

    public function positions()
    {
        return $this->hasMany(Position::class, 'department_id');
    }

    public function employees()
    {
        return $this->hasMany(Employee::class, 'department_id');
    }
}
