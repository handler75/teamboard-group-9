<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(Announcement::CATEGORIES)],
            'status' => ['nullable', Rule::in(['draft', 'published'])],
        ]);

        $announcements = Announcement::query()
            ->with('author')
            ->withCount(['acknowledgements as current_user_acknowledged_count' => fn (Builder $query) => $query
                ->where('user_id', $request->user()->id)])
            ->when(! $request->user()->can('manage-announcements'), fn (Builder $query) => $query->published())
            ->when($request->user()->can('manage-announcements') && filled($filters['status'] ?? null), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(filled($filters['category'] ?? null), fn (Builder $query) => $query->where('category', $filters['category']))
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters) {
                $search = '%'.$filters['search'].'%';
                $query->where(fn (Builder $query) => $query
                    ->where('title', 'like', $search)
                    ->orWhere('content', 'like', $search));
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(10)
            ->withQueryString();

        return view('announcements.index', [
            'announcements' => $announcements,
            'categories' => Announcement::CATEGORIES,
        ]);
    }

    public function show(Request $request, Announcement $announcement): View
    {
        if (! $request->user()->can('manage-announcements')) {
            $announcement = Announcement::published()->with('author')->findOrFail($announcement->id);
        } else {
            $announcement->load('author');
        }

        $acknowledgement = $request->user()->isEmployee() && $announcement->requires_acknowledgement
            ? $request->user()->announcementAcknowledgements()
                ->where('announcement_id', $announcement->id)
                ->first()
            : null;

        if ($request->user()->can('manage-announcements') && $announcement->requires_acknowledgement) {
            $announcement->loadCount(['acknowledgements as active_acknowledgements_count' => fn (Builder $query) => $query
                ->whereHas('user', fn (Builder $userQuery) => $userQuery
                    ->employees()
                    ->where('is_active', true))]);
        }

        return view('announcements.show', [
            'announcement' => $announcement,
            'acknowledgement' => $acknowledgement,
            'activeEmployeeCount' => $request->user()->can('manage-announcements') && $announcement->requires_acknowledgement
                ? User::employees()->where('is_active', true)->count()
                : null,
        ]);
    }
}
