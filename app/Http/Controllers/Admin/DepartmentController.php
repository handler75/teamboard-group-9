<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function create(): View
    {
        return view('admin.departments.create', [
            'department' => null,
            'employees' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $department = Department::create($this->validateDepartment($request));
        if ($department->head) {
            $department->head->syncRoleSlugs(array_values(array_unique([
                ...$department->head->roles()->pluck('slug')->all(),
                User::ROLE_DEPARTMENT_MANAGER,
                User::ROLE_EMPLOYEE,
            ])));
        }
        $this->activityRecorder->record('department.created', $department, "Created department {$department->name}.");

        return redirect()->route('departments.show', $department)->with('status', 'The department was created.');
    }

    public function edit(Department $department): View
    {
        return view('admin.departments.edit', [
            'department' => $department,
            'employees' => User::employees()
                ->where('is_active', true)
                ->where('department_id', $department->id)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $previousHeadId = $department->head_user_id;
        $department->update($this->validateDepartment($request, $department));
        if ($previousHeadId !== $department->head_user_id) {
            if ($previousHeadId !== null) {
                $previousHead = User::find($previousHeadId);
                $isStillDepartmentHead = Department::query()
                    ->where('head_user_id', $previousHeadId)
                    ->where('id', '!=', $department->id)
                    ->exists();
                if ($previousHead && ! $isStillDepartmentHead) {
                    $managerRoleId = $previousHead->roles()
                        ->where('slug', User::ROLE_DEPARTMENT_MANAGER)
                        ->value('roles.id');
                    if ($managerRoleId !== null) {
                        $previousHead->roles()->detach($managerRoleId);
                    }
                }
            }

            if ($department->head) {
                $department->head->syncRoleSlugs(array_values(array_unique([
                    ...$department->head->roles()->pluck('slug')->all(),
                    User::ROLE_DEPARTMENT_MANAGER,
                    User::ROLE_EMPLOYEE,
                ])));
            }
        }
        $this->activityRecorder->record('department.updated', $department, "Updated department {$department->name}.");

        return redirect()->route('departments.show', $department)->with('status', 'The department was updated.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->employees()->exists()) {
            throw ValidationException::withMessages([
                'department' => 'This department still has assigned employees. Move or reassign them before deleting it.',
            ]);
        }

        $this->activityRecorder->record('department.deleted', $department, "Deleted department {$department->name}.");
        $department->delete();

        return redirect()->route('departments.index')->with('status', 'The department was deleted.');
    }

    private function validateDepartment(Request $request, ?Department $department = null): array
    {
        $headUserRule = $department
            ? Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('role', User::ROLE_EMPLOYEE)
                ->where('is_active', true)
                ->where('department_id', $department->id))
            : 'prohibited';

        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($department)],
            'description' => ['nullable', 'string', 'max:1000'],
            'head_user_id' => ['nullable', 'integer', $headUserRule],
        ]);
    }
}
