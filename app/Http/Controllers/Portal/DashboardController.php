<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $employee = Auth::guard('employee')->user();

        return view('portal.dashboard', [
            'employee' => $employee,
            'isSupervisor' => $employee->isSupervisor(),
        ]);
    }
}
