<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PollController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function create(): View
    {
        return view('admin.polls.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:3000'],
            'options' => ['required', 'array', 'min:2', 'max:8'],
            'options.*' => ['required', 'string', 'max:180', 'distinct'],
            'ends_at' => ['nullable', 'date', 'after:now'],
            'is_anonymous' => ['sometimes', 'boolean'],
        ]);

        $poll = DB::transaction(function () use ($validated, $request): Poll {
            $poll = Poll::create([
                'created_by_id' => $request->user()->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'is_published' => true,
                'is_anonymous' => $request->boolean('is_anonymous'),
                'ends_at' => $validated['ends_at'] ?? null,
            ]);

            foreach (array_values($validated['options']) as $position => $label) {
                $poll->options()->create(['label' => $label, 'position' => $position]);
            }

            return $poll;
        });

        $this->activityRecorder->record('poll.published', $poll, "Published poll: {$poll->title}.");

        return redirect()->route('polls.show', $poll)->with('status', 'The poll was published.');
    }
}
