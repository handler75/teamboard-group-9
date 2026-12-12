<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PollController extends Controller
{
    public function index(Request $request): View
    {
        return view('polls.index', [
            'polls' => Poll::query()
                ->where('is_published', true)
                ->with('creator')
                ->withCount('votes')
                ->latest()
                ->paginate(12),
        ]);
    }

    public function show(Request $request, Poll $poll): View
    {
        abort_unless($poll->is_published || $request->user()->can('manage-polls'), 404);

        $poll->load(['creator', 'options' => fn ($query) => $query->withCount('votes')]);
        $poll->loadCount('votes');
        $userVote = $poll->votes()->whereBelongsTo($request->user())->first();
        $resultsVisible = $request->user()->can('manage-polls')
            || $userVote !== null
            || ($poll->ends_at !== null && $poll->ends_at->isPast());

        return view('polls.show', compact('poll', 'userVote', 'resultsVisible'));
    }

    public function vote(Request $request, Poll $poll): RedirectResponse
    {
        abort_unless($poll->is_published && ($poll->ends_at === null || $poll->ends_at->isFuture()), 404);

        $validated = $request->validate([
            'poll_option_id' => ['required', 'integer'],
        ]);
        $option = $poll->options()->whereKey($validated['poll_option_id'])->first();

        if (! $option) {
            throw ValidationException::withMessages([
                'poll_option_id' => 'Choose an option from this poll.',
            ]);
        }

        if ($poll->votes()->whereBelongsTo($request->user())->exists()) {
            throw ValidationException::withMessages([
                'poll_option_id' => 'You have already voted in this poll.',
            ]);
        }

        DB::transaction(fn () => PollVote::create([
            'poll_id' => $poll->id,
            'poll_option_id' => $option->id,
            'user_id' => $request->user()->id,
        ]));

        return redirect()->route('polls.show', $poll)->with('status', 'Your vote was recorded.');
    }
}
