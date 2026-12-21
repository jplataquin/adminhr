<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Division;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PositionController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $divisionId = $request->input('division_id', '');
        $departmentId = $request->input('department_id', '');

        $query = Position::with(['division', 'department.division']);

        if ($search !== '') {
            $toSqlPattern = function ($str) {
                $pattern = str_replace(['*', '?'], ['%', '_'], $str);
                if (!str_starts_with($pattern, '%')) {
                    $pattern = '%' . $pattern;
                }
                if (!str_ends_with($pattern, '%')) {
                    $pattern = $pattern . '%';
                }
                return preg_replace('/%+/', '%', $pattern);
            };

            $fullPattern = $toSqlPattern($search);
            $terms = array_filter(preg_split('/\s+/', $search));
            $hasStandaloneSingleCharWildcard = (bool) preg_match('/(^|\s)[?_](\s|$)/', $search);

            $query->where(function ($q) use ($search, $fullPattern, $terms, $hasStandaloneSingleCharWildcard, $toSqlPattern) {
                // 1. Full pattern search across title and code
                $q->where(function ($sub) use ($fullPattern) {
                    $sub->where('name', 'LIKE', $fullPattern)
                        ->orWhere('code', 'LIKE', $fullPattern);
                });

                // If multiple terms and not constrained by a standalone single-char wildcard, support wildcard keyword search
                if (count($terms) > 1 && !$hasStandaloneSingleCharWildcard) {
                    // Sequence matching with spaces replaced by wildcards
                    $sequencePattern = $toSqlPattern(str_replace(' ', '*', $search));
                    $q->orWhere(function ($sub) use ($sequencePattern) {
                        $sub->where('name', 'LIKE', $sequencePattern)
                            ->orWhere('code', 'LIKE', $sequencePattern);
                    });

                    // Multi-keyword matching where each keyword supports wildcards (* and ?) and can match in any order
                    $q->orWhere(function ($sub) use ($terms, $toSqlPattern) {
                        foreach ($terms as $term) {
                            $termPattern = $toSqlPattern($term);
                            $sub->where(function ($termQ) use ($termPattern) {
                                $termQ->where('name', 'LIKE', $termPattern)
                                      ->orWhere('code', 'LIKE', $termPattern);
                            });
                        }
                    });
                }
            });
        }

        if ($divisionId !== '') {
            $query->where(function ($q) use ($divisionId) {
                $q->where('division_id', $divisionId)
                  ->orWhereHas('department', function ($sub) use ($divisionId) {
                      $sub->withTrashed()->where('division_id', $divisionId);
                  });
            });
        }

        if ($departmentId !== '') {
            $query->where('department_id', $departmentId);
        }

        $positions = $query->orderBy('name', 'ASC')->paginate(15)->withQueryString();

        $divisions = Division::with(['departments' => function ($q) {
            $q->orderBy('name', 'ASC');
        }])->orderBy('name', 'ASC')->get();

        return view('admin.positions.index', compact(
            'positions',
            'divisions',
            'search',
            'divisionId',
            'departmentId'
        ));
    }

    public function create()
    {
        $divisions = Division::with(['departments' => function ($q) {
            $q->orderBy('name', 'ASC');
        }])->orderBy('name', 'ASC')->get();
        return view('admin.positions.create', compact('divisions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'division_id'   => 'required|exists:divisions,id',
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where(function ($query) use ($request) {
                    if ($request->division_id) {
                        $query->where('division_id', $request->division_id);
                    }
                }),
            ],
            'name'          => 'required|string|max:255',
        ]);

        $baseCode = strtoupper(str_replace(' ', '_', preg_replace('/[^A-Za-z0-9 ]/', '', $request->name)));
        $baseCode = substr($baseCode, 0, 100);
        $code = $baseCode . '_' . strtoupper(bin2hex(random_bytes(4)));

        Position::create([
            'division_id'   => $request->division_id,
            'department_id' => $request->department_id ?: null,
            'name'          => $request->name,
            'code'          => $code,
        ]);

        return redirect()->route('admin.positions.index')->with('success', 'Position created successfully.');
    }

    public function edit(Position $position)
    {
        $divisions = Division::with(['departments' => function ($q) {
            $q->orderBy('name', 'ASC');
        }])->orderBy('name', 'ASC')->get();
        return view('admin.positions.edit', compact('position', 'divisions'));
    }

    public function update(Request $request, Position $position)
    {
        $request->validate([
            'division_id'   => 'required|exists:divisions,id',
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where(function ($query) use ($request) {
                    if ($request->division_id) {
                        $query->where('division_id', $request->division_id);
                    }
                }),
            ],
            'name'          => 'required|string|max:255',
        ]);

        $position->update([
            'division_id'   => $request->division_id,
            'department_id' => $request->department_id ?: null,
            'name'          => $request->name,
        ]);

        return redirect()->route('admin.positions.index')->with('success', 'Position updated successfully.');
    }

    public function destroy(Position $position)
    {
        $position->delete();

        return redirect()->route('admin.positions.index')->with('success', 'Position deleted successfully.');
    }
}
