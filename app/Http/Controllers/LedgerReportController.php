<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LedgerReportController extends Controller
{
    /**
     * Display the reporting dashboard for the ledger module.
     */
    public function index()
    {
        return view('ledger.reports.index');
    }
}
