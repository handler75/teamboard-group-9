<li class="org-chart-node">
    <a class="org-person-card" href="{{ route('employees.show', $node['employee']) }}">
        <x-user-avatar :user="$node['employee']" size="small" />
        <span>
            <strong>{{ $node['employee']->name }}</strong>
            <small>{{ $node['employee']->job_title ?: 'Team member' }}</small>
        </span>
        @if ($node['employee']->id === $departmentHeadId)
            <span class="org-team-leader org-department-head-badge">Department head</span>
        @elseif ($node['children']->isNotEmpty())
            <span class="org-team-leader">Team leader</span>
        @endif
    </a>
    @if ($node['children']->isNotEmpty())
        <ul class="org-chart-children" role="list">
            @foreach ($node['children'] as $child)
                @include('org-chart.partials.person', [
                    'node' => $child,
                    'departmentHeadId' => $departmentHeadId,
                ])
            @endforeach
        </ul>
    @endif
</li>
