<a class="person-card" href="{{ route('employees.show', $employee) }}">
    <x-user-avatar :user="$employee" />
    <span class="person-card-content">
        <strong>{{ $employee->name }}</strong>
        <span>{{ $employee->job_title ?: 'Team member' }}</span>
        <span class="person-card-meta">{{ $employee->department?->name ?: 'Department not assigned' }}</span>
    </span>
    <span class="person-card-arrow" aria-hidden="true">→</span>
</a>
