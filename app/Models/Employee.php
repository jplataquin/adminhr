<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Notifications\Notifiable;
use App\Models\User;
use App\Models\LedgerAccount;
use App\Models\Ledger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class Employee extends Model implements AuthenticatableContract
{
    use HasFactory, SoftDeletes, AuthenticatableTrait, Notifiable;

    protected $table = 'employees';

    protected $guarded = [];

    protected $hidden = [
        'portal_pin',
    ];

    public function verifyPin(string $pin): bool
    {
        if (empty($this->portal_pin)) {
            return false;
        }

        return Hash::check($pin, $this->portal_pin);
    }

    /**
     * Generate a random 6-digit PIN.
     */
    public static function generatePin(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    protected function casts(): array
    {
        return [
            'yearly_leave_credits' => 'float',
        ];
    }

    protected static function booted()
    {
        static::creating(function (Employee $employee) {
            if (empty($employee->portal_pin)) {
                $employee->portal_pin = Hash::make(static::generatePin());
            }
        });

        static::created(function (Employee $employee) {
            $baseName = trim($employee->full_name);
            if (empty($baseName)) {
                $baseName = 'Employee ' . $employee->id;
            }

            $name = $baseName;
            if (LedgerAccount::withTrashed()->where('name', $name)->exists()) {
                $name = $baseName . ' - ' . $employee->id;
            }

            $ledgerAccount = new LedgerAccount();
            $ledgerAccount->name = $name;
            $ledgerAccount->employee_id = $employee->id;
            $ledgerAccount->created_by = $employee->created_by ?? Auth::id() ?? User::value('id') ?? 1;
            $ledgerAccount->save();
        });

        static::updated(function (Employee $employee) {
            if ($employee->isDirty(['prefix', 'firstname', 'middlename', 'lastname', 'suffix'])) {
                $baseName = trim($employee->full_name);
                if (empty($baseName)) {
                    $baseName = 'Employee ' . $employee->id;
                }

                $ledgerAccount = LedgerAccount::where('employee_id', $employee->id)->first();
                if ($ledgerAccount) {
                    $name = $baseName;
                    if (LedgerAccount::withTrashed()->where('name', $name)->where('id', '!=', $ledgerAccount->id)->exists()) {
                        $name = $baseName . ' - ' . $employee->id;
                    }

                    $ledgerAccount->name = $name;
                    $ledgerAccount->updated_by = $employee->updated_by ?? Auth::id() ?? $ledgerAccount->created_by;
                    $ledgerAccount->save();
                } else {
                    $name = $baseName;
                    if (LedgerAccount::withTrashed()->where('name', $name)->exists()) {
                        $name = $baseName . ' - ' . $employee->id;
                    }

                    $ledgerAccount = new LedgerAccount();
                    $ledgerAccount->name = $name;
                    $ledgerAccount->employee_id = $employee->id;
                    $ledgerAccount->created_by = $employee->updated_by ?? Auth::id() ?? User::value('id') ?? 1;
                    $ledgerAccount->save();
                }
            }
        });

        static::deleting(function (Employee $employee) {
            if (Auth::check() && empty($employee->deleted_by)) {
                $employee->deleted_by = Auth::id();
                $employee->saveQuietly();
            }
        });
    }

    public static function employment_status_options($key = null){
        //RSGN AWOL LAOF TRMN RETR DECE
        //PROB, REGU, RSGN, AWOL, TRMN, RETR
        $opt = [
            'REGU' => 'Regular',
            'PROB' => 'Probation',
            'CONT' => 'Contractual',
            'RSGN' => 'Resigned',
            'LAOF' => 'Laid Off',
            'AWOL' => 'AWOL',
            'TRMN' => 'Terminated',
            'RETR' => 'Retired',
            'DECE' => 'Deceased'
        ];

        if($key != null){
            return isset($opt[$key]) ? $opt[$key] : '';
        }

        return (object) $opt;
    } 

    public static function duty_status_options($key = null){
       
        $opt = [
            'ONDU' => 'On Duty',
            'ONLV' => 'On Leave',
            'MALV' => 'On Maternal Leave',
            'LTLV' => 'On Long Term Leave',
            'SUSP' => 'Suspended',
            'OFDU' => 'Off Duty',
        ];

        if($key != null){
            return isset($opt[$key]) ? $opt[$key] : '';
        }

        return (object) $opt;
    }

    public static function marital_status_options($key = null){
        
        //SING, MARD, DIVO, WIDO, SEPE
        $opt = [
            'SING' => 'Single',
            'MARD' => 'Married',
            'SEPE' => 'Separated',
            'DIVO' => 'Divorced',
            'WIDO' => 'Widowed',
        ];

        if($key != null){
            return isset($opt[$key]) ? $opt[$key] : '';
        }

        return (object) $opt;
    }

    public static function gender_options($key = null){

        //M, F
        $opt = [
            'M' => 'Male',
            'F' => 'Female'
        ];

        if($key != null){
            return isset($opt[$key]) ? $opt[$key] : '';
        }

        return (object) $opt;
    }

    public static function educational_attainment_options($key = null){

        //GR, HS, BD, VE, PG
        $opt = [
            'GR'    => 'Grade School',
            'HS'    => 'High School',
            'BD'    => "Bachelor's Degree",
            'VE'    => 'Vocational Education',
            'PG'    => 'Post Graduate',
        ];

        if($key != null){
            return isset($opt[$key]) ? $opt[$key] : '';
        }

        return (object) $opt;
    }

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

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id')->withTrashed();
    }

    public function supervisor()
    {
        return $this->belongsTo(Employee::class, 'supervisor_employee_id')->withTrashed();
    }

    public function getEffectiveSupervisorAttribute(): ?Employee
    {
        // 1. Direct explicit supervisor assignment (Override)
        if ($this->supervisor_employee_id) {
            return $this->supervisor;
        }

        // 2. Department supervisor fallback
        if ($this->department && $this->department->supervisor_employee_id && $this->department->supervisor_employee_id != $this->id) {
            return $this->department->supervisor;
        }

        // 3. Division supervisor fallback
        if ($this->division && $this->division->supervisor_employee_id && $this->division->supervisor_employee_id != $this->id) {
            return $this->division->supervisor;
        }

        return null;
    }

    public function subordinates()
    {
        return $this->subordinatesQuery();
    }

    public function getSubordinatesAttribute()
    {
        return $this->subordinatesQuery()->get();
    }

    public function subordinatesQuery()
    {
        $supervisorId = $this->id;

        return static::query()
            ->where('id', '!=', $supervisorId)
            ->where(function ($query) use ($supervisorId) {
                // 1. Explicit direct subordinates
                $query->where('supervisor_employee_id', $supervisorId)
                    // 2. Department subordinates (where no explicit supervisor override exists)
                    ->orWhere(function ($deptQuery) use ($supervisorId) {
                        $deptQuery->whereNull('supervisor_employee_id')
                            ->whereHas('department', function ($dq) use ($supervisorId) {
                                $dq->where('supervisor_employee_id', $supervisorId);
                            });
                    })
                    // 3. Division subordinates (where no explicit supervisor override exists and no other department supervisor exists)
                    ->orWhere(function ($divQuery) use ($supervisorId) {
                        $divQuery->whereNull('supervisor_employee_id')
                            ->whereHas('division', function ($dvq) use ($supervisorId) {
                                $dvq->where('supervisor_employee_id', $supervisorId);
                            })
                            ->where(function ($subDivQuery) use ($supervisorId) {
                                $subDivQuery->whereNull('department_id')
                                    ->orWhereDoesntHave('department', function ($dq) use ($supervisorId) {
                                        $dq->whereNotNull('supervisor_employee_id')
                                           ->where('supervisor_employee_id', '!=', $supervisorId);
                                    });
                            });
                    });
            });
    }

    public function isSupervisor(): bool
    {
        return $this->subordinatesQuery()->exists();
    }

    public function getYearlyLeaveCreditsFormattedAttribute(): ?string
    {
        if ($this->yearly_leave_credits === null) {
            return null;
        }

        return (string) (float) $this->yearly_leave_credits;
    }

    public function getFullNameAttribute(): string
    {
        $parts = array_filter([
            trim((string) $this->prefix),
            trim((string) $this->firstname),
            trim((string) $this->middlename),
            trim((string) $this->lastname),
            trim((string) $this->suffix),
        ], fn($part) => $part !== '');

        return implode(' ', $parts);
    }

    public function formatNameLnameFirst(): string
    {
        $prefix = trim((string) $this->prefix);
        $firstname = trim((string) $this->firstname);
        $middlename = trim((string) $this->middlename);
        $lastname = trim((string) $this->lastname);
        $suffix = trim((string) $this->suffix);

        if ($lastname !== '') {
            $lastPart = trim(implode(' ', array_filter([$prefix, $lastname], fn($v) => $v !== '')));
            $firstPart = trim(implode(' ', array_filter([$firstname, $middlename, $suffix], fn($v) => $v !== '')));

            if ($firstPart !== '') {
                return "{$lastPart}, {$firstPart}";
            }

            return $lastPart;
        }

        return trim(implode(' ', array_filter([
            $prefix,
            $firstname,
            $middlename,
            $suffix,
        ], fn($v) => $v !== '')));
    }

    public function formatNameFnameFirst(): string
    {
        return $this->full_name;
    }

    public function getNameLnameFirstAttribute(): string
    {
        return $this->formatNameLnameFirst();
    }

    public function getNameFnameFirstAttribute(): string
    {
        return $this->formatNameFnameFirst();
    }

    public function getTenureMonths($asOf = null): ?int
    {
        if (empty($this->employment_start_date)) {
            return null;
        }

        $startDate = Carbon::parse($this->employment_start_date);
        $endDate = !empty($this->employment_end_date)
            ? Carbon::parse($this->employment_end_date)
            : ($asOf ? Carbon::parse($asOf) : Carbon::now());

        return (int) $startDate->diffInMonths($endDate);
    }

    public function getTenureMonthsAttribute(): ?int
    {
        return $this->getTenureMonths();
    }

    public function getTenureFormatted($asOf = null): ?string
    {
        $months = $this->getTenureMonths($asOf);

        return static::formatTenure($months);
    }

    public function getTenureFormattedAttribute(): ?string
    {
        return $this->getTenureFormatted();
    }

    public static function formatTenure(?int $months): ?string
    {
        if ($months === null) {
            return null;
        }

        if ($months < 12) {
            return $months . ' ' . \Illuminate\Support\Str::plural('month', $months);
        }

        $years = intdiv($months, 12);
        $remMonths = $months % 12;

        $yearPart = $years . ' ' . \Illuminate\Support\Str::plural('year', $years);

        if ($remMonths === 0) {
            return $yearPart;
        }

        $monthPart = $remMonths . ' ' . \Illuminate\Support\Str::plural('month', $remMonths);

        return $yearPart . ' and ' . $monthPart;
    }

    public static function division_options($key = null){
        try {
            $opt = Division::pluck('name', 'id')->toArray();
        } catch (\Exception $e) {
            $opt = [];
        }

        if($key != null){
            return isset($opt[$key]) ? $opt[$key] : '';
        }

        asort($opt);

        return (object) $opt;
    }

    public static function department_options_grouped($group_key = null,$key = null){
        try {
            $divisions = Division::with('departments')->get();
            $opt = [];
            foreach ($divisions as $div) {
                $opt[$div->id] = $div->departments->pluck('name', 'id')->toArray();
            }
        } catch (\Exception $e) {
            $opt = [];
        }

        if($group_key != null && $key != null){
            if(isset($opt[$group_key])){
                if(isset($opt[$group_key][$key])){
                    return $opt[$group_key][$key];
                }
                return '';
            }
            return '';
        }

        if($group_key != null){
            if(isset($opt[$group_key])){
                return (object) $opt[$group_key];
            }
            return [];
        }

        return (object) $opt;
    }


    public static function position_options($key = null){
        try {
            $opt = Position::pluck('name', 'id')->toArray();
        } catch (\Exception $e) {
            $opt = [];
        }

        if($key != null){
            return isset($opt[$key]) ? $opt[$key] : '';
        }

        asort($opt);

        return (object) $opt;
    }

    public function CreatedByUser(){   

        $user = User::find($this->created_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function UpdatedByUser(){   
       
        $user = User::find($this->updated_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function DeletedByUser(){   
       
        $user = User::find($this->deleted_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class, 'employee_id');
    }

    public function ledgerAccount()
    {
        return $this->hasOne(LedgerAccount::class, 'employee_id');
    }

    public function ledgerAccounts()
    {
        return $this->hasMany(LedgerAccount::class, 'employee_id');
    }

    public function ledgers()
    {
        return $this->hasManyThrough(Ledger::class, LedgerAccount::class, 'employee_id', 'ledger_account_id');
    }

    public function compensations()
    {
        return $this->hasMany(EmployeeCompensation::class, 'employee_id')->orderBy('id', 'desc');
    }

    public function activeCompensation()
    {
        return $this->hasOne(EmployeeCompensation::class, 'employee_id')->where('status', EmployeeCompensation::STATUS_ACTIVE);
    }

    public function latestApprovedCompensation(): ?EmployeeCompensation
    {
        return $this->activeCompensation 
            ?? $this->compensations()
                ->where(function ($query) {
                    $query->where('status', EmployeeCompensation::STATUS_ACTIVE)
                          ->orWhereNotNull('approved_at');
                })
                ->orderByDesc('approved_at')
                ->orderByDesc('id')
                ->first();
    }

    public function getRateTypeAttribute(): string
    {
        return $this->latestApprovedCompensation()?->type ?? EmployeeCompensation::TYPE_MONTHLY;
    }

    public function deductions()
    {
        return $this->hasMany(EmployeeDeduction::class, 'employee_id')->orderBy('id', 'desc');
    }

    public function activeDeductions()
    {
        return $this->hasMany(EmployeeDeduction::class, 'employee_id')
            ->where('status', EmployeeDeduction::STATUS_ACTIVE)
            ->orderByDesc('approved_at')
            ->orderByDesc('id');
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'employee_id')->orderBy('id', 'desc');
    }
}
