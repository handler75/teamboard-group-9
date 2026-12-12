<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportRequest;
use App\Models\User;
use App\Notifications\InternalUpdate;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupportRequestController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function update(Request $request, SupportRequest $supportRequest): RedirectResponse
    {
        $previousAssigneeId = $supportRequest->assigned_to_id;
        $previousStatus = $supportRequest->status;

        $validated = $request->validate([
            'assigned_to_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_EMPLOYEE)->where('is_active', true),
            ],
            'status' => ['required', Rule::in(SupportRequest::STATUSES)],
            'priority' => ['required', Rule::in(SupportRequest::PRIORITIES)],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ]);

        if (filled($validated['assigned_to_id'] ?? null)) {
            $isSupportAgent = User::query()
                ->whereKey($validated['assigned_to_id'])
                ->whereHas('department', fn ($query) => $query->where('name', 'Information Technology'))
                ->exists();

            if (! $isSupportAgent) {
                throw ValidationException::withMessages([
                    'assigned_to_id' => 'Assign this request to an active Information Technology employee.',
                ]);
            }
        }

        if (in_array($validated['status'], ['resolved', 'closed'], true) && blank($validated['resolution'] ?? null)) {
            throw ValidationException::withMessages([
                'resolution' => 'Add a resolution summary before closing this request.',
            ]);
        }

        $supportRequest->update($validated);
        $this->activityRecorder->record(
            'support_request.updated',
            $supportRequest,
            "Updated support request {$supportRequest->subject} to {$supportRequest->status}.",
        );
        if ($supportRequest->assigned_to_id !== null && $supportRequest->assigned_to_id !== $previousAssigneeId) {
            User::find($supportRequest->assigned_to_id)?->notify(new InternalUpdate(
                'Support request assigned to you',
                $supportRequest->subject,
                route('support-requests.show', $supportRequest, false),
                ['support_request_id' => $supportRequest->id],
            ));
        }

        if ($supportRequest->status !== $previousStatus) {
            $supportRequest->requester->notify(new InternalUpdate(
                'Support request status updated',
                $supportRequest->subject.' is now '.str_replace('_', ' ', $supportRequest->status).'.',
                route('support-requests.show', $supportRequest, false),
                ['support_request_id' => $supportRequest->id],
            ));
        }

        return back()->with('status', 'The support request was updated.');
    }
}
