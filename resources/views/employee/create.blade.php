<x-app-layout>
    <div class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3">
            <h3 class="h5 mb-0">
               Create Employee
            </h3>
        </div>

        <div class="card-body p-4">
            <form action="#">
                <div class="row g-4">
                    <div class="col-12">
                        <x-image-input name="photo"></x-image-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Prefix" id="prefix"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input required="true" label="Birth Date" type="date" id="birthdate"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input required="true" label="Firstname" id="firstname"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Middlename" id="middlename"></x-text-input>
                    </div>
                    
                    <div class="col-md-6">
                        <x-text-input required="true" label="Lastname" id="lastname"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Suffix" id="suffix"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input required="true" label="Employment Start Date" type="date" id="employment_start_date"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Employment End Date" type="date" id="employment_end_date"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Employment Status" id="employment_status">
                            @foreach($employee->employment_status_options() as $val=>$text)
                                <option value="{{$val}}">{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="col-md-6">
                        <x-select-input label="Duty Status" id="duty_status">
                            @foreach($employee->duty_status_options() as $val=>$text)
                                <option value="{{$val}}">{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Division" id="division_id">
                            @foreach($employee->division_options() as $val=>$text)
                                <option value="{{$val}}">{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="col-md-6">
                        <x-select-input label="Department" id="department_id" dependon="#division_id">
                            <option value=""> - </option>
                            @foreach($employee->department_options_grouped() as $group=>$options)
                                @foreach($options as $val=>$text)
                                    <option group="{{$group}}" value="{{$val}}">{{$text}}</option>
                                @endforeach
                            @endforeach
                        </x-select-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Position" id="position_id">
                            @foreach($employee->position_options() as $val=>$text)
                                <option value="{{$val}}">{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input type="number" step="0.1" min="0" max="999.9" label="Yearly Leave Credits" id="yearly_leave_credits"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Supervisor" id="supervisor_employee_id">
                            <option value="">-- Auto (Inherit from Department / Division) --</option>
                            @foreach($supervisors as $sup)
                                <option value="{{$sup->id}}">{{$sup->full_name}} ({{$sup->position?->name ?? 'Employee'}})</option>
                            @endforeach
                        </x-select-input>
                    </div>
                      
                    <div class="col-12">
                        <hr/>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Email" id="email"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Mobile No." id="mobile_no"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <label for="portal_pin" class="form-label d-flex justify-content-between align-items-center mb-1">
                            <span>Portal PIN <span class="badge bg-primary-subtle border border-primary small ms-1">Auto-Generated</span></span>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btn_regenerate_pin">
                                <i class="bi bi-arrow-clockwise me-1"></i>Regenerate PIN
                            </button>
                        </label>
                        <div class="input-group">
                            <input type="text" id="portal_pin" class="form-control font-mono" maxlength="6" minlength="6" placeholder="6-digit PIN" pattern="[0-9]{6}">
                            <button class="btn btn-outline-secondary" type="button" id="btn_toggle_pin" title="Toggle visibility">
                                <i class="bi bi-eye" id="pin_toggle_icon"></i>
                            </button>
                        </div>
                        <div class="form-text small text-secondary">Automatically generated for employee portal access. You can keep or regenerate this.</div>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Educational Attainment" id="educational_attainment">
                            @foreach($employee->educational_attainment_options() as $val=>$text)
                                <option value="{{$val}}">{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="School/University" id="school_university"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Degree" id="degree"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-select-input label="Gender" id="gender">
                            @foreach($employee->gender_options() as $val=>$text)
                                <option value="{{$val}}">{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>

                    <div class="col-md-6">
                        <x-select-input label="Marital Status" id="marital_status">
                            @foreach($employee->marital_status_options() as $val=>$text)
                                <option value="{{$val}}">{{$text}}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Religion" id="religion"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Emergency Contact Person" id="emergency_contact_person"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Emergency Contact No." id="emergency_contact_no"></x-text-input>
                    </div>
                    
                    <div class="col-12">
                        <x-textarea-input label="Current Address" id="current_address" required="true"></x-textarea-input>
                    </div>                    
                    <div class="col-12">
                        <x-textarea-input label="Permanent Address" id="permanent_address" required="true"></x-textarea-input>
                    </div>
                    
                    <div class="col-12">
                        <hr/>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="SSS" id="sss"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Philhealth" id="philhealth"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Pag-IBIG" id="pagibig"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="TIN" id="tin"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Passport No." id="passport_no"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Driver's License No." id="drivers_license_no"></x-text-input>
                    </div>

                    <div class="col-md-6">
                        <x-text-input label="Bank Name" id="bank_name"></x-text-input>
                    </div>
                    <div class="col-md-6">
                        <x-text-input label="Bank Account No." id="bank_account_no"></x-text-input>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-footer d-flex justify-content-end py-3 bg-body">
            <x-secondary-button class="me-2" id="cancelBtn">Cancel</x-secondary-button>
            <x-primary-button id="submitBtn">Submit</x-primary-button>
        </div>
    </div>

    <script type="module">
        import {$q} from '/adarna.js';

        const submitBtn = $id('submitBtn');
        const cancelBtn = $id('cancelBtn');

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

        const portalPinInput = $id('portal_pin');
        const btnRegeneratePin = $id('btn_regenerate_pin');
        const btnTogglePin = $id('btn_toggle_pin');
        const pinToggleIcon = $id('pin_toggle_icon');

        function generateRandomPin() {
            return Math.floor(100000 + Math.random() * 900000).toString();
        }

        if (portalPinInput && !portalPinInput.value) {
            portalPinInput.value = generateRandomPin();
        }

        if (btnRegeneratePin && portalPinInput) {
            btnRegeneratePin.addEventListener('click', () => {
                portalPinInput.value = generateRandomPin();
            });
        }

        if (btnTogglePin && portalPinInput && pinToggleIcon) {
            btnTogglePin.addEventListener('click', () => {
                if (portalPinInput.type === 'text') {
                    portalPinInput.type = 'password';
                    pinToggleIcon.className = 'bi bi-eye-slash';
                } else {
                    portalPinInput.type = 'text';
                    pinToggleIcon.className = 'bi bi-eye';
                }
            });
        }

        cancelBtn.onclick = (e)=>{
            window.$url('/employees');
        }
        
        submitBtn.onclick = (e)=>{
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

            $_POST('/api/employee/create',{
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
</x-app-layout>
