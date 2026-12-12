<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class OrgChartController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()
            ->with(['head' => fn (BelongsTo $query) => $query->employees()->where('is_active', true)])
            ->orderBy('name')
            ->get();
        $employees = User::employees()
            ->where('is_active', true)
            ->whereNotNull('department_id')
            ->orderBy('name')
            ->get(['id', 'name', 'job_title', 'department_id', 'reports_to_id', 'photo_path'])
            ->groupBy('department_id');

        $teams = $departments->map(function (Department $department) use ($employees): array {
            $members = $employees->get($department->id, collect())->keyBy('id');
            $head = $department->head?->department_id === $department->id ? $department->head : null;

            return [
                'department' => $department,
                'head' => $head,
                'memberCount' => $members->count(),
                'roots' => $this->buildTree($members),
            ];
        });

        $unassignedEmployees = User::employees()
            ->where('is_active', true)
            ->whereNull('department_id')
            ->orderBy('name')
            ->get();

        return view('org-chart.index', [
            'teams' => $teams,
            'unassignedEmployees' => $unassignedEmployees,
        ]);
    }

    /**
     * @param  Collection<int, User>  $members
     * @return Collection<int, array{employee: User, children: Collection}>
     */
    private function buildTree(Collection $members): Collection
    {
        $reportsByManager = $members->groupBy('reports_to_id');
        $visited = [];
        $buildNode = function (User $employee) use (&$buildNode, &$visited, $reportsByManager): array {
            if (isset($visited[$employee->id])) {
                return ['employee' => $employee, 'children' => collect()];
            }

            $visited[$employee->id] = true;
            $children = $reportsByManager
                ->get((string) $employee->id, collect())
                ->map(fn (User $report): array => $buildNode($report))
                ->values();

            return ['employee' => $employee, 'children' => $children];
        };
        $roots = $members
            ->filter(fn (User $employee): bool => blank($employee->reports_to_id) || ! $members->has($employee->reports_to_id))
            ->map(fn (User $employee): array => $buildNode($employee))
            ->values();

        foreach ($members as $employee) {
            if (! isset($visited[$employee->id])) {
                $roots->push($buildNode($employee));
            }
        }

        return $roots;
    }
}
