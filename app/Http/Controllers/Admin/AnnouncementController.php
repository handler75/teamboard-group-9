<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function create(): View
    {
        return view('admin.announcements.create', [
            'announcement' => null,
            'categories' => Announcement::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);
        $this->normalisePublicationDate($validated);
        $validated['author_id'] = $request->user()->id;
        $validated['is_pinned'] = $request->boolean('is_pinned');
        $validated['requires_acknowledgement'] = $request->boolean('requires_acknowledgement');

        $announcement = Announcement::create($validated);
        $this->publishIfVisible($announcement, false);

        return redirect()->route('announcements.show', $announcement)->with('status', 'The announcement was created.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.edit', [
            'announcement' => $announcement,
            'categories' => Announcement::CATEGORIES,
        ]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $wasVisible = $this->isVisible($announcement);
        $validated = $this->validateAnnouncement($request);
        $this->normalisePublicationDate($validated);
        $validated['is_pinned'] = $request->boolean('is_pinned');
        $validated['requires_acknowledgement'] = $request->boolean('requires_acknowledgement');

        $announcement->update($validated);
        $this->publishIfVisible($announcement, $wasVisible);

        return redirect()->route('announcements.show', $announcement)->with('status', 'The announcement was updated.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->activityRecorder->record('announcement.deleted', $announcement, "Deleted announcement: {$announcement->title}.");
        $announcement->delete();

        return redirect()->route('announcements.index')->with('status', 'The announcement was deleted.');
    }

    private function validateAnnouncement(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'content' => ['required', 'string', 'max:30000'],
            'category' => ['required', Rule::in(Announcement::CATEGORIES)],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date', 'before_or_equal:now'],
            'expires_at' => ['nullable', 'date'],
            'is_pinned' => ['sometimes', 'boolean'],
            'requires_acknowledgement' => ['sometimes', 'boolean'],
        ]);

        return $validated;
    }

    private function normalisePublicationDate(array &$validated): void
    {
        if ($validated['status'] === 'published' && blank($validated['published_at'] ?? null)) {
            $validated['published_at'] = now();
        }

        if (filled($validated['expires_at'] ?? null)
            && filled($validated['published_at'] ?? null)
            && Carbon::parse($validated['expires_at'])->lessThanOrEqualTo(Carbon::parse($validated['published_at']))) {
            throw ValidationException::withMessages([
                'expires_at' => 'The expiry date must be later than the publication date.',
            ]);
        }
    }

    private function isVisible(Announcement $announcement): bool
    {
        return $announcement->status === 'published'
            && $announcement->published_at?->isPast()
            && (! $announcement->expires_at || $announcement->expires_at->isFuture());
    }

    private function publishIfVisible(Announcement $announcement, bool $wasVisible): void
    {
        if (! $this->isVisible($announcement) || $wasVisible) {
            return;
        }

        $this->activityRecorder->record(
            'announcement.published',
            $announcement,
            "Published announcement: {$announcement->title}.",
        );

        User::employees()
            ->where('is_active', true)
            ->orderBy('id')
            ->chunkById(100, function ($employees) use ($announcement): void {
                foreach ($employees as $employee) {
                    $employee->notify(new AnnouncementPublished($announcement));
                }
            });
    }
}
