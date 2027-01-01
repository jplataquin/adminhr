<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DivisionController extends Controller
{
    public function index()
    {
        $divisions = Division::with('supervisor')->paginate(15);
        return view('admin.divisions.index', compact('divisions'));
    }

    public function create()
    {
        $employees = Employee::orderBy('firstname')->orderBy('lastname')->get();
        return view('admin.divisions.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'supervisor_employee_id' => 'nullable|exists:employees,id',
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('divisions')->whereNull('deleted_at'),
            ],
        ]);

        Division::create([
            'name' => $request->name,
            'code' => strtoupper($request->code),
            'supervisor_employee_id' => $request->supervisor_employee_id ?: null,
        ]);

        return redirect()->route('admin.divisions.index')->with('success', 'Division created successfully.');
    }

    public function edit(Division $division)
    {
        $employees = Employee::orderBy('firstname')->orderBy('lastname')->get();
        return view('admin.divisions.edit', compact('division', 'employees'));
    }

    public function update(Request $request, Division $division)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'supervisor_employee_id' => 'nullable|exists:employees,id',
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('divisions')->ignore($division->id)->whereNull('deleted_at'),
            ],
        ]);

        $division->update([
            'name' => $request->name,
            'code' => strtoupper($request->code),
            'supervisor_employee_id' => $request->supervisor_employee_id ?: null,
        ]);

        return redirect()->route('admin.divisions.index')->with('success', 'Division updated successfully.');
    }

    public function destroy(Division $division)
    {
        $division->delete();

        return redirect()->route('admin.divisions.index')->with('success', 'Division deleted successfully.');
    }
}
