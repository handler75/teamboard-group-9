<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function create(): View
    {
        return view('admin.events.create', ['event' => null, 'categories' => Event::CATEGORIES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = Event::create([
            ...$this->validateEvent($request),
            'created_by_id' => $request->user()->id,
        ]);
        $this->activityRecorder->record('event.created', $event, "Created event {$event->title}.");

        return redirect()->route('events.show', $event)->with('status', 'The event was created.');
    }

    public function edit(Event $event): View
    {
        return view('admin.events.edit', ['event' => $event, 'categories' => Event::CATEGORIES]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->update($this->validateEvent($request));
        $this->activityRecorder->record('event.updated', $event, "Updated event {$event->title}.");

        return redirect()->route('events.show', $event)->with('status', 'The event was updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->activityRecorder->record('event.deleted', $event, "Deleted event {$event->title}.");
        $event->delete();

        return redirect()->route('events.index')->with('status', 'The event was deleted.');
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['required', Rule::in(Event::CATEGORIES)],
            'location' => ['nullable', 'string', 'max:180'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);
    }
}
