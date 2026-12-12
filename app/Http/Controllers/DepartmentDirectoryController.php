<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\View\View;

class DepartmentDirectoryController extends Controller
{
    public function index(): View
    {
        return view('departments.index', [
            'departments' => Department::query()
                ->with(['head' => fn (BelongsTo $query) => $query
                    ->where('role', 'employee')
                    ->where('is_active', true)
                    ->select('id', 'name', 'job_title', 'department_id')])
                ->withCount(['employees as employees_count' => fn (Builder $query) => $query->where('role', 'employee')->where('is_active', true)])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function show(Department $department): View
    {
        $department->load([
            'head',
            'employees' => fn (HasMany $query) => $query
                ->where('role', 'employee')
                ->where('is_active', true)
                ->with('manager:id,name,job_title')
                ->orderBy('name'),
        ]);

        return view('departments.show', compact('department'));
    }
}
