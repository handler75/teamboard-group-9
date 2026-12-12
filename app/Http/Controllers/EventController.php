<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRsvp;
use App\Notifications\InternalUpdate;
use App\Services\ActivityRecorder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'view' => ['nullable', Rule::in(['list', 'calendar'])],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $viewMode = $filters['view'] ?? 'list';
        $month = Carbon::createFromFormat('!Y-m', $filters['month'] ?? now()->format('Y-m'));
        $makeEventQuery = fn () => Event::query()
            ->with('creator:id,name')
            ->with(['rsvps' => fn (HasMany $query) => $query->where('user_id', $request->user()->id)])
            ->withCount(['rsvps as attendees_count' => fn (Builder $query) => $query
                ->where('status', EventRsvp::STATUS_ATTENDING)
                ->whereHas('user', fn (Builder $userQuery) => $userQuery
                    ->employees()
                    ->where('is_active', true))]);

        if ($viewMode === 'calendar') {
            $calendarStart = $month->copy()->startOfWeek(Carbon::MONDAY);
            $calendarEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
            $calendarEvents = $makeEventQuery()
                ->where('starts_at', '<=', $calendarEnd->copy()->endOfDay())
                ->where('ends_at', '>=', $calendarStart->copy()->startOfDay())
                ->orderBy('starts_at')
                ->get();
            $calendarDays = collect();
            $day = $calendarStart->copy();

            while ($day->lte($calendarEnd)) {
                $dayStart = $day->copy()->startOfDay();
                $dayEnd = $day->copy()->endOfDay();
                $calendarDays->push([
                    'date' => $day->copy(),
                    'isCurrentMonth' => $day->month === $month->month && $day->year === $month->year,
                    'events' => $calendarEvents
                        ->filter(fn (Event $event): bool => $event->starts_at->lte($dayEnd) && $event->ends_at->gte($dayStart))
                        ->values(),
                ]);
                $day->addDay();
            }

            return view('events.index', [
                'viewMode' => $viewMode,
                'month' => $month,
                'calendarDays' => $calendarDays,
                'events' => collect(),
                'previousMonth' => $month->copy()->subMonth()->format('Y-m'),
                'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
            ]);
        }

        return view('events.index', [
            'viewMode' => $viewMode,
            'month' => $month,
            'calendarDays' => collect(),
            'events' => $makeEventQuery()->upcoming()->orderBy('starts_at')->paginate(10)->withQueryString(),
            'previousMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        $event->load('creator:id,name');
        $event->loadCount(['rsvps as attendees_count' => fn (Builder $query) => $query
            ->where('status', EventRsvp::STATUS_ATTENDING)
            ->whereHas('user', fn (Builder $userQuery) => $userQuery
                ->employees()
                ->where('is_active', true))]);

        return view('events.show', [
            'event' => $event,
            'rsvp' => $event->rsvps()->whereBelongsTo($request->user())->first(),
        ]);
    }

    public function rsvp(Request $request, Event $event): RedirectResponse
    {
        abort_unless($request->user()->isEmployee(), 403);
        abort_unless($event->ends_at->isFuture(), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in([EventRsvp::STATUS_ATTENDING, EventRsvp::STATUS_NOT_ATTENDING])],
        ]);

        $rsvp = $event->rsvps()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['status' => $validated['status'], 'responded_at' => now()],
        );
        $this->activityRecorder->record(
            'event.rsvp_updated',
            $rsvp,
            "{$request->user()->name} responded to {$event->title}.",
        );
        $event->creator?->notify(new InternalUpdate(
            'Event RSVP updated',
            $request->user()->name.' updated their response for '.$event->title.'.',
            route('events.show', $event, false),
            ['event_id' => $event->id],
        ));

        $message = $validated['status'] === EventRsvp::STATUS_ATTENDING
            ? 'Your attendance has been registered.'
            : 'Your RSVP has been updated.';

        return back()->with('status', $message);
    }
}
