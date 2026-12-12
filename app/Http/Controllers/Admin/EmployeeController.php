<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function create(): View
    {
        return view('admin.employees.create', [
            'employee' => null,
            'departments' => Department::query()->orderBy('name')->get(),
            'reportingEmployees' => User::employees()->where('is_active', true)->with('department')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEmployee($request);
        $photo = $validated['photo'] ?? null;
        unset($validated['photo']);

        $validated['role'] = User::ROLE_EMPLOYEE;
        $validated['photo_path'] = $photo?->store('profile-photos', 'private');
        $employee = User::create($validated);
        $employee->syncRoleSlugs([User::ROLE_EMPLOYEE]);
        $this->activityRecorder->record('employee.created', $employee, "Added employee {$employee->name}.");

        return redirect()->route('employees.show', $employee)->with('status', 'The employee was added.');
    }

    public function edit(User $employee): View
    {
        abort_unless($employee->isEmployee(), 404);

        return view('admin.employees.edit', [
            'employee' => $employee->load('department'),
            'departments' => Department::query()->orderBy('name')->get(),
            'reportingEmployees' => User::employees()
                ->where('is_active', true)
                ->with('department')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->isEmployee(), 404);

        $validated = $this->validateEmployee($request, $employee);
        $photo = $validated['photo'] ?? null;
        unset($validated['photo'], $validated['password']);
        $validated['is_active'] = $request->boolean('is_active');

        if ($employee->departmentsLed()->exists()
            && ($validated['department_id'] != $employee->department_id || ! $validated['is_active'])) {
            throw ValidationException::withMessages([
                'department_id' => 'Assign a new department head before moving or deactivating this employee.',
            ]);
        }

        if (filled($validated['reports_to_id'] ?? null)) {
            $manager = User::findOrFail($validated['reports_to_id']);

            if (! $employee->canReportTo($manager)) {
                throw ValidationException::withMessages([
                    'reports_to_id' => 'This reporting change would create a circular reporting relationship.',
                ]);
            }
        }

        $oldPhotoPath = $employee->photo_path;
        if ($photo) {
            $validated['photo_path'] = $photo->store('profile-photos', 'private');
        }

        $employee->update($validated);

        if ($photo && $oldPhotoPath) {
            Storage::disk('private')->delete($oldPhotoPath);
        }

        $this->activityRecorder->record('employee.updated', $employee, "Updated employee {$employee->name}.");

        return redirect()->route('employees.show', $employee)->with('status', 'The employee details were updated.');
    }

    public function toggleStatus(User $employee): RedirectResponse
    {
        abort_unless($employee->isEmployee(), 404);

        if ($employee->is_active && $employee->departmentsLed()->exists()) {
            throw ValidationException::withMessages([
                'is_active' => 'Assign a new department head before deactivating this employee.',
            ]);
        }

        $employee->update(['is_active' => ! $employee->is_active]);
        $state = $employee->is_active ? 'reactivated' : 'deactivated';

        $this->activityRecorder->record(
            'employee.status_changed',
            $employee,
            ucfirst($state)." employee {$employee->name}.",
        );

        return back()->with('status', "The employee was {$state}.");
    }

    private function validateEmployee(Request $request, ?User $employee = null): array
    {
        $managerRule = filled($request->input('department_id'))
            ? Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('role', User::ROLE_EMPLOYEE)
                ->where('is_active', true)
                ->where('department_id', $request->input('department_id')))
            : 'prohibited';

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'reports_to_id' => ['nullable', 'integer', $managerRule],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'joined_at' => ['nullable', 'date'],
            'is_active' => ['required', 'boolean'],
            'password' => [$employee ? 'nullable' : 'required', 'string', 'min:12', 'confirmed'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
