<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'job_title' => ['nullable', 'string', 'max:120'],
        ]);

        $employees = User::employees()
            ->where('is_active', true)
            ->with('department')
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters) {
                $search = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filters['search']).'%';
                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', $search)->orWhere('email', 'like', $search);
                });
            })
            ->when(filled($filters['department'] ?? null), fn (Builder $query) => $query->where('department_id', $filters['department']))
            ->when(filled($filters['job_title'] ?? null), fn (Builder $query) => $query->where('job_title', $filters['job_title']))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::query()->orderBy('name')->get(),
            'jobTitles' => User::employees()->where('is_active', true)->whereNotNull('job_title')->distinct()->orderBy('job_title')->pluck('job_title'),
            'recentEmployees' => User::employees()->where('is_active', true)->with('department')->orderByDesc('joined_at')->limit(4)->get(),
        ]);
    }

    public function show(Request $request, User $employee): View
    {
        abort_unless($employee->isEmployee(), 404);
        abort_unless($employee->is_active || $request->user()->can('manage-employees'), 404);

        return view('employees.show', [
            'employee' => $employee->load([
                'department',
                'manager',
                'directReports' => fn (HasMany $query) => $query
                    ->employees()
                    ->where('is_active', true)
                    ->orderBy('name'),
            ]),
        ]);
    }
}
