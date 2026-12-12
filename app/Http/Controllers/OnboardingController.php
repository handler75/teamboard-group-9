<?php

namespace App\Http\Controllers;

use App\Models\OnboardingCase;
use App\Models\OnboardingTask;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function index(Request $request): View
    {
        return view('onboarding.index', [
            'cases' => OnboardingCase::query()
                ->where('employee_id', $request->user()->id)
                ->with(['tasks.assignee', 'creator'])
                ->latest()
                ->get(),
            'assignedTasks' => OnboardingTask::query()
                ->where('assigned_to_id', $request->user()->id)
                ->with('onboardingCase.employee')
                ->latest()
                ->get(),
        ]);
    }

    public function updateTask(Request $request, OnboardingTask $task): RedirectResponse
    {
        abort_unless(
            $task->assigned_to_id === $request->user()->id || $request->user()->can('manage-onboarding'),
            404,
        );

        $validated = $request->validate([
            'status' => ['required', 'in:pending,completed'],
        ]);

        DB::transaction(function () use ($task, $validated): void {
            $task->update([
                'status' => $validated['status'],
                'completed_at' => $validated['status'] === 'completed' ? now() : null,
            ]);

            $case = $task->onboardingCase;
            $case->update([
                'status' => $case->tasks()->where('status', '!=', 'completed')->exists() ? 'in_progress' : 'completed',
            ]);
        });
        $this->activityRecorder->record(
            'onboarding.task_updated',
            $task,
            "{$request->user()->name} marked checklist task {$task->title} as {$validated['status']}.",
        );

        return back()->with('status', 'Checklist task status was updated.');
    }
}
