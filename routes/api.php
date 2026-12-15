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

    //Employees
    Route::post('/employee/create', [App\Http\Controllers\EmployeeController::class, '_create']);
    Route::post('/employee/update', [App\Http\Controllers\EmployeeController::class, '_update']);
    Route::post('/employee/delete', [App\Http\Controllers\EmployeeController::class, '_delete']);
    Route::delete('/employee/{id}', [App\Http\Controllers\EmployeeController::class, 'destroy']);
    Route::get('/employees',[App\Http\Controllers\EmployeeController::class, '_list']);
    Route::post('/employee/compensation/create', [App\Http\Controllers\EmployeeCompensationController::class, '_create']);
 
    //Ledger Account
    Route::post('/ledger/account/create', [App\Http\Controllers\LedgerAccountController::class, '_create']);
    Route::post('/ledger/account/update/{id}',[App\Http\Controllers\LedgerAccountController::class, '_update']);
    Route::post('/ledger/account/delete',[App\Http\Controllers\LedgerAccountController::class, '_delete']);
    Route::post('/ledger/account/revert',[App\Http\Controllers\LedgerAccountController::class, '_revert']);
    Route::post('/ledger/account/request/delete',[App\Http\Controllers\LedgerAccountController::class, '_request_delete']);
    Route::get('/ledger/accounts',[App\Http\Controllers\LedgerAccountController::class, '_list']);

    //Ledger
    Route::post('/ledger/{id}/create', [App\Http\Controllers\LedgerController::class, '_create']);
    Route::post('/ledger/update/{id}',[App\Http\Controllers\LedgerController::class, '_update']);
    Route::post('/ledger/delete',[App\Http\Controllers\LedgerController::class, '_delete']);
    Route::post('/ledger/revert',[App\Http\Controllers\LedgerController::class, '_revert']);
    Route::get('/ledgers',[App\Http\Controllers\LedgerController::class, '_list']);
    
    //Ledger Entry
    Route::post('/ledger/{ledger_id}/entry/add',[App\Http\Controllers\LedgerEntryController::class, '_create']);
    Route::post('/ledger/entry/update/{id}',[App\Http\Controllers\LedgerEntryController::class, '_update']);
    Route::post('/ledger/entry/delete',[App\Http\Controllers\LedgerEntryController::class, '_delete']);
    Route::get('/ledger/{ledger_id}/entries',[App\Http\Controllers\LedgerEntryController::class, '_list']);
    Route::post('/ledger/entry/request/delete',[App\Http\Controllers\LedgerEntryController::class, '_request_delete']);

    //Bulk Ledger Entry
    Route::get('/bulk-ledger-entries', [App\Http\Controllers\BulkLedgerEntryController::class, '_list']);
    Route::get('/bulk-ledger-entry/create', [App\Http\Controllers\BulkLedgerEntryController::class, '_create_form']);
    Route::post('/bulk-ledger-entry/create', [App\Http\Controllers\BulkLedgerEntryController::class, '_create']);

    /****** REVIEW *****/
    Route::prefix('review')->group(function () {
        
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

        //Employee Compensations
        Route::get('/employee-compensations', [App\Http\Controllers\Review\EmployeeCompensationController::class, '_list']);
        Route::post('/employee-compensation/approve', [App\Http\Controllers\Review\EmployeeCompensationController::class, '_approve']);
        Route::post('/employee-compensation/reject', [App\Http\Controllers\Review\EmployeeCompensationController::class, '_reject']);
    });
});