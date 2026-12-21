<x-app-layout>

    <div class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center">
            <h3 class="h5 mb-0">
                Review Ledger
            </h3>
            <a href="{{ route('ledger.logs', $ledger->id) }}" class="btn btn-outline-info btn-sm" id="showUpdateLogsBtn">
                <i class="bi bi-clock-history me-1"></i> Show Update Logs
            </a>
        </div>

        <div class="card-body p-4">
            <form id="form" autocomplete="off">
                <div class="mb-3">
                    <x-text-input label="Account" name="account" id="account" disabled="true" value="{{$ledger_account->name}}"></x-text-input>
                </div>

                <div class="mb-3">
                    <x-text-input label="Name" name="name" class="editable" id="name" disabled="true" value="{{$ledger->name}}"></x-text-input>
                </div>
                <div class="mb-3">
                    <x-select-input label="Ledger Type" name="ledger_type_id" id="ledger_type_id" disabled="true">
                        <option value=""> -- Select Ledger Type -- </option>
                        @if(isset($ledger_types))
                            @foreach($ledger_types as $type)
                                <option value="{{$type->id}}" @if($ledger->ledger_type_id == $type->id) selected @endif>{{$type->text}}</option>
                            @endforeach
                        @endif
                    </x-select-input>
                </div>
                <div class="mb-3">
                    <x-text-input label="Status" name="status" id="status" disabled="true" value="{{$ledger->status}}"></x-text-input>
                </div>
                <div class="mb-3">
                    <x-textarea-input label="Description" class="editable" name="description" id="description" disabled="true">
                    {{$ledger->description}}
                    </x-text-input>
                </div>

                <div class="mb-3">
                    <x-textarea-input label="Template" class="editable" name="template" id="template" disabled="true">
                    {{$ledger->template}}
                    </x-text-input>
                </div>

                <div class="mb-3">
                    <x-text-input label="Unit" class="editable" name="unit" id="unit" disabled="true" value="{{$ledger->unit}}"></x-text-input>
                </div>
                
                <div class="mb-3">
                    <x-record-meta :record="$ledger"></x-record-meta>
                </div>
            </form> 
        </div>

        <div class="card-footer bg-body py-3 border-top">
            <x-review-controls :record='$ledger'></x-review-controls>
        </div>
    </div>

    <div class="card shadow-sm border-0 m-4 mt-5">
        <div class="card-header bg-body py-3">
            <h3 class="h5 mb-0">Entries</h3>
        </div>

        <div class="card-body">
            <div class="row text-center mb-4 g-2">
                <div class="col-3">
                    <div class="p-2 border rounded bg-body-tertiary h-100 d-flex flex-column justify-content-center">
                        <h4 id="total_entries" class="h5 mb-1">{{ number_format($total_entries ?? 0) }}</h4>
                        <small class="text-secondary text-uppercase fw-bold">Entries</small>
                    </div>
                </div>
                <div class="col-3">
                    <div class="p-2 border rounded bg-body-tertiary h-100 d-flex flex-column justify-content-center">
                        <h4 id="total_credit" class="h5 mb-1">{{ number_format($total_credit,2) }}</h4>
                        <small class="text-success text-uppercase fw-bold">Credit</small>
                    </div>
                </div>
                <div class="col-3">
                    <div class="p-2 border rounded bg-body-tertiary h-100 d-flex flex-column justify-content-center">
                        <h4 id="total_debit" class="h5 mb-1">{{ number_format($total_debit,2) }}</h4>
                        <small class="text-danger text-uppercase fw-bold">Debit</small>
                    </div>
                </div>
                <div class="col-3">
                    <div class="p-2 border rounded bg-body-tertiary h-100 d-flex flex-column justify-content-center">
                        <h4 id="total_balance" class="h5 mb-1">{{ number_format($total_amount,2) }}</h4>
                        <small class="text-primary text-uppercase fw-bold">Balance</small>
                    </div>
                </div>
            </div>    

            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">Status</th>
                            <th class="text-center">Tag</th>
                            <th>Particular</th>
                            <th class="text-center">Date</th>
                            <th class="text-center">Quantity</th>
                            <th class="text-center">Unit Amount</th>
                            <th class="text-center text-success">(+) Credit</th>
                            <th class="text-center text-danger">(-) Debit</th>
                            <th class="text-center">Bal.</th>
                        </tr>
                    </thead>
                    <tbody id="list">
                    </tbody>
                </table>
            </div>

            <div class="text-center mt-3 pt-3 border-top">
                <button class="btn btn-secondary" id="showMoreBtn">Show More</button>
            </div>
        </div>
    </div>

    <script type="module">
        controls.onApproveClick = ()=>{
            
            $ui.confirm('Approve this Ledger?').then(action=>{

                if(!action.isConfirmed){
                    return false;
                }

                $ui.blockUI();

                $_POST('/api/review/ledger/approve',{
                    id: '{{$ledger->id}}'
                }).then(reply=>{
                    $ui.unblockUI();

                    if(reply.status <= 0){
                        return $ui.showError(reply);
                    }

                    $reload();
                });
            });

            
        }

        controls.onApproveDeleteClick = ()=>{

            $ui.confirm('You want to delete this Ledger and all of its contents?').then(action=>{

                if(!action.isConfirmed){
                    return false;
                }

                $ui.blockUI();

                $_POST('/api/review/ledger/delete/approve',{
                    id: '{{$ledger->id}}'
                }).then(reply=>{
                    $ui.unblockUI();

                        if(reply.status <= 0){
                            return $ui.showError(reply);
                        }

                        $url('/review/ledgers');
                    });
                });
            }

            controls.onRejectDeleteClick  = ()=>{


                $ui.blockUI();

                $_POST('/api/review/ledger/delete/reject',{
                    id: '{{$ledger->id}}'
                }).then(reply=>{
                    $ui.unblockUI();

                    if(reply.status <= 0){
                        return $ui.showError(reply);
                    }

                    $reload();
                });

            }

            controls.onRejectClick = ()=>{

            $ui.blockUI();

            $ui.confirm('Reject this Ledger Account?').then(action=>{

                if(!action.isConfirmed){
                    return false;
                }

                $_POST('/api/review/ledger/reject',{
                    id: '{{$ledger->id}}'
                }).then(reply=>{
                    $ui.unblockUI();

                    if(reply.status <= 0){
                        return $ui.showError(reply);
                    }

                    $reload();
                });
            });
        }

        controls.onRejectClick = ()=>{
            
            $ui.blockUI();

            $ui.confirm('Reject this Ledger?').then(action=>{

                if(!action.isConfirmed){
                    return false;
                }

                $_POST('/api/review/ledger/reject',{
                    id: '{{$ledger->id}}'
                }).then(reply=>{
                    $ui.unblockUI();

                    if(reply.status <= 0){
                        return $ui.showError(reply);
                    }

                    $reload();
                });
            });
        }
        
        controls.onCancelClick = ()=>{
            $url('/review/ledgers');
        }

    </script>

    <script type="module">
        import {Template, $util, $el} from '/adarna.js';

        const t = new Template();

        let page            = 1;
        let order           = 'DESC';
        let orderBy         = 'id';
        let current_running_balance = 0;
        
        function reinitalize(){
            page       = 1;
            order      = 'DESC';
            orderBy    = 'id';
            current_running_balance = 0;
            $el.clear(list);
            
            total_entries.innerText     = '';
            total_credit.innerText      = '';
            total_debit.innerText       = '';
            total_balance.innerText     = '';
        }

        function renderRows(data){
            
            data.map(item=>{

                let row = t.tr({class:'cursor-pointer'},()=>{

                    t.td({class:'text-center'},item.status);
                    t.td({class:'text-center'},item.tag);
                    t.td((el) => {
                        const lines = (item.particular || '').split('\n');
                        lines.forEach((line, idx) => {
                            if (idx > 0) el.appendChild(document.createElement('br'));
                            el.appendChild(document.createTextNode(line));
                        });
                    });
                    t.td({class:'text-center'},item.date);
                    t.td({class:'text-center'},''+item.quantity);
                    t.td({class:'text-center'},$numberFormat(item.unit_amount,2));
                    
                    let creditVal = 0;
                    let debitVal  = 0;
                    
                    if(item.type == 'CRED'){
                        creditVal = item.unit_amount * item.quantity;
                    }else{
                        debitVal  = item.unit_amount * item.quantity;
                    }

                    let credit = $numberFormat(creditVal,2);
                    let debit  = $numberFormat(debitVal,2);
                    let bal    = $numberFormat(current_running_balance, 2);

                    if (item.status === 'APRV') {
                        current_running_balance = current_running_balance - creditVal + debitVal;
                    }

                    t.td({class:'text-center text-success fw-bold'},credit);
                    t.td({class:'text-center text-danger fw-bold'},debit);
                    t.td({class:'text-center fw-bold'},bal);

                });

                row.onclick = (e)=>{
                    const url = '/ledger/entry/'+item.id;
                    if (e && (e.ctrlKey || e.metaKey)) {
                        window.open(url, '_blank');
                    } else {
                        $url(url);
                    }
                }

                $el.append(row).to(list);
                
            });

        }

        function showData(){


            $_GET('/api/ledger/{{$ledger->id}}/entries',{
                query: '',
                page: page,
                order: order,
                status:'APRV',
                order_by: orderBy,
                limit: 10
            }).then(reply=>{

                if(!reply || reply.status <= 0 || !reply.data){
                    if(reply && reply.status <= 0 && window.$ui && typeof window.$ui.showError === 'function'){
                        $ui.showError(reply);
                    }
                    showMoreBtn.classList.add('d-none');
                    return false;
                };

                const data = reply.data || {};

                if(page === 1){
                    current_running_balance = data.total_balance !== undefined ? parseFloat(data.total_balance) : ((parseFloat(data.total_credit) || 0) - (parseFloat(data.total_debit) || 0));
                }

                page++;

                const rows = (reply.data && Array.isArray(reply.data.rows)) ? reply.data.rows : [];

                if(rows.length){
                    renderRows(rows); 
                }else{
                    showMoreBtn.classList.add('d-none');
                }
                
                total_entries.innerText     = $numberFormat(data.total_entries !== undefined ? data.total_entries : 0, 0);
                total_credit.innerText      = $numberFormat(data.total_credit || 0, 2);
                total_debit.innerText       = $numberFormat(data.total_debit || 0, 2);
                total_balance.innerText     = $numberFormat(data.total_balance !== undefined ? data.total_balance : ((data.total_credit || 0) - (data.total_debit || 0)), 2);
            }).catch(err=>{
                console.error('Failed to load ledger entries:', err);
                showMoreBtn.classList.add('d-none');
            });
        }
    
        showMoreBtn.onclick = ()=>{
            showData();
        }

        reinitalize();
        showData();
    </script>
</x-app-layout>
