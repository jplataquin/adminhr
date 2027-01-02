<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use App\Mcp\Servers\AdminHrServer;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');



Route::middleware('auth:sanctum')->group(function () {

    // Model Context Protocol (MCP) Server
    Mcp::web('/mcp', AdminHrServer::class);

    Route::post('/upload',[App\Http\Controllers\FileUploadController::class, 'upload']);

    //Payroll
    Route::post('/payroll/create', [App\Http\Controllers\PayrollController::class, '_create']);
    Route::post('/payroll/{id}/update-filters', [App\Http\Controllers\PayrollController::class, 'updateFilters']);
    Route::post('/payroll/{id}/generate-entries', [App\Http\Controllers\PayrollController::class, 'generateEntries']);
    Route::post('/payroll/{id}/exclude-employee/{employee_id}', [App\Http\Controllers\PayrollController::class, 'excludeEmployee']);
    Route::post('/payroll/{id}/include-employee/{employee_id}', [App\Http\Controllers\PayrollController::class, 'includeEmployee']);
    Route::post('/payroll/delete', [App\Http\Controllers\PayrollController::class, '_delete']);
    Route::delete('/payroll/{id}', [App\Http\Controllers\PayrollController::class, 'destroy']);

    //Employees
    Route::middleware('permission:employees.create')->group(function () {
        Route::post('/employee/create', [App\Http\Controllers\EmployeeController::class, '_create']);
        Route::post('/employee/compensation/create', [App\Http\Controllers\EmployeeCompensationController::class, '_create']);
        Route::post('/employee/deduction/create', [App\Http\Controllers\EmployeeDeductionController::class, '_create']);
    });

    Route::middleware('permission:employees.update')->group(function () {
        Route::post('/employee/update', [App\Http\Controllers\EmployeeController::class, '_update']);
        Route::post('/employee/compensation/update', [App\Http\Controllers\EmployeeCompensationController::class, '_update']);
        Route::post('/employee/deduction/update', [App\Http\Controllers\EmployeeDeductionController::class, '_update']);
    });

    Route::middleware('permission:employees.delete')->group(function () {
        Route::post('/employee/delete', [App\Http\Controllers\EmployeeController::class, '_delete']);
        Route::delete('/employee/{id}', [App\Http\Controllers\EmployeeController::class, 'destroy']);
        Route::post('/employee/deduction/delete', [App\Http\Controllers\EmployeeDeductionController::class, '_delete']);
    });

    Route::middleware('permission:employees.view')->group(function () {
        Route::get('/employees',[App\Http\Controllers\EmployeeController::class, '_list']);
        Route::get('/employee/{employee}/deductions', [App\Http\Controllers\EmployeeDeductionController::class, '_list']);
    });
 
    //Ledger Account & Ledger & Ledger Entry & Bulk Ledger Entry
    Route::middleware('permission:ledger.create')->group(function () {
        Route::post('/ledger/account/create', [App\Http\Controllers\LedgerAccountController::class, '_create']);
        Route::post('/ledger/{id}/create', [App\Http\Controllers\LedgerController::class, '_create']);
        Route::post('/ledger/{ledger_id}/entry/add',[App\Http\Controllers\LedgerEntryController::class, '_create']);
        Route::get('/bulk-ledger-entry/create', [App\Http\Controllers\BulkLedgerEntryController::class, '_create_form']);
        Route::post('/bulk-ledger-entry/create', [App\Http\Controllers\BulkLedgerEntryController::class, '_create']);
    });

    Route::middleware('permission:ledger.update')->group(function () {
        Route::post('/ledger/account/update/{id}',[App\Http\Controllers\LedgerAccountController::class, '_update']);
        Route::post('/ledger/update/{id}',[App\Http\Controllers\LedgerController::class, '_update']);
        Route::post('/ledger/entry/update/{id}',[App\Http\Controllers\LedgerEntryController::class, '_update']);
    });

    Route::middleware('permission:ledger.request_delete')->group(function () {
        Route::post('/ledger/account/revert',[App\Http\Controllers\LedgerAccountController::class, '_revert']);
        Route::post('/ledger/account/request/delete',[App\Http\Controllers\LedgerAccountController::class, '_request_delete']);
        Route::post('/ledger/revert',[App\Http\Controllers\LedgerController::class, '_revert']);
        Route::post('/ledger/entry/request/delete',[App\Http\Controllers\LedgerEntryController::class, '_request_delete']);
    });

    Route::middleware('permission:ledger.delete')->group(function () {
        Route::post('/ledger/account/delete',[App\Http\Controllers\LedgerAccountController::class, '_delete']);
        Route::post('/ledger/delete',[App\Http\Controllers\LedgerController::class, '_delete']);
        Route::post('/ledger/entry/delete',[App\Http\Controllers\LedgerEntryController::class, '_delete']);
    });

    Route::middleware('permission:ledger.view')->group(function () {
        Route::get('/ledger/accounts',[App\Http\Controllers\LedgerAccountController::class, '_list']);
        Route::get('/ledgers',[App\Http\Controllers\LedgerController::class, '_list']);
        Route::get('/ledger/{ledger_id}/entries',[App\Http\Controllers\LedgerEntryController::class, '_list']);
        Route::get('/bulk-ledger-entries', [App\Http\Controllers\BulkLedgerEntryController::class, '_list']);
    });

    /****** REVIEW *****/
    Route::prefix('review')->group(function () {
        
        Route::middleware('permission:ledger.review')->group(function () {
            //Ledger Account
            Route::get('/ledger/accounts', [App\Http\Controllers\Review\LedgerAccountController::class, '_list']);
            Route::post('/ledger/account/approve', [App\Http\Controllers\Review\LedgerAccountController::class, '_approve']);
            Route::post('/ledger/account/reject',[App\Http\Controllers\Review\LedgerAccountController::class, '_reject']);
            Route::post('/ledger/account/revert',[App\Http\Controllers\Review\LedgerAccountController::class, '_revert']);
            Route::post('/ledger/account/delete/approve',[App\Http\Controllers\Review\LedgerAccountController::class, '_approve_request_delete']);
            Route::post('/ledger/account/delete/reject',[App\Http\Controllers\Review\LedgerAccountController::class, '_reject_request_delete']);
       
            //Ledger
            Route::get('/ledgers', [App\Http\Controllers\Review\LedgerController::class, '_list']);
            Route::post('/ledger/approve', [App\Http\Controllers\Review\LedgerController::class, '_approve']);
            Route::post('/ledger/reject',[App\Http\Controllers\Review\LedgerController::class, '_reject']);
            Route::post('/ledger/account/revert',[App\Http\Controllers\Review\LedgerController::class, '_revert']);
            Route::post('/ledger/account/delete/approve',[App\Http\Controllers\Review\LedgerController::class, '_approve_request_delete']);
            Route::post('/ledger/account/delete/reject',[App\Http\Controllers\Review\LedgerController::class, '_reject_request_delete']);

            //Ledger Entries
            Route::get('/ledger/entries', [App\Http\Controllers\Review\LedgerEntryController::class, '_list']);
            Route::post('/ledger/entry/approve', [App\Http\Controllers\Review\LedgerEntryController::class, '_approve']);
            Route::post('/ledger/entry/reject',[App\Http\Controllers\Review\LedgerEntryController::class, '_reject']);     
            Route::post('/ledger/entry/delete/approve',[App\Http\Controllers\Review\LedgerEntryController::class, '_approve_request_delete']);
            Route::post('/ledger/entry/delete/reject',[App\Http\Controllers\Review\LedgerEntryController::class, '_reject_request_delete']);

            //Bulk Ledger Entries
            Route::get('/bulk-ledger-entries', [App\Http\Controllers\Review\BulkLedgerEntryController::class, '_list']);
            Route::post('/bulk-ledger-entry/approve', [App\Http\Controllers\Review\BulkLedgerEntryController::class, '_approve']);
            Route::post('/bulk-ledger-entry/reject', [App\Http\Controllers\Review\BulkLedgerEntryController::class, '_reject']);
        });

        //Employee Compensations & Deductions & Leaves
        Route::middleware('permission:employees.review')->group(function () {
            Route::get('/employee-compensations', [App\Http\Controllers\Review\EmployeeCompensationController::class, '_list']);
            Route::post('/employee-compensation/approve', [App\Http\Controllers\Review\EmployeeCompensationController::class, '_approve']);
            Route::post('/employee-compensation/reject', [App\Http\Controllers\Review\EmployeeCompensationController::class, '_reject']);
            Route::get('/employee-deductions', [App\Http\Controllers\Review\EmployeeDeductionController::class, '_list']);
            Route::post('/employee-deduction/approve', [App\Http\Controllers\Review\EmployeeDeductionController::class, '_approve']);
            Route::post('/employee-deduction/reject', [App\Http\Controllers\Review\EmployeeDeductionController::class, '_reject']);
            
            // Leave Requests
            Route::get('/leave-requests', [App\Http\Controllers\Review\LeaveRequestController::class, '_list']);
            Route::post('/leave-request/approve', [App\Http\Controllers\Review\LeaveRequestController::class, '_approve']);
            Route::post('/leave-request/reject', [App\Http\Controllers\Review\LeaveRequestController::class, '_reject']);
            Route::post('/leave-request/actualize', [App\Http\Controllers\Review\LeaveRequestController::class, '_actualize']);
        });

        //Payroll Review
        Route::middleware('permission:payroll.review')->group(function () {
            Route::get('/payrolls', [App\Http\Controllers\Review\PayrollController::class, '_list']);
            Route::post('/payroll/approve', [App\Http\Controllers\Review\PayrollController::class, '_approve']);
            Route::post('/payroll/reject', [App\Http\Controllers\Review\PayrollController::class, '_reject']);
            Route::post('/payroll/revert', [App\Http\Controllers\Review\PayrollController::class, '_revert']);
        });
    });
});
