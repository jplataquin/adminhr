<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $supervisor = Auth::guard('employee')->user();
        $subordinates = $supervisor->subordinates()->get();

        return view('supervisor.dashboard', [
            'supervisor' => $supervisor,
            'subordinates' => $subordinates,
        ]);
    }
}
