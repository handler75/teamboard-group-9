<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $term = trim($validated['q'] ?? '');
        $search = '%'.$term.'%';
        $user = $request->user();
        $results = [
            'employees' => collect(),
            'departments' => collect(),
            'announcements' => collect(),
            'documents' => collect(),
            'events' => collect(),
        ];

        if ($term !== '') {
            $results = [
                'employees' => User::employees()
                    ->when(! $user->can('manage-employees'), fn (Builder $query) => $query->where('is_active', true))
                    ->with('department:id,name')
                    ->where(fn (Builder $query) => $query
                        ->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search)
                        ->orWhere('job_title', 'like', $search))
                    ->orderBy('name')
                    ->limit(5)
                    ->get(['id', 'name', 'email', 'job_title', 'department_id', 'is_active']),
                'departments' => Department::query()
                    ->withCount(['employees as employees_count' => fn (Builder $query) => $query
                        ->employees()
                        ->where('is_active', true)])
                    ->where(fn (Builder $query) => $query
                        ->where('name', 'like', $search)
                        ->orWhere('description', 'like', $search))
                    ->orderBy('name')
                    ->limit(5)
                    ->get(),
                'announcements' => Announcement::query()
                    ->when(! $user->can('manage-announcements'), fn (Builder $query) => $query->published())
                    ->where(fn (Builder $query) => $query
                        ->where('title', 'like', $search)
                        ->orWhere('content', 'like', $search))
                    ->orderByDesc('published_at')
                    ->limit(5)
                    ->get(['id', 'title', 'content', 'category', 'status', 'published_at']),
                'documents' => Document::visibleTo($user)
                    ->where(fn (Builder $query) => $query
                        ->where('title', 'like', $search)
                        ->orWhere('description', 'like', $search)
                        ->orWhere('category', 'like', $search))
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'title', 'category', 'extension', 'size_bytes']),
                'events' => Event::query()
                    ->where(fn (Builder $query) => $query
                        ->where('title', 'like', $search)
                        ->orWhere('description', 'like', $search)
                        ->orWhere('location', 'like', $search)
                        ->orWhere('category', 'like', $search))
                    ->orderBy('starts_at')
                    ->limit(5)
                    ->get(['id', 'title', 'category', 'location', 'starts_at', 'ends_at']),
            ];
        }

        return view('search.index', [
            'term' => $term,
            'results' => $results,
            'resultLabels' => [
                'employees' => 'Employees',
                'departments' => 'Departments',
                'announcements' => 'Announcements',
                'documents' => 'Documents',
                'events' => 'Events',
            ],
        ]);
    }
}
