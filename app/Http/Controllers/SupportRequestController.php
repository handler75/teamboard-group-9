<?php

namespace App\Http\Controllers;

use App\Models\SupportRequest;
use App\Models\SupportRequestComment;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportRequestController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(SupportRequest::STATUSES)],
        ]);
        $baseQuery = SupportRequest::query();

        if (! $request->user()->can('manage-support')) {
            $baseQuery->whereBelongsTo($request->user(), 'requester');
        }

        $statusTotals = (clone $baseQuery)
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $statusCounts = collect(SupportRequest::STATUSES)
            ->mapWithKeys(fn (string $status): array => [$status => (int) ($statusTotals[$status] ?? 0)]);

        $requests = (clone $baseQuery)
            ->with(['requester', 'assignee'])
            ->when(
                filled($filters['status'] ?? null),
                fn ($query) => $query->where('status', $filters['status']),
            )
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('support-requests.index', [
            'requests' => $requests,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function create(): View
    {
        return view('support-requests.create', ['categories' => SupportRequest::CATEGORIES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'in:'.implode(',', SupportRequest::CATEGORIES)],
            'priority' => ['required', 'in:low,normal,high,urgent'],
        ]);

        $supportRequest = SupportRequest::create([
            ...$validated,
            'requester_id' => $request->user()->id,
            'status' => 'open',
        ]);
        $this->activityRecorder->record('support_request.created', $supportRequest, "Submitted support request {$supportRequest->subject}.");

        return redirect()->route('support-requests.show', $supportRequest)->with('status', 'Your request was submitted.');
    }

    public function show(Request $request, SupportRequest $supportRequest): View
    {
        abort_unless(
            $request->user()->can('manage-support') || $supportRequest->requester_id === $request->user()->id,
            404,
        );

        return view('support-requests.show', [
            'supportRequest' => $supportRequest->load(['requester', 'assignee', 'comments.author']),
            'supportAgents' => User::employees()
                ->where('is_active', true)
                ->whereHas('department', fn ($query) => $query->where('name', 'Information Technology'))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function comment(Request $request, SupportRequest $supportRequest): RedirectResponse
    {
        abort_unless(
            $request->user()->can('manage-support') || $supportRequest->requester_id === $request->user()->id,
            404,
        );

        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        SupportRequestComment::create([
            'support_request_id' => $supportRequest->id,
            'author_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);
        $this->activityRecorder->record(
            'support_request.commented',
            $supportRequest,
            "{$request->user()->name} commented on support request {$supportRequest->subject}.",
        );

        return back()->with('status', 'Your comment was added.');
    }
}
