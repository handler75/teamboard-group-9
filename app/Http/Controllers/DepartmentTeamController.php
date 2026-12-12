<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentTeamController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function show(Department $department): View
    {
        abort_unless(auth()->user()->canManageDepartment($department), 403);

        return view('departments.team', [
            'department' => $department->load([
                'employees' => fn ($query) => $query
                    ->where('is_active', true)
                    ->with('manager')
                    ->orderBy('name'),
            ]),
            'teamActivity' => ActivityLog::query()
                ->whereIn('user_id', $department->employees()->select('users.id'))
                ->with('user')
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function update(Request $request, Department $department, User $employee): RedirectResponse
    {
        abort_unless($request->user()->canManageDepartment($department), 403);
        abort_unless($employee->isEmployee() && $employee->department_id === $department->id, 404);

        $validated = $request->validate([
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'reports_to_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', User::ROLE_EMPLOYEE)
                    ->where('is_active', true)
                    ->where('department_id', $department->id)),
            ],
        ]);

        if (filled($validated['reports_to_id'] ?? null)) {
            $manager = User::findOrFail($validated['reports_to_id']);

            if (! $employee->canReportTo($manager)) {
                throw ValidationException::withMessages([
                    'reports_to_id' => 'This reporting change would create a circular reporting relationship.',
                ]);
            }
        }

        $employee->update($validated);
        $this->activityRecorder->record('employee.team_updated', $employee, "Updated team information for {$employee->name}.");

        return redirect()->route('departments.team', $department)->with('status', 'Team information was updated.');
    }
}
