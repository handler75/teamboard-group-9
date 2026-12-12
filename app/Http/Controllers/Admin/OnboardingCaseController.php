<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OnboardingCase;
use App\Models\User;
use App\Notifications\InternalUpdate;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnboardingCaseController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function index(): View
    {
        return view('admin.onboarding.index', [
            'cases' => OnboardingCase::query()
                ->with(['employee.department', 'creator'])
                ->withCount(['tasks', 'tasks as completed_tasks_count' => fn ($query) => $query->where('status', 'completed')])
                ->latest()
                ->paginate(12),
        ]);
    }

    public function create(): View
    {
        return view('admin.onboarding.create', [
            'employees' => User::employees()->where('is_active', true)->with('department')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_EMPLOYEE)->where('is_active', true)],
            'type' => ['required', 'in:onboarding,offboarding'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'tasks' => ['required', 'array', 'min:1', 'max:20'],
            'tasks.*.title' => ['required', 'string', 'max:180'],
            'tasks.*.assigned_to_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'tasks.*.due_date' => ['nullable', 'date'],
        ]);

        $case = DB::transaction(function () use ($validated, $request): OnboardingCase {
            $case = OnboardingCase::create([
                'employee_id' => $validated['employee_id'],
                'created_by_id' => $request->user()->id,
                'type' => $validated['type'],
                'status' => 'in_progress',
                'due_date' => $validated['due_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['tasks'] as $task) {
                $case->tasks()->create([
                    'assigned_to_id' => $task['assigned_to_id'] ?? $validated['employee_id'],
                    'title' => $task['title'],
                    'status' => 'pending',
                    'due_date' => $task['due_date'] ?? $validated['due_date'] ?? null,
                ]);
            }

            return $case;
        });

        $this->activityRecorder->record('onboarding.created', $case, "Created an {$case->type} checklist for {$case->employee->name}.");
        $case->load('tasks.assignee');

        foreach ($case->tasks as $task) {
            $task->assignee?->notify(new InternalUpdate(
                'Checklist task assigned',
                $task->title.' is part of your '.$case->type.' checklist.',
                route('onboarding.index', absolute: false),
                ['onboarding_case_id' => $case->id, 'task_id' => $task->id],
            ));
        }

        return redirect()->route('admin.onboarding-cases.show', $case)->with('status', 'The checklist was created.');
    }

    public function show(OnboardingCase $onboardingCase): View
    {
        return view('admin.onboarding.show', [
            'case' => $onboardingCase->load(['employee.department', 'creator', 'tasks.assignee']),
            'employees' => User::employees()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
