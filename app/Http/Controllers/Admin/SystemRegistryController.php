<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemRegistry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SystemRegistryController extends Controller
{
    public function index()
    {
        $registries = SystemRegistry::orderBy('key', 'asc')->paginate(15);
        return view('admin.system_registry.index', compact('registries'));
    }

    public function create()
    {
        return view('admin.system_registry.create');
    }

    public function store(Request $request)
    {
        $formattedKey = SystemRegistry::formatKey($request->input('key', ''));
        $request->merge(['key' => $formattedKey]);

        $request->validate([
            'key' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Z0-9_]+$/',
                Rule::unique('system_registries', 'key'),
            ],
            'value' => [
                'nullable',
                'string',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->type === 'json' && !empty($value)) {
                        json_decode($value);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $fail('The ' . $attribute . ' must be a valid JSON string.');
                        }
                    }
                },
            ],
            'type' => ['required', 'string', 'in:string,integer,float,boolean,json'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'key.regex' => 'The key must be in ALL_CAPS_SNAKE_CASE format (letters, numbers, and underscores only).',
        ]);

        SystemRegistry::create([
            'key' => $formattedKey,
            'value' => $request->value,
            'type' => $request->type,
            'description' => $request->description,
        ]);

        return redirect()->route('admin.system-registry.index')->with('success', 'System Registry setting created successfully.');
    }

    public function edit(SystemRegistry $systemRegistry)
    {
        return view('admin.system_registry.edit', compact('systemRegistry'));
    }

    public function update(Request $request, SystemRegistry $systemRegistry)
    {
        $request->validate([
            'value' => [
                'nullable',
                'string',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->type === 'json' && !empty($value)) {
                        json_decode($value);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $fail('The ' . $attribute . ' must be a valid JSON string.');
                        }
                    }
                },
            ],
            'type' => ['required', 'string', 'in:string,integer,float,boolean,json'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $systemRegistry->update([
            'value' => $request->value,
            'type' => $request->type,
            'description' => $request->description,
        ]);

        return redirect()->route('admin.system-registry.index')->with('success', 'System Registry setting updated successfully.');
    }

    public function destroy(SystemRegistry $systemRegistry)
    {
        if ($systemRegistry->isDefault()) {
            return redirect()->route('admin.system-registry.index')->with('error', 'Default system registry settings cannot be deleted.');
        }

        $systemRegistry->delete();

        return redirect()->route('admin.system-registry.index')->with('success', 'System Registry setting deleted successfully.');
    }
}
