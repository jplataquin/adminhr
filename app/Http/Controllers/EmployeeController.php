<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Department;
use App\Models\Ledger;
use App\Models\LedgerAccount;
use App\Models\DeductionType;
use App\Models\EmployeeDeduction;
use App\Models\PayrollEntry;
use App\Models\PayrollRecord;
use App\Rules\UploadExists;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class EmployeeController extends Controller
{
    public function create(){

        $employee = new Employee();
        $supervisors = Employee::orderBy('firstname')->orderBy('lastname')->get();

        return view('employee/create',[
            'employee' => $employee,
            'supervisors' => $supervisors,
        ]);
    }

    public function display($id){

        $id = (int) $id;

        $employee = Employee::findOrFail($id);
        $supervisors = Employee::where('id', '!=', $employee->id)->orderBy('firstname')->orderBy('lastname')->get();

        $employee_data_display_view = view('employee/views/employee-data-display',[
            'employee' => $employee,
            'supervisors' => $supervisors,
        ]);

        $ledgerAccounts = LedgerAccount::where('employee_id', $employee->id)->get();
        $accountIds = $ledgerAccounts->pluck('id');

        $ledgers = Ledger::whereIn('ledger_account_id', $accountIds)
            ->with(['LedgerType', 'Account'])
            ->orderBy('id', 'desc')
            ->get();

        foreach ($ledgers as $ledger) {
            $ledger->total_amount = $ledger->getTotalAmount();
            $ledger->total_amount_formatted = number_format($ledger->total_amount, 2);
        }

        $compensations = $employee->compensations()->with(['creator', 'approver', 'rejecter', 'deductionTypes'])->get();
        $deductions = $employee->deductions()->with(['deductionType', 'creator'])->get();
        $deductionTypes = DeductionType::active()->ordered()->get();
        $latestComp = $employee->latestApprovedCompensation();

        foreach ($deductionTypes as $dt) {
            if (!empty($dt->employee_formula)) {
                $dt->calculated_employee_amount = $dt->evaluateEmployeeFormula(
                    $latestComp ? (float) $latestComp->basic : 0.0,
                    $latestComp && $latestComp->allowance ? (float) $latestComp->allowance : 0.0,
                    $latestComp ? $latestComp->type : 'Monthly'
                );
            }
            if (!empty($dt->employer_formula)) {
                $dt->calculated_employer_amount = $dt->evaluateEmployerFormula(
                    $latestComp ? (float) $latestComp->basic : 0.0,
                    $latestComp && $latestComp->allowance ? (float) $latestComp->allowance : 0.0,
                    $latestComp ? $latestComp->type : 'Monthly'
                );
            }
        }

        return view('employee/display',[
            'employee'                   => $employee,
            'employee_data_display_view' => $employee_data_display_view,
            'ledgers'                    => $ledgers,
            'ledger_account'             => $employee->ledgerAccount ?? $ledgerAccounts->first(),
            'compensations'              => $compensations,
            'deductions'                 => $deductions,
            'deductionTypes'             => $deductionTypes,
            'payslips'                   => PayrollEntry::where('employee_id', $employee->id)
                                                ->whereHas('payrollRecord', function ($q) {
                                                    $q->where('status', PayrollRecord::STATUS_APPROVED);
                                                })
                                                ->with(['payrollRecord', 'deductions'])
                                                ->get()
                                                ->sortByDesc(function ($entry) {
                                                    return $entry->payrollRecord?->date_from;
                                                }),
            'active_tab'                 => request('tab', 'data'),
        ]);
    }

    public function payslip($employeeId, $payslipId)
    {
        $employee = Employee::with(['department.division', 'position'])->findOrFail((int) $employeeId);

        $payslip = PayrollEntry::with([
            'payrollRecord.createdBy',
            'payrollRecord.approvedBy',
            'deductions.employeeDeduction.deductionType',
            'employeeCompensation',
        ])
        ->where('employee_id', $employee->id)
        ->findOrFail((int) $payslipId);

        $record = $payslip->payrollRecord;

        return view('employee.payslip', [
            'employee' => $employee,
            'payslip'  => $payslip,
            'record'   => $record,
        ]);
    }

    public function payslipDirect($payslipId)
    {
        $payslip = PayrollEntry::findOrFail((int) $payslipId);

        return redirect()->route('employee.payslip', [$payslip->employee_id, $payslip->id]);
    }

    public function printPayslip($employeeId, $payslipId)
    {
        $employee = Employee::with(['department.division', 'position'])->findOrFail((int) $employeeId);

        $payslip = PayrollEntry::with([
            'payrollRecord.createdBy',
            'payrollRecord.approvedBy',
            'deductions.employeeDeduction.deductionType',
            'employeeCompensation',
        ])
        ->where('employee_id', $employee->id)
        ->findOrFail((int) $payslipId);

        $record = $payslip->payrollRecord;

        return view('employee.payslip_print', [
            'employee' => $employee,
            'payslip'  => $payslip,
            'record'   => $record,
        ]);
    }


    private function get_stats(){
        $counts = Employee::selectRaw('employment_status, count(*) as count')
            ->groupBy('employment_status')
            ->pluck('count', 'employment_status')
            ->toArray();

        $stats = [
            'total' => Employee::count(),
        ];

        foreach (Employee::employment_status_options() as $key => $label) {
            $stats[$key] = $counts[$key] ?? 0;
        }

        if (isset($counts['CNTR'])) {
            $stats['CONT'] = ($stats['CONT'] ?? 0) + $counts['CNTR'];
        }

        // Retain legacy keys for backwards compatibility
        $stats['regular'] = $stats['REGU'] ?? 0;
        $stats['probationary'] = $stats['PROB'] ?? 0;
        $stats['contractual'] = $stats['CONT'] ?? 0;

        return $stats;
    }

    public function list(){

        $employee = new Employee();

        return view('employee/list',[
            'employee' => $employee,
            'stats' => $this->get_stats(),
        ]);
    }

    public function _list(Request $request){

        //todo check role


        $page       = $request->has('page') ? max((int) $request->input('page'), 1) : 1;
        $limit      = $request->has('limit') ? (int) $request->input('limit') : 10;
        if ($limit < 1) {
            $limit = 10;
        }
        $orderBy    = $request->input('order_by') ?: 'id';
        $order      = $request->input('order') ?: 'DESC';
        $query      = trim($request->input('query') ?? '');
        $status     = $request->input('employment_status') ?: ($request->input('status') ?? '');
        $division_id   = $request->input('division_id') ?? '';
        $department_id = $request->input('department_id') ?? '';

        $employee = Employee::query();

        if ($query !== '') {
            $terms = array_filter(explode(' ', $query));
            $employee->where(function ($q) use ($terms) {
                foreach ($terms as $term) {
                    $q->where(function ($sub) use ($term) {
                        $sub->where('firstname', 'LIKE', '%' . $term . '%')
                            ->orWhere('middlename', 'LIKE', '%' . $term . '%')
                            ->orWhere('lastname', 'LIKE', '%' . $term . '%');
                    });
                }
            });
        }

        if ($status !== '') {
            $employee->where('employment_status', '=', $status);
        }

        if ($division_id !== '') {
            $employee->where('division_id', '=', $division_id);
        }

        if ($department_id !== '') {
            $employee->where('department_id', '=', $department_id);
        }

        $skip = ($page - 1) * $limit;
        $result = $employee->orderBy($orderBy, $order)->skip($skip)->take($limit)->get();

        return response()->json([
            'status' => 1,
            'message'=>'',
            'data'=> [
                'rows'=>$result,
                'stats' => $this->get_stats()
            ]
        ]);
    }


    private function validate_create($data){
        
        
        $employee = new Employee();

        //TODO validate department conditional

        $rules = [
            'photo'                     => [
                'max:255',
                'required',
                new UploadExists('jpg,jpeg')
            ],
            'prefix'                    => ['max:255'],
            'birthdate'                 => [
                'required',
                'date_format:Y-m-d',
            ],
            'firstname'                 => [
                'required',
                'max:255'
            ],
            'middlename'                => [
                'max:255'
            ],
            'lastname'                  => [
                'required',
                'max:255'
            ],
            'suffix'                    => ['max:255'],
            'email'                     => [
                'max:255',
                'email',
                'nullable'
            ],
            'mobile_no'                 => ['max:255'],
            'educational_attainment'    => [
                'in:'.$this->format_in( $employee->educational_attainment_options() )
            ],
            'school_university'         => ['max:255'],
            'degree'                    => ['max:255'],
            'gender'                    => [
                'required',
                'in:'.$this->format_in( $employee->gender_options() )
            ],
            'marital_status'            => [
                'required',
                'in:'.$this->format_in( $employee->marital_status_options() )
            ],
            'religion'                  => ['nullable', 'max:255'],
            'current_address'           => [
                'required',
                'max:600'
            ],
            'permanent_address'         => [
                'required',
                'max:600'
            ],
            'employment_start_date'       => [
                'required',
                'date_format:Y-m-d'
            ],
            'employment_end_date'         => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:employment_start_date'
            ],
            'employment_status'         => [
                'required',
                'in:'.$this->format_in( $employee->employment_status_options() )
            ],
            'duty_status'               => [
                'required',
                'in:'.$this->format_in( $employee->duty_status_options() )
            ],
            'division_id'               => [
                'required',
                'exists:divisions,id'
            ],
            'department_id'             => [
                'nullable',
                'exists:departments,id'
            ],
            'position_id'               => [
                'required',
                'exists:positions,id'
            ],
            'supervisor_employee_id'    => [
                'nullable',
                'exists:employees,id',
            ],
            'portal_pin'                => [
                'nullable',
                'digits:6',
            ],
            'yearly_leave_credits'      => [
                'nullable',
                'numeric',
                'decimal:0,1',
                'min:0',
                'max:999.9',
            ],
            'sss'                       => ['max:255'],
            'philhealth'                => ['max:255'],
            'pagibig'                   => ['max:255'],
            'tin'                       => ['max:255'],
            'passport_no'               => ['max:255'],
            'drivers_license_no'        => ['max:255'],
            'bank_name'                 => ['max:255'],
            'bank_account_no'           => ['max:255'],
            'emergency_contact_person'  => ['max:255'],
            'emergency_contact_no'      => ['max:255'],
        ];

        if( ! in_array($data['employment_status'] ?? null, ['REGU','PROB']) ){

            $rules['employment_end_date'] = [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:employment_start_date'
            ];
        }

        $validator = Validator::make($data,$rules);

        return $validator;
    }


    private function validate_update($data){
        
        
        $employee = new Employee();

        //TODO validate department conditional

        $rules = [
            'id' =>[
                'required',
                'integer',
                'gte:1'
            ],
            'photo'                     => [
                'max:255',
                'required',
                new UploadExists('jpg,jpeg')
            ],
            'prefix'                    => ['max:255'],
            'birthdate'                 => [
                'required',
                'date_format:Y-m-d',
            ],
            'firstname'                 => [
                'required',
                'max:255'
            ],
            'middlename'                => [
                'max:255'
            ],
            'lastname'                  => [
                'required',
                'max:255'
            ],
            'suffix'                    => ['max:255'],
            'email'                     => [
                'max:255',
                'email',
                'nullable'
            ],
            'mobile_no'                 => ['max:255'],
            'educational_attainment'    => [
                'in:'.$this->format_in( $employee->educational_attainment_options() )
            ],
            'school_university'         => ['max:255'],
            'degree'                    => ['max:255'],
            'gender'                    => [
                'required',
                'in:'.$this->format_in( $employee->gender_options() )
            ],
            'marital_status'            => [
                'required',
                'in:'.$this->format_in( $employee->marital_status_options() )
            ],
            'religion'                  => ['nullable', 'max:255'],
            'current_address'           => [
                'required',
                'max:600'
            ],
            'permanent_address'         => [
                'required',
                'max:600'
            ],
            'employment_start_date'       => [
                'required',
                'date_format:Y-m-d'
            ],
            'employment_end_date'         => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:employment_start_date'
            ],
            'employment_status'         => [
                'required',
                'in:'.$this->format_in( $employee->employment_status_options() )
            ],
            'duty_status'               => [
                'required',
                'in:'.$this->format_in( $employee->duty_status_options() )
            ],
            'division_id'               => [
                'required',
                'exists:divisions,id'
            ],
            'department_id'             => [
                'nullable',
                'exists:departments,id'
            ],
            'position_id'               => [
                'required',
                'exists:positions,id'
            ],
            'supervisor_employee_id'    => [
                'nullable',
                'exists:employees,id',
                'different:id',
            ],
            'portal_pin'                => [
                'nullable',
                'digits:6',
            ],
            'yearly_leave_credits'      => [
                'nullable',
                'numeric',
                'decimal:0,1',
                'min:0',
                'max:999.9',
            ],
            'sss'                       => ['max:255'],
            'philhealth'                => ['max:255'],
            'pagibig'                   => ['max:255'],
            'tin'                       => ['max:255'],
            'passport_no'               => ['max:255'],
            'drivers_license_no'        => ['max:255'],
            'bank_name'                 => ['max:255'],
            'bank_account_no'           => ['max:255'],
            'emergency_contact_person'  => ['max:255'],
            'emergency_contact_no'      => ['max:255'],
        ];

        if( ! in_array($data['employment_status'] ?? null, ['REGU','PROB']) ){

            $rules['employment_end_date'] = [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:employment_start_date'
            ];
        }

        $validator = Validator::make($data,$rules);


        return $validator;
    }
    

    public function _create(Request $request){


        $validator = $this->validate_create($request->all());
   
        if ($validator->fails()) {
            return response()->json([
                'status'    => -2,
                'message'   => 'Failed Validation',
                'data'      => $validator->messages()
            ]);
        }

        $photo                          = $request->input('photo');
        $prefix                         = $request->input('prefix');
        $birthdate                      = $request->input('birthdate');
        $firstname                      = $request->input('firstname');
        $middlename                     = $request->input('middlename');
        $lastname                       = $request->input('lastname');
        $suffix                         = $request->input('suffix');
        $email                          = $request->input('email');
        $mobile_no                      = $request->input('mobile_no');
        $educational_attainment         = $request->input('educational_attainment');
        $school_university              = $request->input('school_university');
        $degree                         = $request->input('degree');
        $gender                         = $request->input('gender');
        $marital_status                 = $request->input('marital_status');
        $religion                       = $request->input('religion');
        $current_address                = $request->input('current_address');
        $permanent_address              = $request->input('permanent_address');
        $employment_start_date          = $request->input('employment_start_date');
        $employment_end_date            = $request->input('employment_end_date') ?: null;
        $employment_status              = $request->input('employment_status');
        $duty_status                    = $request->input('duty_status');
        $division_id                    = $request->input('division_id');
        $department_id                  = $request->input('department_id') ?: null;
        $position_id                    = $request->input('position_id');
        $supervisor_employee_id         = $request->input('supervisor_employee_id') ?: null;
        $portal_pin                     = $request->input('portal_pin');
        $yearly_leave_credits           = $request->input('yearly_leave_credits');
        $sss                            = $request->input('sss');
        $philhealth                     = $request->input('philhealth');
        $pagibig                        = $request->input('pagibig');
        $tin                            = $request->input('tin');
        $passport_no                    = $request->input('passport_no');
        $drivers_license_no             = $request->input('drivers_license_no');
        $bank_name                      = $request->input('bank_name');
        $bank_account_no                = $request->input('bank_account_no');
        $emergency_contact_person       = $request->input('emergency_contact_person');
        $emergency_contact_no           = $request->input('emergency_contact_no');
        

        try{

            $path = Storage::disk('public')->path('employee/photos/');

            if(!File::isDirectory($path)){
    
                File::makeDirectory($path, 0775, true, true);
            }
            
            rename(
                Storage::disk('local')->path('temp_uploads/'.$photo), 
                Storage::disk('public')->path('employee/photos/'.$photo)
            );

        }catch(\Exception $e){
            return response()->json([
                'status'    => 0,
                'message'   => $e->getMessage(),
                'data'      => []
            ]);
        }
       // Storage::disk('local')->move('temp_uploads/'.$photo, public_path('employee/photos/'.$photo));
        
        $user_id = Auth::user()->id;

        $employee = new Employee();

        $employee->photo                    = $photo;
        $employee->prefix                   = $prefix;
        $employee->birthdate                = $birthdate;
        $employee->firstname                = $firstname;
        $employee->middlename               = $middlename;
        $employee->lastname                 = $lastname;
        $employee->suffix                   = $suffix;
        $employee->email                    = $email;
        $employee->mobile_no                = $mobile_no;
        $employee->educational_attainment   = $educational_attainment;
        $employee->school_university        = $school_university;
        $employee->degree                   = $degree;
        $employee->gender                   = $gender;
        $employee->marital_status           = $marital_status;
        $employee->religion                 = $religion;
        $employee->current_address          = $current_address;
        $employee->permanent_address        = $permanent_address;
        $employee->employment_start_date    = $employment_start_date;
        $employee->employment_end_date      = $employment_end_date;
        $employee->employment_status        = $employment_status;
        $employee->duty_status              = $duty_status;
        $employee->division_id              = $division_id;
        $employee->department_id            = $department_id;
        $employee->position_id              = $position_id;
        $employee->supervisor_employee_id   = $supervisor_employee_id;
        $employee->yearly_leave_credits     = ($yearly_leave_credits !== null && $yearly_leave_credits !== '') ? $yearly_leave_credits : null;
        $employee->sss                      = $sss;
        $employee->philhealth               = $philhealth;
        $employee->pagibig                  = $pagibig;
        $employee->tin                      = $tin;
        $employee->passport_no              = $passport_no;
        $employee->drivers_license_no       = $drivers_license_no;
        $employee->bank_name                = $bank_name;
        $employee->bank_account_no          = $bank_account_no;
        $employee->emergency_contact_person = $emergency_contact_person;
        $employee->emergency_contact_no     = $emergency_contact_no;
        $employee->created_by               = $user_id;

        $plainPin = !empty($portal_pin) ? $portal_pin : Employee::generatePin();
        $employee->portal_pin = Hash::make($plainPin);
        
        $employee->save();

        return response()->json([
            'status'    => 1,
            'message'   => '',
            'data'      => [
                'id'            => $employee->id,
                'generated_pin' => $plainPin,
            ]
        ]);

    }

    public function _update(Request $request){

        $validator = $this->validate_update($request->all());
   
        if ($validator->fails()) {
            return response()->json([
                'status'    => -2,
                'message'   => 'Failed Validation',
                'data'      => $validator->messages()
            ]);
        }

        $id                             = $request->input('id');
        $photo                          = $request->input('photo');
        $prefix                         = $request->input('prefix');
        $birthdate                      = $request->input('birthdate');
        $firstname                      = $request->input('firstname');
        $middlename                     = $request->input('middlename');
        $lastname                       = $request->input('lastname');
        $suffix                         = $request->input('suffix');
        $email                          = $request->input('email');
        $mobile_no                      = $request->input('mobile_no');
        $educational_attainment         = $request->input('educational_attainment');
        $school_university              = $request->input('school_university');
        $degree                         = $request->input('degree');
        $gender                         = $request->input('gender');
        $marital_status                 = $request->input('marital_status');
        $religion                       = $request->input('religion');
        $current_address                = $request->input('current_address');
        $permanent_address              = $request->input('permanent_address');
        $employment_start_date          = $request->input('employment_start_date');
        $employment_end_date            = $request->input('employment_end_date') ?: null;
        $employment_status              = $request->input('employment_status');
        $duty_status                    = $request->input('duty_status');
        $division_id                    = $request->input('division_id');
        $department_id                  = $request->input('department_id') ?: null;
        $position_id                    = $request->input('position_id');
        $supervisor_employee_id         = $request->input('supervisor_employee_id') ?: null;
        $portal_pin                     = $request->input('portal_pin');
        $yearly_leave_credits           = $request->input('yearly_leave_credits');
        $sss                            = $request->input('sss');
        $philhealth                     = $request->input('philhealth');
        $pagibig                        = $request->input('pagibig');
        $tin                            = $request->input('tin');
        $passport_no                    = $request->input('passport_no');
        $drivers_license_no             = $request->input('drivers_license_no');
        $bank_name                      = $request->input('bank_name');
        $bank_account_no                = $request->input('bank_account_no');
        $emergency_contact_person       = $request->input('emergency_contact_person');
        $emergency_contact_no           = $request->input('emergency_contact_no');
        

        $employee = Employee::find($id);

        if(!$employee){
            return response()->json([
                'status'    => 0,
                'message'   => 'Record not found',
                'data'      => []
            ]);
        }

        if($employee->photo != $photo){

            try{

                $path = Storage::disk('public')->path('employee/photos/');

                if(!File::isDirectory($path)){
                    File::makeDirectory($path, 0775, true, true);
                }

                rename(
                    Storage::disk('local')->path('temp_uploads/'.$photo), 
                    Storage::disk('public')->path('employee/photos/'.$photo)
                );
            
            }catch(\Exception $e){

                return response()->json([
                    'status'    => 0,
                    'message'   => $e->getMessage(),
                    'data'      => []
                ]);
            }
        }
        
        $user_id = Auth::user()->id;

        $employee->photo                    = $photo;
        $employee->prefix                   = $prefix;
        $employee->birthdate                = $birthdate;
        $employee->firstname                = $firstname;
        $employee->middlename               = $middlename;
        $employee->lastname                 = $lastname;
        $employee->suffix                   = $suffix;
        $employee->email                    = $email;
        $employee->mobile_no                = $mobile_no;
        $employee->educational_attainment   = $educational_attainment;
        $employee->school_university        = $school_university;
        $employee->degree                   = $degree;
        $employee->gender                   = $gender;
        $employee->marital_status           = $marital_status;
        $employee->religion                 = $religion;
        $employee->current_address          = $current_address;
        $employee->permanent_address        = $permanent_address;
        $employee->employment_start_date    = $employment_start_date;
        $employee->employment_end_date      = $employment_end_date;
        $employee->employment_status        = $employment_status;
        $employee->duty_status              = $duty_status;
        $employee->division_id              = $division_id;
        $employee->department_id            = $department_id;
        $employee->position_id              = $position_id;
        $employee->supervisor_employee_id   = $supervisor_employee_id;
        $employee->yearly_leave_credits     = ($yearly_leave_credits !== null && $yearly_leave_credits !== '') ? $yearly_leave_credits : null;
        $employee->sss                      = $sss;
        $employee->philhealth               = $philhealth;
        $employee->pagibig                  = $pagibig;
        $employee->tin                      = $tin;
        $employee->passport_no              = $passport_no;
        $employee->drivers_license_no       = $drivers_license_no;
        $employee->bank_name                = $bank_name;
        $employee->bank_account_no          = $bank_account_no;
        $employee->emergency_contact_person = $emergency_contact_person;
        $employee->emergency_contact_no     = $emergency_contact_no;
        $employee->updated_by               = $user_id;

        if ($request->filled('portal_pin')) {
            $employee->portal_pin           = Hash::make($portal_pin);
        } elseif ($request->boolean('clear_portal_pin')) {
            $employee->portal_pin           = null;
        }
        
        $employee->save();

        return response()->json([
            'status'    => 1,
            'message'   => '',
            'data'      => [
                'id' => $employee->id,
            ]
        ]);


    }

    public function bulk_review(Request $request){

        $validator = Validator::make($request->all(),[
            'data' => 'required'
        ]);

        if ($validator->fails()) {
           
            return false;
        }

        $data = $request->input('data');

        $keys = [
            'birthdate',
            'prefix',
            'firstname',
            'middlename',
            'lastname',
            'suffix',
            'email',
            'mobile_no',
            'educational_attainment',
            'school_university',
            'degree',
            'gender',
            'marital_status',
            'religion',
            'emergency_contact_person',
            'emergency_contact_no',
            'current_address',
            'permanent_address',
            'employment_start_date',
            'employment_end_date',
            'employment_status',
            'duty_status',
            'division_id',
            'department_id',
            'position_id',
            'sss',
            'philhealth',
            'pagibig',
            'tin',
            'passport_no',
            'drivers_license_no',
            'bank_name',
            'bank_account_no'
        ];

        $lines = explode("/n",$data);

        $formated_data = [];

        foreach($lines as $k => $line){

            if($k == 0) continue;

            $cols = explode(",",$line);

            foreach($keys as $i => $key){

                if(isset($line[$i])){
                    $formated_data[$k-1][$key] = $line[$i];
                }else{
                    $formated_data[$k-1][$key] = '';
                }
            }

        }

        print_r($formated_data);
    }

    private function table_headers(){

        $position_options               = Employee::position_options();
        $department_options             = Employee::department_options_grouped();
        $employment_status_options      = Employee::employment_status_options();
        $duty_status_options            = Employee::duty_status_options();
        $marital_status_options         = Employee::marital_status_options();
        $educational_attainment_options = Employee::educational_attainment_options();

        $headers = [
            'ID'                    => 'id',
            'Prefix'                => ['key'=>'prefix','style'=>'min-width:100px'],
            'Firstname'             => ['key'=>'firstname','style'=>'min-width:200px'],
            'Middlename'            => ['key'=>'middlename','style'=>'min-width:200px'],
            'Lastname'              => ['key'=>'lastname','style'=>'min-width:200px'],
            'Suffix'                => ['key'=>'suffix','style'=>'text-align:center;min-width:100px'],
            'Birth Date'            => ['key'=>'birthdate','style'=>'min-width:100px;text-align:center'],
            'Gender'                => ['key'=>'gender','style'=>'text-align:center'],
            'Marital Status'        => ['key'=>function($data) use ($marital_status_options){
                $key = $data->marital_status;

                return $marital_status_options->$key; 
            },'style'=>'text-align:center;min-width:100px'],

            'Department'            => ['key'=>function($data){
                return optional($data->department)->name ?? '';
            },'style'=>'text-align:center,min-width:200px'],

            'Position'              => ['key'=>function($data){
                return optional($data->position)->name ?? '';
            },'style'=>'text-align:center;min-width:200px'],

            'Yearly Leave Credits'  => ['key'=>function($data){
                return $data->yearly_leave_credits !== null ? (float) $data->yearly_leave_credits : '';
            },'style'=>'text-align:center;min-width:150px'],

            'Employment Status'     => ['key'=>function($data) use ($employment_status_options){
                $key = $data->employment_status;
                return $employment_status_options->$key;
            },'style'=>'text-align:center;min-width:200px'],

            'Duty Status'           => ['key'=>function($data) use ($duty_status_options){
                $key = $data->duty_status;

                return $duty_status_options->$key;
            },'style'=>'min-width:100px;text-align:center'],

            'Employment Start Date' => ['key'=>'employment_start_date','style'=>'min-width:200px;text-align:center'],
            'Employment End Date'   => ['key'=>'employment_end_date','style'=>'min-width:200px;text-align:center'],
            'Tenure'                => ['key'=>function($data){
                $tenure = $data->tenure_formatted;
                return $tenure !== null ? $tenure : '-';
            },'style'=>'min-width:150px;text-align:center'],
            
            'Email'                     => ['key'=>'email','style'=>'min-width:250px;text-align:center'],
            'Mobile No.'                => ['key'=>'mobile_no','style'=>'min-width:100px'],
            
            'Educational Attainment'   => ['key'=>function($data) use ($educational_attainment_options){
                $key = $data->educational_attainment;
                return $educational_attainment_options->$key;
            },'style'=>'min-width:200px;text-align:center'],

            'School / University'       => ['key'=>'school_university','style'=>'min-width:300px;text-align:center'],
            'Degree'                    => ['key'=>'degree','style'=>'min-width:150px;text-align:center'],
            'Religon'                   => ['key'=>'religion','style'=>'min-width:150px;text-align:center'],
            'Emergency Contact Person'      => 'emergency_contact_person',
            'Emergency Contact Person No.'  => 'emergency_contact_person_no',

            'TIN'                   => ['key'=>'tin','style'=>'min-width:150px;text-align:center'],
            'SSS'                   => ['key'=>'sss','style'=>'min-width:150px;text-align:center'],
            'Philhealth'            => ['key'=>'philhealth','style'=>'min-width:150px;text-align:center'],
            'pag-IBIG'              => ['key'=>'pagibig','style'=>'min-width:150px;text-align:center'],
            "Driver's License No."  => ['key'=>'drivers_license_no','style'=>'min-width:150px;text-align:center'],
            'Passport No.'          => ['key'=>'passport_no','style'=>'min-width:150px;text-align:center'],
            'Bank'                  => 'bank_name',
            'Bank Account No.'      => 'bank_account_no'
        
        ];


        return $headers;
    }

    public function export_csv(Request $request){

        $now = Carbon::now();

        $csvFileName    = 'employee_masterlist_'.$now.'.csv';
        $csvFile        = fopen($csvFileName, 'w');
        
        $employees = new Employee();

        $employees = $employees->orderBy('id','ASC');

        $employees = $employees->get();

        $divisions = [];

        foreach($employees as $employee){

            if(!isset($divisions[$employee->division_id])){
                $divisions[$employee->division_id] = [];
            }

            $divisions[$employee->division_id][] = $employee;
        }

        ksort($divisions);
       
        
        $division_options = Employee::division_options();


        $headers = $this->table_headers();

        $header_row = [];

        foreach($headers as $title => $row){

            $header_row[] = $title;
        }

        foreach($divisions as $division_title => $employees){

            fputcsv($csvFile,[$division_options->$division_title]);

            fputcsv($csvFile,$header_row);

            foreach($employees as $employee){

                $entry_rows = [];

                foreach($headers as $title => $row){
                    
                    if(is_array($row)){

                        if(is_callable($row['key'])){

                            $val = $row['key']($employee);

                            $entry_rows[] = mb_convert_encoding($val,'UTF-8', 'ISO-8859-1');

                        }else{

                            $key = $row['key'];

                            $entry_rows[] =  mb_convert_encoding($employee->$key,'UTF-8', 'ISO-8859-1');
                        }

                    }else{

                        if(is_callable($row)){

                            $key = $row($employee);

                            $entry_rows[] = mb_convert_encoding($key,'UTF-8', 'ISO-8859-1');

                        }else{

                            $entry_rows[] = mb_convert_encoding($employee->$row,'UTF-8', 'ISO-8859-1');
                        }
                    }
                }

                fputcsv($csvFile,$entry_rows);
                
            }
            
            fputcsv($csvFile,['']);
            fputcsv($csvFile,['']);
        }
        
        

       // $headers = array_keys((array) $data[0]); // Get the column headers from the first row
        //fputcsv($csvFile, $headers);

        // foreach ($data as $row) {
        //     fputcsv($csvFile, (array) $row);
        // }

        fclose($csvFile);

        // Download the CSV file
        return response()->download(public_path($csvFileName))->deleteFileAfterSend(true);
    }

    public function print(Request $request){

        $query         = trim($request->input('query') ?? '');
        $status        = $request->input('employment_status') ?: ($request->input('status') ?? '');
        $division_id   = $request->input('division_id') ?? '';
        $department_id = $request->input('department_id') ?? '';
        $name_format   = $request->input('name_format');
        if (!in_array($name_format, ['lname_first', 'fname_first', 'lname', 'fname'], true)) {
            $name_format = 'fname_first';
        }
        if ($name_format === 'lname') {
            $name_format = 'lname_first';
        } elseif ($name_format === 'fname') {
            $name_format = 'fname_first';
        }

        $employeeQuery = Employee::query()->with(['division', 'department', 'position']);

        if ($query !== '') {
            $terms = array_filter(explode(' ', $query));
            $employeeQuery->where(function ($q) use ($terms) {
                foreach ($terms as $term) {
                    $q->where(function ($sub) use ($term) {
                        $sub->where('firstname', 'LIKE', '%' . $term . '%')
                            ->orWhere('middlename', 'LIKE', '%' . $term . '%')
                            ->orWhere('lastname', 'LIKE', '%' . $term . '%');
                    });
                }
            });
        }

        if ($status !== '') {
            $employeeQuery->where('employment_status', '=', $status);
        }

        if ($division_id !== '') {
            $employeeQuery->where('division_id', '=', $division_id);
        }

        if ($department_id !== '') {
            $employeeQuery->where('department_id', '=', $department_id);
        }

        if ($name_format === 'lname_first') {
            $employeeQuery->orderBy('lastname', 'ASC')->orderBy('firstname', 'ASC');
        } else {
            $employeeQuery->orderBy('firstname', 'ASC')->orderBy('lastname', 'ASC');
        }

        $employees = $employeeQuery->get();

        $divisions = [];

        foreach ($employees as $employee) {
            $divisionName   = $employee->division?->name ?? 'Unassigned Division';
            $departmentName = $employee->department?->name ?? 'Unassigned Department';

            if (!isset($divisions[$divisionName])) {
                $divisions[$divisionName] = [];
            }

            if (!isset($divisions[$divisionName][$departmentName])) {
                $divisions[$divisionName][$departmentName] = [];
            }

            $divisions[$divisionName][$departmentName][] = $employee;
        }

        ksort($divisions);
        foreach ($divisions as $divName => &$deptGroups) {
            ksort($deptGroups);
            foreach ($deptGroups as $deptName => &$deptEmployees) {
                usort($deptEmployees, function ($a, $b) use ($name_format) {
                    if ($name_format === 'lname_first') {
                        $cmp = strcasecmp(trim((string) $a->lastname), trim((string) $b->lastname));
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                        $cmp = strcasecmp(trim((string) $a->firstname), trim((string) $b->firstname));
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                        $cmp = strcasecmp(trim((string) $a->middlename), trim((string) $b->middlename));
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                    } else {
                        $cmp = strcasecmp(trim((string) $a->firstname), trim((string) $b->firstname));
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                        $cmp = strcasecmp(trim((string) $a->middlename), trim((string) $b->middlename));
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                        $cmp = strcasecmp(trim((string) $a->lastname), trim((string) $b->lastname));
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                    }

                    // Tie-breakers: suffix, prefix, and id
                    $cmp = strcasecmp(trim((string) $a->suffix), trim((string) $b->suffix));
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                    $cmp = strcasecmp(trim((string) $a->prefix), trim((string) $b->prefix));
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                    return $a->id <=> $b->id;
                });
            }
            unset($deptEmployees);
        }
        unset($deptGroups);

        $appliedFilters = [];
        if ($query !== '') {
            $appliedFilters['Search'] = $query;
        }
        if ($status !== '') {
            $statusOptions = (array) Employee::employment_status_options();
            $appliedFilters['Employment Status'] = $statusOptions[$status] ?? $status;
        }
        if ($division_id !== '') {
            $div = Division::find($division_id);
            $appliedFilters['Division'] = $div ? $div->name : ('Division #' . $division_id);
        }
        if ($department_id !== '') {
            $dept = Department::find($department_id);
            $appliedFilters['Department'] = $dept ? $dept->name : ('Department #' . $department_id);
        }

        $employment_status_options = (array) Employee::employment_status_options();
        $duty_status_options       = (array) Employee::duty_status_options();

        return view('employee/print', [
            'divisions'                 => $divisions,
            'totalCount'                => $employees->count(),
            'appliedFilters'            => $appliedFilters,
            'employment_status_options' => $employment_status_options,
            'duty_status_options'       => $duty_status_options,
            'name_format'               => $name_format,
            'now'                       => Carbon::now()
        ]);
    }

    public function employee_template_id($id,Request $request){

        $employee = Employee::findOrFail($id);

        return view('employee/employee-template-id',[
            'employee' => $employee
        ]);
    }

    public function public_display($id){
        $employee = Employee::findOrFail($id);

        return response()->json([
            'employment_status'         => $employee->employment_status,
            'firstname'                 => $employee->firstname,
            'middlename'                => $employee->middlename,
            'lastname'                  => $employee->lastname,
            'suffix'                    => $employee->suffix
        ]);
    }

    public function bulk_update_view() {
        $employeeModel = new Employee();
        
        $employees = Employee::whereNull('deleted_at')->orderBy('id', 'ASC')->get();
        
        $options = [
            'gender' => $employeeModel->gender_options(),
            'marital_status' => $employeeModel->marital_status_options(),
            'employment_status' => $employeeModel->employment_status_options(),
            'duty_status' => $employeeModel->duty_status_options(),
            'division' => $employeeModel->division_options(),
            'department_grouped' => $employeeModel->department_options_grouped(),
            'position' => $employeeModel->position_options(),
            'educational_attainment' => $employeeModel->educational_attainment_options(),
        ];

        return view('employee/bulk-update', [
            'employeesJson' => $employees->toJson(),
            'optionsJson' => json_encode($options),
        ]);
    }

    public function commit_bulk_update(Request $request) {
        $validator = Validator::make($request->all(), [
            'rows' => 'required|array',
            'rows.*.id' => 'required|integer|exists:employees,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => -2,
                'message' => 'Failed Validation',
                'data' => $validator->messages()
            ]);
        }

        $rows = $request->input('rows');

        $uppercase_fields = ['gender', 'marital_status', 'employment_status', 'duty_status', 'educational_attainment'];

        foreach ($rows as $index => $row) {
            foreach ($row as $key => $value) {
                if (is_string($value)) {
                    $trimmed = trim($value);
                    if (in_array($key, $uppercase_fields)) {
                        $rows[$index][$key] = strtoupper($trimmed);
                    } else {
                        $rows[$index][$key] = $trimmed === '' ? null : $trimmed;
                    }
                }
            }
        }

        $updated_count = 0;
        $user_id = Auth::user()->id;

        $all_errors = [];

        foreach ($rows as $row) {
            $row_validator = $this->validate_bulk_row($row);
            if ($row_validator->fails()) {
                $all_errors[$row['id']] = $row_validator->errors()->toArray();
            }
        }

        if (!empty($all_errors)) {
            return response()->json([
                'status' => -2,
                'message' => 'Validation failed for one or more rows.',
                'errors' => $all_errors
            ]);
        }

        try {
            \DB::beginTransaction();

            foreach ($rows as $row) {
                $employee = Employee::findOrFail($row['id']);

                $employee->prefix                   = $row['prefix'];
                $employee->firstname                = $row['firstname'];
                $employee->middlename               = $row['middlename'];
                $employee->lastname                 = $row['lastname'];
                $employee->suffix                   = $row['suffix'];
                $employee->birthdate                = $row['birthdate'];
                $employee->gender                   = $row['gender'];
                $employee->marital_status           = $row['marital_status'];
                $employee->religion                 = $row['religion'];
                $employee->mobile_no                = $row['mobile_no'];
                $employee->email                    = $row['email'];
                $employee->current_address          = $row['current_address'];
                $employee->permanent_address        = $row['permanent_address'];
                $employee->employment_start_date    = $row['employment_start_date'];
                $employee->employment_end_date      = $row['employment_end_date'];
                $employee->employment_status        = $row['employment_status'];
                $employee->duty_status              = $row['duty_status'];
                $employee->division_id              = $row['division_id'];
                $employee->department_id            = $row['department_id'];
                $employee->position_id              = $row['position_id'];
                if (array_key_exists('yearly_leave_credits', $row)) {
                    $employee->yearly_leave_credits = ($row['yearly_leave_credits'] !== null && $row['yearly_leave_credits'] !== '') ? $row['yearly_leave_credits'] : null;
                }
                $employee->sss                      = $row['sss'];
                $employee->philhealth               = $row['philhealth'];
                $employee->pagibig                  = $row['pagibig'];
                $employee->tin                      = $row['tin'];
                $employee->passport_no              = $row['passport_no'];
                $employee->drivers_license_no       = $row['drivers_license_no'];
                $employee->educational_attainment   = $row['educational_attainment'];
                $employee->school_university        = $row['school_university'];
                $employee->degree                   = $row['degree'];
                $employee->bank_name                = $row['bank_name'];
                $employee->bank_account_no          = $row['bank_account_no'];
                $employee->emergency_contact_person = $row['emergency_contact_person'];
                $employee->emergency_contact_no     = $row['emergency_contact_no'];
                $employee->updated_by               = $user_id;

                $employee->save();
                $updated_count++;
            }

            \DB::commit();

            return response()->json([
                'status' => 1,
                'message' => "Successfully updated {$updated_count} employee records."
            ]);

        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json([
                'status' => 0,
                'message' => 'Error committing updates: ' . $e->getMessage()
            ]);
        }
    }

    private function validate_bulk_row($row) {
        $employee = new Employee();
        
        $uppercase_fields = ['gender', 'marital_status', 'employment_status', 'duty_status', 'educational_attainment'];

        foreach ($row as $key => $value) {
            if (is_string($value)) {
                $trimmed = trim($value);
                if (in_array($key, $uppercase_fields)) {
                    $row[$key] = strtoupper($trimmed);
                } else {
                    $row[$key] = $trimmed === '' ? null : $trimmed;
                }
            }
        }

        $rules = [
            'id' => 'required|integer|exists:employees,id',
            'prefix' => 'nullable|max:255',
            'firstname' => 'required|max:255',
            'middlename' => 'nullable|max:255',
            'lastname' => 'required|max:255',
            'suffix' => 'nullable|max:255',
            'birthdate' => 'required|date_format:Y-m-d',
            'gender' => 'required|in:' . $this->format_in($employee->gender_options()),
            'marital_status' => 'required|in:' . $this->format_in($employee->marital_status_options()),
            'religion' => 'nullable|max:255',
            'mobile_no' => 'nullable|max:255',
            'email' => 'nullable|email|max:255',
            'current_address' => 'required|max:600',
            'permanent_address' => 'required|max:600',
            'employment_start_date' => 'required|date_format:Y-m-d',
            'employment_end_date' => 'nullable|date_format:Y-m-d|after_or_equal:employment_start_date',
            'employment_status' => 'required|in:' . $this->format_in($employee->employment_status_options()),
            'duty_status' => 'required|in:' . $this->format_in($employee->duty_status_options()),
            'division_id' => 'required|exists:divisions,id',
            'department_id' => 'nullable|exists:departments,id',
            'position_id' => 'required|exists:positions,id',
            'yearly_leave_credits' => ['nullable', 'numeric', 'decimal:0,1', 'min:0', 'max:999.9'],
            'sss' => 'nullable|max:255',
            'philhealth' => 'nullable|max:255',
            'pagibig' => 'nullable|max:255',
            'tin' => 'nullable|max:255',
            'passport_no' => 'nullable|max:255',
            'drivers_license_no' => 'nullable|max:255',
            'educational_attainment' => 'required|in:' . $this->format_in($employee->educational_attainment_options()),
            'school_university' => 'nullable|max:255',
            'degree' => 'nullable|max:255',
            'bank_name' => 'nullable|max:255',
            'bank_account_no' => 'nullable|max:255',
            'emergency_contact_person' => 'nullable|max:255',
            'emergency_contact_no' => 'nullable|max:255',
        ];

        if (isset($row['employment_status']) && !in_array($row['employment_status'], ['REGU', 'PROB'])) {
            $rules['employment_end_date'] = 'required|date_format:Y-m-d|after_or_equal:employment_start_date';
        }

        if (!empty($row['division'])) {
            $deptOptions = Employee::department_options_grouped($row['division']);
            if (!empty($deptOptions)) {
                $rules['department'] = 'nullable|in:' . $this->format_in($deptOptions);
            }
        }

        return Validator::make($row, $rules);
    }

    private function null_or_trim($val) {
        $trimmed = trim($val);
        return $trimmed === '' ? null : $trimmed;
    }

    public function _delete(Request $request)
    {
        $id = (int) $request->input('id');

        $validator = Validator::make($request->all(), [
            'id' => [
                'required',
                'integer',
            ]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'    => -2,
                'message'   => 'Failed Validation',
                'data'      => $validator->messages()
            ]);
        }

        $employee = Employee::find($id);

        if (!$employee) {
            return response()->json([
                'status'    => 0,
                'message'   => 'Record not found',
                'data'      => []
            ]);
        }

        $employee->deleted_by = Auth::id();
        $employee->save();

        if (!$employee->delete()) {
            return response()->json([
                'status'    => 0,
                'message'   => 'Failed to delete record',
                'data'      => []
            ]);
        }

        return response()->json([
            'status'    => 1,
            'message'   => 'Employee record deleted successfully',
            'data'      => [
                'id' => $id
            ]
        ]);
    }

    public function destroy($id)
    {
        $employee = Employee::findOrFail((int) $id);

        $employee->deleted_by = Auth::id();
        $employee->save();
        $employee->delete();

        if (request()->wantsJson()) {
            return response()->json([
                'status'  => 1,
                'message' => 'Employee record deleted successfully',
                'data'    => ['id' => (int) $id]
            ]);
        }

        return redirect()->route('employees')->with('success', 'Employee record deleted successfully.');
    }
}


//insert into `employees` (`photo`, `prefix`, `birthdate`, `firstname`, `middlename`, `lastname`, `suffix`, `email`, `mobile_no`, `educational_attainment`, `school_university`, `degree`, `gender`, `marital_status`, `religion`, `current_address`, `permanent_address`, `employment_start_date`, `employment_end_date`, `employment_status`, `duty_status`, `division`, `department`, `position`, `sss`, `philhealth`, `pagibig`, `tin`, `passport_no`, `drivers_license_no`, `bank_name`, `bank_account_no`, `emergency_contact_person`, `emergency_contact_no`, `updated_at`, `created_at`) values (?, prefix, 2025-08-02, firstname, middlename, lastname, suffix, email@email.com, mobile no, HS, school, degree, M, SING, religion, current, permaenent, 2025-08-02, 2025-08-02, REGU, ONLV, ADMNHR, OCUSAF, ADHRST, sss, phil, pagibig, tin, pass, drivers, bank name, bank accnt, ?, ?, 2025-02-07 17:30:22, 2025-02-07 17:30:22)