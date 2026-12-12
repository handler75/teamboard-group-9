<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    private const CATEGORY_LABELS = [
        'accounts' => 'Accounts',
        'people' => 'People',
        'content' => 'Company updates',
        'support' => 'Support',
        'other' => 'Other',
    ];

    private const CATEGORY_PREFIXES = [
        'accounts' => ['account'],
        'people' => ['employee', 'department', 'onboarding'],
        'content' => ['announcement', 'document', 'event', 'poll', 'recognition'],
        'support' => ['support_request'],
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'category' => ['nullable', Rule::in(array_keys(self::CATEGORY_LABELS))],
            'range' => ['nullable', Rule::in(['7', '30', '90'])],
        ]);
        $dateQuery = ActivityLog::query()
            ->when(
                filled($filters['range'] ?? null),
                fn (Builder $query) => $query->where('created_at', '>=', now()->subDays((int) $filters['range'])->startOfDay()),
            );
        $categoryCounts = array_fill_keys(array_keys(self::CATEGORY_LABELS), 0);
        $actionCounts = (clone $dateQuery)
            ->select('action')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('action')
            ->get();

        foreach ($actionCounts as $actionCount) {
            $categoryKey = $this->categoryForAction($actionCount->action);
            $categoryCounts[$categoryKey] += (int) $actionCount->aggregate;
        }

        $activitiesQuery = (clone $dateQuery)->with('user');

        if (filled($filters['category'] ?? null)) {
            $this->applyCategoryFilter($activitiesQuery, $filters['category']);
        }

        $activities = $activitiesQuery->latest()->paginate(25)->withQueryString();

        foreach ($activities as $activity) {
            $activity->setAttribute('category_key', $this->categoryForAction($activity->action));
        }

        return view('admin.activity.index', [
            'activities' => $activities,
            'categoryLabels' => self::CATEGORY_LABELS,
            'categoryCounts' => $categoryCounts,
            'filters' => $filters,
        ]);
    }

    private function categoryForAction(string $action): string
    {
        $prefix = Str::before($action, '.');

        foreach (self::CATEGORY_PREFIXES as $category => $prefixes) {
            if (in_array($prefix, $prefixes, true)) {
                return $category;
            }
        }

        return 'other';
    }

    private function applyCategoryFilter(Builder $query, string $category): void
    {
        if ($category === 'other') {
            $query->where(function (Builder $query): void {
                foreach (array_merge(...array_values(self::CATEGORY_PREFIXES)) as $prefix) {
                    $query->where('action', 'not like', $prefix.'.%');
                }
            });

            return;
        }

        $query->where(function (Builder $query) use ($category): void {
            foreach (self::CATEGORY_PREFIXES[$category] as $prefix) {
                $query->orWhere('action', 'like', $prefix.'.%');
            }
        });
    }
}
