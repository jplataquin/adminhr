<div>
    <div class="card-body p-4">
            <form action="#">      
                <div class="row g-4">
                    <div class="col-12">
                        <x-image-input name="photo" disabled="true" class="editable" value="{{$employee->photo}}"></x-image-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Prefix" id="prefix" value="{{$employee->prefix}}" data-value="{{$employee->prefix}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Birth Date" id="birthdate" type="date" required="true" value="{{$employee->birthdate}}" data-value="{{$employee->birthdate}}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Firstname" id="firstname" required="true" value="{{$employee->firstname}}" data-value="{{$employee->firstname}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Middlename" id="middlename" value="{{$employee->middlename}}" data-value="{{$employee->middlename}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    
                    <div class="col-md-6">
                        <x-text-input label="Lastname" id="lastname" required="true" value="{{$employee->lastname}}" data-value="{{$employee->lastname}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Suffix" id="suffix" value="{{$employee->suffix}}" data-value="{{$employee->suffix}}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Employment Start Date" required="true" id="employment_start_date"  value="{{$employee->employment_start_date}}" data-value="{{$employee->employment_start_date}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Employment End Date" id="employment_end_date"  value="{{$employee->employment_end_date}}" data-value="{{$employee->employment_end_date}}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Employment Status" id="employment_status" data-value="{{$employee->employment_status}}" disabled="true" class="editable">
                            @foreach($employee->employment_status_options() as $val=>$text)
                                <option value="{{$val}}" @if($employee->employment_status == $val) selected @endif>{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="col-md-6">
                        <x-select-input label="Duty Status" id="duty_status" data-value="{{$employee->duty_status}}" disabled="true" class="editable">
                            @foreach($employee->duty_status_options() as $val=>$text)
                                <option value="{{$val}}" @if($employee->duty_status == $val) selected @endif>{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Division" id="division_id" data-value="{{$employee->division_id}}" disabled="true" class="editable">
                            @foreach($employee->division_options() as $val=>$text)
                                <option value="{{$val}}" @if($employee->division_id == $val) selected @endif>{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="col-md-6">
                        <x-select-input label="Department" id="department_id" data-value="{{$employee->department_id}}" dependon="#division_id" disabled="true" class="editable">
                            <option value="" @if(empty($employee->department_id)) selected @endif> - </option>
                            @foreach($employee->department_options_grouped() as $group=>$options)
                                @foreach($options as $val=>$text)
                                    <option group="{{$group}}" value="{{$val}}" @if($employee->department_id == $val) selected @endif >{{$text}}</option>
                                @endforeach
                            @endforeach
                        </x-select-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Position" id="position_id" data-value="{{$employee->position_id}}" disabled="true" class="editable">
                            @foreach($employee->position_options() as $val=>$text)
                                <option value="{{$val}}" @if($employee->position_id == $val) selected @endif>{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input type="number" step="0.1" min="0" max="999.9" label="Yearly Leave Credits" id="yearly_leave_credits" value="{{ $employee->yearly_leave_credits !== null ? (float) $employee->yearly_leave_credits : '' }}" data-value="{{ $employee->yearly_leave_credits !== null ? (float) $employee->yearly_leave_credits : '' }}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Supervisor" id="supervisor_employee_id" data-value="{{$employee->supervisor_employee_id}}" disabled="true" class="editable">
                            <option value="">
                                @if($employee->effective_supervisor)
                                    -- Auto: {{ $employee->effective_supervisor->full_name }} ({{ $employee->department?->supervisor_employee_id == $employee->effective_supervisor->id ? 'Department Head' : 'Division Head' }}) --
                                @else
                                    -- Auto (Inherit from Department / Division) --
                                @endif
                            </option>
                            @foreach($supervisors as $sup)
                                <option value="{{$sup->id}}" @if($employee->supervisor_employee_id == $sup->id) selected @endif>
                                    {{$sup->full_name}} ({{$sup->position?->name ?? 'Employee'}})
                                </option>
                            @endforeach
                        </x-select-input>
                        @if($employee->supervisor_employee_id)
                            <div class="form-text small text-warning mt-1">
                                <i class="bi bi-person-check-fill me-1"></i> Individual override assigned.
                            </div>
                        @elseif($employee->effective_supervisor)
                            <div class="form-text small text-info mt-1">
                                <i class="bi bi-diagram-3-fill me-1"></i> Inherited from {{ $employee->department?->supervisor_employee_id == $employee->effective_supervisor->id ? 'Department' : 'Division' }} Head.
                            </div>
                        @endif
                    </div>

                    <div class="col-12">
                        <hr/>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Email" id="email" value="{{$employee->email}}" data-value="{{$employee->email}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Mobile No." id="mobile_no" value="{{$employee->mobile_no}}" data-value="{{$employee->mobile_no}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <label for="portal_pin" class="form-label d-flex justify-content-between align-items-center">
                            <span>Portal PIN</span>
                            <div>
                                @if(!empty($employee->portal_pin))
                                    <span class="badge bg-success small me-1"><i class="bi bi-shield-check me-1"></i>PIN Configured</span>
                                @else
                                    <span class="badge bg-secondary small me-1">No PIN Set</span>
                                @endif
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none d-none" id="btn_generate_edit_pin">
                                    <i class="bi bi-magic me-1"></i>Auto-Generate
                                </button>
                            </div>
                        </label>
                        <input type="text" id="portal_pin" class="form-control editable font-mono" disabled placeholder="Enter new 6-digit PIN to set/change" maxlength="6" minlength="6" pattern="[0-9]{6}">
                        <div class="form-text small text-secondary">Mandatory 6-digit PIN used by employees to log in at /portal/login.</div>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Educational Attainment" id="educational_attainment" data-value="{{$employee->educational_attainment}}" disabled="true" class="editable">
                            @foreach($employee->educational_attainment_options() as $val=>$text)
                                <option value="{{$val}}" @if($employee->educational_attainment == $val) selected @endif>{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="School/University" id="school_university" value="{{$employee->school_university}}" data-value="{{$employee->school_university}}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Degree" id="degree"  value="{{$employee->degree}}" data-value="{{$employee->degree}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-select-input label="Gender" id="gender" data-value="{{$employee->gender}}" disabled="true" class="editable">
                            @foreach($employee->gender_options() as $val=>$text)
                                <option value="{{$val}}" @if($employee->gender == $val) selected @endif>{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Marital Status" id="marital_status" data-value="{{$employee->marital_status}}" disabled="true" class="editable">
                            @foreach($employee->marital_status_options() as $val=>$text)
                                <option value="{{$val}}" @if($employee->marital_status == $val) selected @endif>{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Religion" id="religion"  value="{{$employee->religion}}" data-value="{{$employee->religion}}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Emergency Contact Person" id="emergency_contact_person"  value="{{$employee->emergency_contact_person}}" data-value="{{$employee->emergency_contact_person}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Emergency Contact No." id="emergency_contact_no"  value="{{$employee->emergency_contact_no}}" data-value="{{$employee->emergency_contact_no}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    
                    <div class="col-12">
                        <x-textarea-input label="Current Address" required="true" id="current_address" data-value="{{$employee->current_address}}" disabled="true" class="editable">
                            {{$employee->current_address}}
                        </x-textarea-input>
                    </div>                    
                    <div class="col-12">
                        <x-textarea-input label="Permanent Address" required="true" id="permanent_address" data-value="{{$employee->permanent_address}}" disabled="true" class="editable">
                            {{$employee->permanent_address}}
                        </x-textarea-input>
                    </div>
                    
                    <div class="col-12">
                        <hr/>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="SSS" id="sss"  value="{{$employee->sss}}" data-value="{{$employee->sss}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Philhealth" id="philhealth" value="{{$employee->philhealth}}" data-value="{{$employee->philhealth}}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Pag IBIG" id="pagibig" value="{{$employee->pagibig}}" data-value="{{$employee->pagibig}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="TIN" id="tin" value="{{$employee->tin}}" data-value="{{$employee->tin}}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Passport No." id="passport_no" value="{{$employee->passport_no}}" data-value="{{$employee->passport_no}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Driver's License No." id="drivers_license_no" value="{{$employee->drivers_license_no}}" data-value="{{$employee->drivers_license_no}}" disabled="true" class="editable"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Bank Name" id="bank_name" value="{{$employee->bank_name}}" data-value="{{$employee->bank_name}}" disabled="true" class="editable"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Bank Account No." id="bank_account_no" value="{{$employee->bank_account_no}}" data-value="{{$employee->bank_account_no}}" disabled="true" class="editable"></x-text-input>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-footer d-flex justify-content-end py-3 bg-body">
            <x-danger-button type="button" class="me-auto" id="deleteBtn"><i class="bi bi-trash me-1"></i> Delete</x-danger-button>
            <x-primary-button class="me-2" id="editBtn">Edit</x-primary-button>
            <x-primary-button class="d-none me-2" id="updateBtn">Update</x-primary-button>
            <x-secondary-button class="me-2" id="cancelBtn">Cancel</x-secondary-button>
        </div>

        <script type="module">
            import {$q} from '/adarna.js';

            const editBtn   = $id('editBtn');
            const updateBtn = $id('updateBtn');
            const cancelBtn = $id('cancelBtn');
            const deleteBtn = $id('deleteBtn');

            if (deleteBtn) {
                deleteBtn.onclick = () => {
                    $ui.confirm('Are you sure you want to delete this employee record?').then(result => {
                        if (result.isConfirmed) {
                            $ui.blockUI();
                            $_POST('/api/employee/delete', {
                                id: '{{$employee->id}}'
                            }).then(reply => {
                                $ui.unblockUI();
                                if (reply.status <= 0) {
                                    $ui.showError(reply);
                                    return false;
                                }
                                window.$url('/employees');
                            });
                        }
                    });
                };
            }

            const required_indicator = $q('.required_indicator').items();

            required_indicator.map(item=>{
                item.style.display = 'none';
            });

            $dateOnlyInput([
                birthdate,
                employment_start_date,
                employment_end_date
            ]);

            const updateEndDateMin = () => {
                if (employment_start_date.value) {
                    employment_end_date.min = employment_start_date.value;
                } else {
                    employment_end_date.removeAttribute('min');
                }
            };

            employment_start_date.addEventListener('change', updateEndDateMin);
            employment_start_date.addEventListener('input', updateEndDateMin);
            updateEndDateMin();
            
            const btnGenerateEditPin = $id('btn_generate_edit_pin');
            if (btnGenerateEditPin) {
                btnGenerateEditPin.onclick = () => {
                    portal_pin.value = Math.floor(100000 + Math.random() * 900000).toString();
                };
            }

            cancelBtn.onclick = (e)=>{
                window.$back();
            }

            editBtn.onclick = (e)=>{
                btnGenerateEditPin?.classList.remove('d-none');
                $q('.editable').items().map(item=>{
                    if(typeof item.disabled == 'undefined'){
                        item.setAttribute('disabled',false);
                    }else{
                        item.disabled = false;
                    }
                });

                required_indicator.map(item=>{
                    item.style.display = 'inline';
                });
                
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });

                editBtn.classList.add('d-none');
                updateBtn.classList.remove('d-none');

                cancelBtn.onclick = (e)=>{
                    e.preventDefault();
                    btnGenerateEditPin?.classList.add('d-none');
                    editBtn.classList.remove('d-none');
                    updateBtn.classList.add('d-none');

                    $q('.editable').items().map(item=>{
                        if(typeof item.disabled == 'undefined'){
                            item.setAttribute('disabled',true);
                        }else{
                            item.disabled = true;
                            item.value = item.getAttribute('data-value');
                        }
                    });

                    cancelBtn.onclick = ()=>{
                        window.$back();
                    }
                }
            }

            updateBtn.onclick = (e)=>{
                if (employment_start_date.value && employment_end_date.value && employment_end_date.value < employment_start_date.value) {
                    $ui.showError({
                        status: -2,
                        data: {
                            employment_end_date: ['The employment end date must be a date after or equal to employment start date.']
                        }
                    });
                    return false;
                }

                $ui.blockUI();
                $_POST('/api/employee/update',{
                    id                       :'{{$employee->id}}',
                    photo                    : data_photo.value,
                    prefix                   : prefix.value,
                    birthdate                : birthdate.value,
                    firstname                : firstname.value,
                    middlename               : middlename.value,
                    lastname                 : lastname.value,
                    suffix                   : suffix.value,
                    email                    : email.value,
                    mobile_no                : mobile_no.value,
                    portal_pin               : portal_pin.value,
                    educational_attainment   : educational_attainment.value,
                    school_university        : school_university.value,
                    degree                   : degree.value,
                    gender                   : gender.value,
                    marital_status           : marital_status.value,
                    religion                 : religion.value,
                    current_address          : current_address.value,
                    permanent_address        : permanent_address.value,
                    employment_start_date    : employment_start_date.value,
                    employment_end_date      : employment_end_date.value,
                    employment_status        : employment_status.value,
                    duty_status              : duty_status.value,
                    division_id              : division_id.value,
                    department_id            : department_id.value,
                    position_id              : position_id.value,
                    supervisor_employee_id   : supervisor_employee_id.value,
                    yearly_leave_credits     : yearly_leave_credits.value,
                    sss                      : sss.value,
                    philhealth               : philhealth.value,
                    pagibig                  : pagibig.value,
                    tin                      : tin.value,
                    passport_no              : passport_no.value,
                    drivers_license_no       : drivers_license_no.value,
                    bank_name                : bank_name.value,
                    bank_account_no          : bank_account_no.value,
                    emergency_contact_person : emergency_contact_person.value,
                    emergency_contact_no     : emergency_contact_no.value
                }).then(reply=>{
                    $ui.unblockUI();
                    if(reply.status <= 0){
                        $ui.showError(reply);
                        return false;
                    }
                    window.$url('/employee/'+reply.data.id);
                });
            }
        </script>
</div>
