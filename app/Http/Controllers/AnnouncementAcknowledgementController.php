<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnnouncementAcknowledgementController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function store(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($request->user()->isEmployee(), 403);
        abort_unless($announcement->requires_acknowledgement, 404);
        abort_unless(
            Announcement::published()->whereKey($announcement->getKey())->exists(),
            404,
        );

        $acknowledgement = $announcement->acknowledgements()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['acknowledged_at' => now()],
        );

        if ($acknowledgement->wasRecentlyCreated) {
            $this->activityRecorder->record(
                'announcement.acknowledged',
                $announcement,
                "{$request->user()->name} acknowledged: {$announcement->title}.",
            );
        }

        return back()->with('status', 'Your acknowledgement has been recorded.');
    }
}
