<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/test', function(){
    return view('/test');
});

Route::middleware('auth')->group(function () {


    Route::get('/generate-qrcode', [App\Http\Controllers\QrCodeController::class, 'generate']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Alerts
    Route::middleware('permission:alerts.create')->group(function () {
        Route::get('/alerts/upload', [App\Http\Controllers\AlertController::class, 'showUploadForm'])->name('alerts.upload');
        Route::get('/alerts/create', [App\Http\Controllers\AlertController::class, 'create'])->name('alerts.create');
        Route::post('/alerts', [App\Http\Controllers\AlertController::class, 'store'])->name('alerts.store');
        Route::post('/alerts/bulk-store', [App\Http\Controllers\AlertController::class, 'bulkStore'])->name('alerts.bulk-store');
    });

    Route::middleware('permission:alerts.view')->group(function () {
        Route::get('/alerts', [App\Http\Controllers\AlertController::class, 'index'])->name('alerts.index');
        Route::get('/alerts/sample', [App\Http\Controllers\AlertController::class, 'downloadSample'])->name('alerts.sample');
        Route::post('/alerts/preview', [App\Http\Controllers\AlertController::class, 'previewUpload'])->name('alerts.preview');
    });

    Route::middleware('permission:alerts.update')->group(function () {
        Route::get('/alerts/{alert}/edit', [App\Http\Controllers\AlertController::class, 'edit'])->name('alerts.edit');
        Route::put('/alerts/{alert}', [App\Http\Controllers\AlertController::class, 'update'])->name('alerts.update');
        Route::post('/alerts/{alert}/renew', [App\Http\Controllers\AlertController::class, 'renew'])->name('alerts.renew');
    });

    Route::middleware('permission:alerts.delete')->group(function () {
        Route::delete('/alerts/{alert}', [App\Http\Controllers\AlertController::class, 'destroy'])->name('alerts.destroy');
    });

    //Employee
    Route::middleware('permission:employees.create')->group(function () {
        Route::get('/employee/create', [App\Http\Controllers\EmployeeController::class, 'create'])->name('employees.create');
    });

    Route::middleware('permission:employees.view')->group(function () {
        Route::get('/employee/{id}', [App\Http\Controllers\EmployeeController::class, 'display'])->name('employees.display');
        Route::get('/employee/{employeeId}/payslip/{payslipId}', [App\Http\Controllers\EmployeeController::class, 'payslip'])->name('employee.payslip');
        Route::get('/employee/{employeeId}/payslip/{payslipId}/print', [App\Http\Controllers\EmployeeController::class, 'printPayslip'])->name('employee.payslip.print');
        Route::get('/employee/payslip/{payslipId}', [App\Http\Controllers\EmployeeController::class, 'payslipDirect'])->name('employee.payslip.direct');
        Route::get('/employee/template_id/{id}', [App\Http\Controllers\EmployeeController::class, 'employee_template_id'])->name('employees.template_id');
        Route::get('/employees', [App\Http\Controllers\EmployeeController::class, 'list'])->name('employees');
        Route::get('/employees/print', [App\Http\Controllers\EmployeeController::class, 'print'])->name('employees.print');
        Route::get('/employees/export/csv', [App\Http\Controllers\EmployeeController::class, 'export_csv'])->name('employees.export_csv');
        Route::get('/employees/bulk-update', [App\Http\Controllers\EmployeeController::class, 'bulk_update_view'])->name('employees.bulk-update');
    });

    Route::middleware('permission:employees.update')->group(function () {
        Route::post('/employees/bulk-update/commit', [App\Http\Controllers\EmployeeController::class, 'commit_bulk_update'])->name('employees.bulk-update.commit');
    });

    Route::middleware('permission:employees.delete')->group(function () {
        Route::delete('/employee/{id}', [App\Http\Controllers\EmployeeController::class, 'destroy'])->name('employees.destroy');
    });

    // Payroll
    Route::get('/payroll', [App\Http\Controllers\PayrollController::class, 'list'])->name('payroll');
    Route::get('/payroll/{id}', [App\Http\Controllers\PayrollController::class, 'display'])->name('payroll.display');
    Route::delete('/payroll/{id}', [App\Http\Controllers\PayrollController::class, 'destroy'])->name('payroll.destroy');
    Route::get('/payroll/{id}/print', [App\Http\Controllers\PayrollController::class, 'print'])->name('payroll.print');
    Route::get('/payroll/{id}/payslips/print', [App\Http\Controllers\PayrollController::class, 'printAllPayslips'])->name('payroll.payslips.print');

    // Organization Chart
    Route::get('/organization-chart', [App\Http\Controllers\OrgChartController::class, 'index'])->name('org-chart');
    Route::get('/api/organization-chart/data', [App\Http\Controllers\OrgChartController::class, 'data'])->name('org-chart.data');
    Route::get('/org-chart', fn () => redirect()->route('org-chart'));


    Route::get('/employee/id_template/{type}', function($type){

        $path = base_path('resources/img/pbi_2025_id_template_'.$type.'.png');

        if(!file_exists($path)){
            return 'Not Found';
        }

        $file = File::get( $path );



        $response = Response::make($file, 200);
        $response->header("Content-Type", 'image/png');

        return $response;
    });

    //Ledger Account
    Route::middleware('permission:ledger.create')->group(function () {
        Route::get('/ledger/account/create', [App\Http\Controllers\LedgerAccountController::class, 'create'])->name('ledger.account.create');
        Route::get('/bulk-ledger-entry/create', [App\Http\Controllers\BulkLedgerEntryController::class, 'create'])->name('bulk-ledger-entry.create');
        Route::post('/bulk-ledger-entry/create', [App\Http\Controllers\BulkLedgerEntryController::class, '_create']);
    });

    Route::middleware('permission:ledger.view')->group(function () {
        Route::get('/ledger/accounts', [App\Http\Controllers\LedgerAccountController::class, 'list'])->name('ledger');
        Route::get('/ledger/account/{id}/logs', [App\Http\Controllers\LedgerAccountController::class, 'logs'])->name('ledger.account.logs');
        Route::get('/ledger/account/{id}', [App\Http\Controllers\LedgerAccountController::class, 'display'])->name('ledger.account.display');

        //Ledger
        Route::get('/ledger/reports/periodic-movement/print', [App\Http\Controllers\LedgerReportController::class, 'printPeriodicMovement'])->name('ledger.reports.periodic-movement.print');
        Route::get('/ledger/reports/periodic-movement/generate', [App\Http\Controllers\LedgerReportController::class, 'generatePeriodicMovement'])->name('ledger.reports.periodic-movement.generate');
        Route::get('/ledger/reports/periodic-movement', [App\Http\Controllers\LedgerReportController::class, 'periodicMovement'])->name('ledger.reports.periodic-movement');
        Route::get('/ledger/reports', [App\Http\Controllers\LedgerReportController::class, 'index'])->name('ledger.reports');
        Route::get('/ledgers/search', [App\Http\Controllers\LedgerController::class, 'search'])->name('ledgers.search');
        Route::get('/ledger/{id}/logs', [App\Http\Controllers\LedgerController::class, 'logs'])->name('ledger.logs');
        Route::get('/ledger/{id}', [App\Http\Controllers\LedgerController::class, 'display'])->name('ledger.display');
        Route::get('/ledger/print/{id}',[App\Http\Controllers\LedgerController::class, 'print'])->name('ledger.print');

        //Ledger Entry
        Route::get('/ledger/entry/{id}', [App\Http\Controllers\LedgerEntryController::class, 'display'])->name('ledger.entry.display');

        //Bulk Ledger Entry
        Route::get('/bulk-ledger-entries', [App\Http\Controllers\BulkLedgerEntryController::class, 'list'])->name('bulk-ledger-entry.list');
        Route::get('/bulk-ledger-entry/{id}', [App\Http\Controllers\BulkLedgerEntryController::class, 'display'])->name('bulk-ledger-entry.display');
    });


    /****** REVIEW *****/
    Route::get('/review', function () {
        return view('review.dashboard', [
            'pendingLedgerAccounts' => \App\Models\LedgerAccount::whereIn('status', ['PEND', 'RDEL'])->count(),
            'pendingLedgers' => \App\Models\Ledger::whereIn('status', ['PEND', 'RDEL'])->count(),
            'pendingLedgerEntries' => \App\Models\LedgerEntry::whereIn('status', ['PEND', 'RDEL'])->count(),
            'pendingBulkLedgerEntries' => \App\Models\BulkLedgerEntry::where('status', 'PEND')->count(),
            'pendingEmployeeCompensations' => \App\Models\EmployeeCompensation::where('status', \App\Models\EmployeeCompensation::STATUS_PENDING)->count(),
            'pendingEmployeeDeductions' => \App\Models\EmployeeDeduction::where('status', \App\Models\EmployeeDeduction::STATUS_PENDING)->count(),
            'pendingPayrolls' => \App\Models\PayrollRecord::where('status', \App\Models\PayrollRecord::STATUS_PENDING)->count(),
        ]);
    })->middleware('permission:ledger.review|employees.review|alerts.review|payroll.review')->name('review');

    Route::prefix('/review')->group(function () {

        Route::middleware('permission:ledger.review')->group(function () {
            Route::get('/ledger/account/{id}', [App\Http\Controllers\Review\LedgerAccountController::class, 'display'])->name('review.ledger.account.display');
            Route::get('/ledger/accounts', [App\Http\Controllers\Review\LedgerAccountController::class, 'list'])->name('review.ledger.accounts');

            //Ledger Entries
            Route::get('/ledger/entry/{id}', [App\Http\Controllers\Review\LedgerEntryController::class, 'display'])->name('review.ledger.entry.display');
            Route::get('/ledger/entries', [App\Http\Controllers\Review\LedgerEntryController::class, 'list'])->name('review.ledger.entries');

            //Ledgers
            Route::get('/ledgers', [App\Http\Controllers\Review\LedgerController::class, 'list'])->name('review.ledgers');
            Route::get('/ledger/{id}', [App\Http\Controllers\Review\LedgerController::class, 'display'])->name('review.ledger.display');

            //Bulk Ledger Entries
            Route::get('/bulk-ledger-entries', [App\Http\Controllers\Review\BulkLedgerEntryController::class, 'list'])->name('review.bulk-ledger-entries');
            Route::get('/bulk-ledger-entry/{id}', [App\Http\Controllers\Review\BulkLedgerEntryController::class, 'display'])->name('review.bulk-ledger-entry');
        });

        //Employee Compensations & Deductions & Leaves
        Route::middleware('permission:employees.review')->group(function () {
            Route::get('/employee-compensations', [App\Http\Controllers\Review\EmployeeCompensationController::class, 'list'])->name('review.employee-compensations');
            Route::get('/employee-compensation/{id}', [App\Http\Controllers\Review\EmployeeCompensationController::class, 'display'])->name('review.employee-compensation');
            Route::get('/employee-deductions', [App\Http\Controllers\Review\EmployeeDeductionController::class, 'list'])->name('review.employee-deductions');
            Route::get('/employee-deduction/{id}', [App\Http\Controllers\Review\EmployeeDeductionController::class, 'display'])->name('review.employee-deduction');
            Route::get('/leave-requests', [App\Http\Controllers\Review\LeaveRequestController::class, 'list'])->name('review.leave-requests');
            Route::get('/leave-request/{id}', [App\Http\Controllers\Review\LeaveRequestController::class, 'display'])->name('review.leave-request');
        });

        //Payroll Review
        Route::middleware('permission:payroll.review')->group(function () {
            Route::get('/payrolls', [App\Http\Controllers\Review\PayrollController::class, 'list'])->name('review.payrolls');
            Route::get('/payroll/{id}', [App\Http\Controllers\Review\PayrollController::class, 'display'])->name('review.payroll.display');
        });
    });
});


Route::get('/public/employee/{id}', [App\Http\Controllers\EmployeeController::class, 'public_display']);

Route::get('/miran', function () {
    return view('miran');
});

Route::get('/miran.jpg', function () {
    $path = base_path('resources/img/miran.jpg');
    if (!file_exists($path)) {
        abort(404);
    }
    $file = File::get($path);
    $response = Response::make($file, 200);
    $response->header("Content-Type", 'image/jpeg');
    return $response;
});

Route::get('/prize_miran.jpg', function () {
    $path = base_path('resources/img/prize_miran.jpg');
    if (!file_exists($path)) {
        abort(404);
    }
    $file = File::get($path);
    $response = Response::make($file, 200);
    $response->header("Content-Type", 'image/jpeg');
    return $response;
});

Route::get('/employee/photo/{photo}', function($photo){

    $path = \Illuminate\Support\Facades\Storage::disk('public')->path('employee/photos/'.$photo);

    if(!file_exists($path)){
        return 'asdasd';
    }

    $file = File::get( $path );

 

    $response = Response::make($file, 200);
    $response->header("Content-Type", 'image/jpeg');

    return $response;
});


Route::get('technologia.js', function(){

    $response = Response::make(File::get(base_path('resources/js/technologia.js')), 200);
    $response->header("Content-Type", 'text/javascript');

    return $response;
});

Route::get('qrcode.min.js', function(){

    $response = Response::make(File::get(base_path('resources/js/qrcode.min.js')), 200);
    $response->header("Content-Type", 'text/javascript');

    return $response;
});


Route::get('/js/controllers/{file}.js', function($file){

    $response = Response::make(File::get(base_path('resources/js/controllers/'.$file.'.js')), 200);
    $response->header("Content-Type", 'text/javascript');

    return $response;
});


Route::get('/js/view/{name}/{path}', function($name,$path){

    $response = Response::make(File::get(base_path('resources/views/'.$name.'/js/'.$path.'.js')), 200);
    $response->header("Content-Type", 'text/javascript');

    return $response;
})->where('path', '.+');


Route::get('test.js', function(){

    $response = Response::make(File::get(base_path('resources/js/test.js')), 200);
    $response->header("Content-Type", 'text/javascript');

    return $response;
});


Route::get('jszip.min.js', function(){

    $response = Response::make(File::get(base_path('node_modules/jszip/dist/jszip.min.js')), 200);
    $response->header("Content-Type", 'text/javascript');

    return $response;
});


Route::get('adarna.js', function(){

    $response = Response::make(File::get(base_path('node_modules/adarna/build/adarna.js')), 200);
    $response->header("Content-Type", 'text/javascript');

    return $response;
});



Route::get('adarna.js.map', function(){

    $response = Response::make(File::get(base_path('node_modules/adarna/build/adarna.min.js.map')), 200);
    $response->header("Content-Type", 'text/javascript');

    return $response;
});



Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/id-generator', [App\Http\Controllers\Admin\IdGeneratorController::class, 'index'])->name('id-generator');
    Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/users', [App\Http\Controllers\Admin\UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}/roles', [App\Http\Controllers\Admin\UserController::class, 'updateRoles'])->name('users.update-roles');
    Route::post('/users/{user}/reset-password', [App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::resource('/roles', App\Http\Controllers\Admin\RoleController::class)->except(['show', 'create', 'edit']);
    Route::get('/master-data', [App\Http\Controllers\Admin\MasterDataController::class, 'index'])->name('master-data');
    Route::resource('/master-data/alert-document-types', App\Http\Controllers\Admin\AlertDocumentTypeController::class)->except(['show']);
    Route::resource('/master-data/divisions', App\Http\Controllers\Admin\DivisionController::class)->except(['show']);
    Route::resource('/master-data/departments', App\Http\Controllers\Admin\DepartmentController::class)->except(['show']);
    Route::resource('/master-data/positions', App\Http\Controllers\Admin\PositionController::class)->except(['show']);
    Route::resource('/master-data/ledger-types', App\Http\Controllers\Admin\LedgerTypeController::class)->except(['show']);
    Route::resource('/master-data/account-type-categories', App\Http\Controllers\Admin\AccountTypeCategoryController::class)->except(['show']);
    Route::post('/master-data/deduction-types/test-formula', [App\Http\Controllers\Admin\DeductionTypeController::class, 'testFormula'])->name('deduction-types.test-formula');
    Route::resource('/master-data/deduction-types', App\Http\Controllers\Admin\DeductionTypeController::class)->except(['show']);
    Route::resource('/system-registry', App\Http\Controllers\Admin\SystemRegistryController::class)->except(['show']);
    Route::resource('/tokens', App\Http\Controllers\Admin\TokenController::class)->only(['index', 'create', 'store', 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Employee Portal & Supervisor Portal Routes
|--------------------------------------------------------------------------
*/

// Guest Portal Routes
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/login', [App\Http\Controllers\Portal\Auth\MagicLinkController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [App\Http\Controllers\Portal\Auth\MagicLinkController::class, 'sendMagicLink'])->name('login.send');
    Route::post('/login/pin', [App\Http\Controllers\Portal\Auth\MagicLinkController::class, 'loginWithPin'])->name('login.pin');
    Route::get('/verify/{id}/{hash}', [App\Http\Controllers\Portal\Auth\MagicLinkController::class, 'verify'])->name('verify');
});

// Authenticated Employee Portal Routes
Route::middleware('auth:employee')->group(function () {
    Route::post('/portal/logout', [App\Http\Controllers\Portal\Auth\MagicLinkController::class, 'logout'])->name('portal.logout');
    Route::get('/portal/dashboard', [App\Http\Controllers\Portal\DashboardController::class, 'index'])->name('portal.dashboard');
    Route::get('/portal/payslip/{id}', [App\Http\Controllers\Portal\PayslipController::class, 'show'])->name('portal.payslip.show');
    Route::get('/portal/payslip/{id}/print', [App\Http\Controllers\Portal\PayslipController::class, 'print'])->name('portal.payslip.print');

    // Employee Leave Management
    Route::prefix('portal/leave')->name('portal.leave.')->group(function () {
        Route::get('/', [App\Http\Controllers\Portal\LeaveRequestController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Portal\LeaveRequestController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Portal\LeaveRequestController::class, 'store'])->name('store');
        Route::get('/{id}', [App\Http\Controllers\Portal\LeaveRequestController::class, 'show'])->name('show');
    });

    // Dedicated Supervisor Routes
    Route::middleware('is_supervisor')->prefix('supervisor')->name('supervisor.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Supervisor\DashboardController::class, 'index'])->name('dashboard');
        
        // Supervisor Leave Management
        Route::prefix('leave')->name('leave.')->group(function () {
            Route::get('/', [App\Http\Controllers\Supervisor\LeaveRequestController::class, 'index'])->name('index');
            Route::get('/{id}', [App\Http\Controllers\Supervisor\LeaveRequestController::class, 'show'])->name('show');
            Route::post('/{id}/approve', [App\Http\Controllers\Supervisor\LeaveRequestController::class, 'approve'])->name('approve');
            Route::post('/{id}/reject', [App\Http\Controllers\Supervisor\LeaveRequestController::class, 'reject'])->name('reject');
            Route::post('/{id}/actualize', [App\Http\Controllers\Supervisor\LeaveRequestController::class, 'actualize'])->name('actualize');
        });
    });
});

require __DIR__.'/auth.php';
