@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')
@section('eyebrow', auth()->user()->isAdmin() ? 'Administration overview' : 'Your workspace')
@section('heading', 'Welcome, '.explode(' ', auth()->user()->name)[0])
@section('description', now()->format('l, d F Y').' · Your TeamBoard company workspace')
@section('page_header_class', 'page-header-dashboard')

@section('page_actions')
    @can('manage-announcements')
        <a class="btn btn-primary dashboard-action-button" href="{{ route('admin.announcements.create') }}"
           aria-label="Write announcement" title="Write announcement">
            <x-ui-icon name="announcement" />
            <span class="responsive-action-label">Write announcement</span>
        </a>
    @endcan
    @can('manage-documents')
        <a class="btn btn-outline-secondary dashboard-action-button" href="{{ route('admin.documents.create') }}"
           aria-label="Upload document" title="Upload document">
            <x-ui-icon name="upload" />
            <span class="responsive-action-label">Upload document</span>
        </a>
    @endcan
    @cannot('manage-employees')
        <a class="btn btn-outline-secondary dashboard-action-button" href="{{ route('employees.index') }}"
           aria-label="Find a colleague" title="Find a colleague">
            <x-ui-icon name="employee" />
            <span class="responsive-action-label">Find a colleague</span>
        </a>
    @endcannot
    <a class="btn btn-light dashboard-action-button" href="{{ route('chat.index') }}"
       aria-label="Open messages" title="Open messages">
        <x-ui-icon name="message" />
        <span class="responsive-action-label">Open messages</span>
    </a>
@endsection

@section('content')
    @if (auth()->user()->isAdmin())
        <section class="stats-grid mb-4" aria-label="Workspace statistics">
            <a class="stat-card stat-card-blue" href="{{ route('employees.index') }}">
                <span class="stat-label">Active employees</span>
                <strong>{{ number_format($stats['employees']) }}</strong>
                <span class="stat-footnote">In the employee directory</span>
            </a>
            <a class="stat-card stat-card-teal" href="{{ route('departments.index') }}">
                <span class="stat-label">Departments</span>
                <strong>{{ number_format($stats['departments']) }}</strong>
                <span class="stat-footnote">Company teams</span>
            </a>
            <a class="stat-card stat-card-amber" href="{{ route('announcements.index') }}">
                <span class="stat-label">Published announcements</span>
                <strong>{{ number_format($stats['announcements']) }}</strong>
                <span class="stat-footnote">Currently visible to employees</span>
            </a>
            <a class="stat-card stat-card-violet" href="{{ route('documents.index') }}">
                <span class="stat-label">Shared documents</span>
                <strong>{{ number_format($stats['documents']) }}</strong>
                <span class="stat-footnote">Available in the library</span>
            </a>
        </section>

        <section class="surface-panel mb-4" aria-labelledby="admin-shortcuts-heading">
            <div class="surface-panel-header">
                <h2 id="admin-shortcuts-heading">Administration shortcuts</h2>
                <a class="link-action" href="{{ route('admin.users.index') }}">Manage accounts</a>
            </div>
            <div class="shortcut-row">
                <a class="shortcut-link dashboard-shortcut-link" href="{{ route('admin.employees.create') }}" aria-label="Add employee" title="Add employee">
                    <x-ui-icon name="employee" />
                    <span class="shortcut-link-label">Add employee</span>
                </a>
                <a class="shortcut-link dashboard-shortcut-link" href="{{ route('admin.departments.create') }}" aria-label="Create department" title="Create department">
                    <x-ui-icon name="building" />
                    <span class="shortcut-link-label">Create department</span>
                </a>
                <a class="shortcut-link dashboard-shortcut-link" href="{{ route('admin.announcements.create') }}" aria-label="Publish an update" title="Publish an update">
                    <x-ui-icon name="announcement" />
                    <span class="shortcut-link-label">Publish an update</span>
                </a>
                <a class="shortcut-link dashboard-shortcut-link" href="{{ route('admin.documents.create') }}" aria-label="Share a document" title="Share a document">
                    <x-ui-icon name="upload" />
                    <span class="shortcut-link-label">Share a document</span>
                </a>
                <a class="shortcut-link dashboard-shortcut-link" href="{{ route('admin.activity.index') }}" aria-label="Review activity" title="Review activity">
                    <x-ui-icon name="activity" />
                    <span class="shortcut-link-label">Review activity</span>
                </a>
            </div>
        </section>
    @else
        <div class="employee-welcome-grid mb-4">
            <section class="employee-profile-summary surface-panel" aria-labelledby="profile-summary-heading">
                <x-user-avatar :user="auth()->user()" size="large" />
                <div>
                    <p class="page-eyebrow mb-1">Your profile</p>
                    <h2 id="profile-summary-heading">{{ auth()->user()->job_title ?: 'TeamBoard colleague' }}</h2>
                    <p>{{ auth()->user()->department?->name ?: 'Add your department details' }}</p>
                    <a class="link-action" href="{{ route('profile.edit') }}">View and update profile</a>
                </div>
                <div class="profile-summary-progress">
                    <strong>{{ auth()->user()->profileCompleteness() }}%</strong>
                    <span>complete</span>
                </div>
            </section>
            <section class="notification-summary surface-panel" aria-labelledby="notification-summary-heading">
                <div class="surface-panel-header">
                    <h2 id="notification-summary-heading">Your notifications</h2>
                    <a class="link-action" href="{{ route('notifications.index') }}">View all</a>
                </div>
                <div class="notification-summary-list">
                    @forelse ($unreadNotifications as $notification)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button class="notification-summary-item" type="submit">
                                <span class="notification-dot" aria-hidden="true"></span>
                                <span><strong>{{ data_get($notification->data, 'title', 'New TeamBoard update') }}</strong><small>{{ $notification->created_at->diffForHumans() }}</small></span>
                            </button>
                        </form>
                    @empty
                        <p class="text-secondary small p-3 mb-0">You have no unread notifications.</p>
                    @endforelse
                </div>
            </section>
        </div>
    @endif

    @if (! auth()->user()->isAdmin() && auth()->user()->can('manage-employees'))
        <section class="stats-grid mb-4" aria-label="People and workflow overview">
            <a class="stat-card stat-card-blue" href="{{ route('employees.index') }}">
                <span class="stat-label">Active employees</span>
                <strong>{{ number_format($stats['employees']) }}</strong>
                <span class="stat-footnote">Across the organisation</span>
            </a>
            <a class="stat-card stat-card-teal" href="{{ route('departments.index') }}">
                <span class="stat-label">Departments</span>
                <strong>{{ number_format($stats['departments']) }}</strong>
                <span class="stat-footnote">Current company teams</span>
            </a>
            <a class="stat-card stat-card-amber" href="{{ route('admin.onboarding-cases.index') }}">
                <span class="stat-label">Active checklists</span>
                <strong>{{ number_format($onboardingProgress['active']) }}</strong>
                <span class="stat-footnote">{{ number_format($onboardingProgress['overdue']) }} overdue tasks</span>
            </a>
            <a class="stat-card stat-card-violet" href="{{ route('admin.onboarding-cases.index') }}">
                <span class="stat-label">Published announcements</span>
                <strong>{{ number_format($stats['announcements']) }}</strong>
                <span class="stat-footnote">Current company updates</span>
            </a>
        </section>
    @endif

    <div class="dashboard-insights-grid mb-4">
        <section class="surface-panel dashboard-chart-panel" aria-labelledby="department-headcount-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">People overview</p>
                    <h2 id="department-headcount-heading">Team sizes</h2>
                </div>
                <a class="link-action" href="{{ route('departments.index') }}">Departments</a>
            </div>
            <div class="dashboard-chart-list">
                @php($maxHeadcount = max((int) $departmentHeadcounts->max('employees_count'), 1))
                @forelse ($departmentHeadcounts as $department)
                    <div class="dashboard-chart-row">
                        <div class="dashboard-chart-label">
                            <span>{{ $department->name }}</span>
                            <strong>{{ $department->employees_count }}</strong>
                        </div>
                        <div class="dashboard-chart-track" role="progressbar"
                             aria-label="{{ $department->name }} active employees"
                             aria-valuenow="{{ $department->employees_count }}" aria-valuemin="0"
                             aria-valuemax="{{ $maxHeadcount }}">
                            <span class="dashboard-chart-bar chart-bar-blue"
                                  style="width: {{ ($department->employees_count / $maxHeadcount) * 100 }}%"></span>
                        </div>
                    </div>
                @empty
                    <p class="dashboard-chart-empty">Department headcounts will appear here when teams are added.</p>
                @endforelse
            </div>
        </section>

        <section class="surface-panel dashboard-chat-panel" aria-labelledby="dashboard-conversations-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">Stay connected</p>
                    <h2 id="dashboard-conversations-heading">Recent conversations</h2>
                </div>
                <a class="link-action" href="{{ route('chat.index') }}">Open messages</a>
            </div>
            <div class="dashboard-chat-list">
                @forelse ($recentConversations as $conversation)
                    <a class="dashboard-chat-row" href="{{ route('chat.show', $conversation) }}">
                        <span class="dashboard-chat-mark"><x-ui-icon name="chat" /></span>
                        <span class="dashboard-chat-copy">
                            <strong>{{ $conversation->dashboard_display_name }}</strong>
                            <small>
                                @if ($conversation->latestMessage)
                                    {{ $conversation->latestMessage->sender?->name }}:
                                    {{ Str::limit($conversation->latestMessage->body, 58) }}
                                @else
                                    No messages yet — start the conversation
                                @endif
                            </small>
                        </span>
                        <span class="dashboard-chat-arrow" aria-hidden="true"><x-ui-icon name="arrow-right" /></span>
                    </a>
                @empty
                    <div class="dashboard-chat-empty">
                        <span class="dashboard-chat-mark"><x-ui-icon name="message" /></span>
                        <p>No conversations yet.</p>
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('chat.index') }}">Find a colleague</a>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    @if (auth()->user()->hasRole(\App\Models\User::ROLE_DEPARTMENT_MANAGER))
        <section class="surface-panel mb-4" aria-labelledby="team-overview-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">Department overview</p>
                    <h2 id="team-overview-heading">{{ auth()->user()->department?->name ?? 'Your team' }}</h2>
                </div>
                @if (auth()->user()->department)
                    <a class="link-action" href="{{ route('departments.team', auth()->user()->department) }}">Manage team</a>
                @endif
            </div>
            <div class="recent-employee-list">
                @forelse ($departmentEmployees as $employee)
                    <a class="recent-employee-row" href="{{ route('employees.show', $employee) }}">
                        <x-user-avatar :user="$employee" size="small" />
                        <span><strong>{{ $employee->name }}</strong><small>{{ $employee->job_title ?: 'Team member' }}</small></span>
                        <span class="text-secondary small">View profile</span>
                    </a>
                @empty
                    <p class="text-secondary small p-3 mb-0">No active team members are listed yet.</p>
                @endforelse
            </div>
            @if ($departmentActivity->isNotEmpty())
                <div class="surface-panel-body border-top">
                    <h3 class="h6">Recent team activity</h3>
                    <ul class="mb-0">
                        @foreach ($departmentActivity as $activity)
                            <li class="small text-secondary mb-2">{{ $activity->description }} · {{ $activity->created_at->diffForHumans() }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    @if (auth()->user()->can('manage-announcements') && $acknowledgementAnnouncements->isNotEmpty())
        <section class="surface-panel mb-4" aria-labelledby="acknowledgement-progress-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">Communications</p>
                    <h2 id="acknowledgement-progress-heading">Acknowledgement progress</h2>
                </div>
                <a class="link-action" href="{{ route('announcements.index') }}">Manage announcements</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Announcement</th><th>Responses</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($acknowledgementAnnouncements as $announcement)
                            <tr>
                                <td><a href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a></td>
                                <td>{{ number_format($announcement->acknowledgements_count) }} acknowledgements</td>
                                <td><span class="status-badge status-badge-published">Required</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($onboardingProgress && auth()->user()->can('manage-onboarding'))
        <section class="surface-panel mb-4" aria-labelledby="onboarding-shortcuts-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">People operations</p>
                    <h2 id="onboarding-shortcuts-heading">Onboarding and offboarding</h2>
                </div>
                <a class="link-action" href="{{ route('admin.onboarding-cases.index') }}">Review checklists</a>
            </div>
            <div class="shortcut-row">
                <a class="shortcut-link" href="{{ route('admin.onboarding-cases.create') }}"><span aria-hidden="true">+</span>Create checklist</a>
                <a class="shortcut-link" href="{{ route('admin.employees.create') }}"><span aria-hidden="true">+</span>Add employee</a>
            </div>
        </section>
    @endif

    @if ($assignedSupportRequests->isNotEmpty())
        <section class="surface-panel mb-4" aria-labelledby="assigned-support-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">Support queue</p>
                    <h2 id="assigned-support-heading">Requests assigned to you</h2>
                </div>
                <a class="link-action" href="{{ route('support-requests.index') }}">Open requests</a>
            </div>
            <div class="dashboard-feed">
                @foreach ($assignedSupportRequests as $supportRequest)
                    <a class="dashboard-event-row" href="{{ route('support-requests.show', $supportRequest) }}">
                        <span><strong>{{ $supportRequest->subject }}</strong><small>{{ str_replace('_', ' ', ucfirst($supportRequest->status)) }} · {{ ucfirst($supportRequest->priority) }} priority</small></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($myOnboardingTasks->isNotEmpty() || $mySupportRequests->isNotEmpty())
        <div class="dashboard-phase-two-grid mb-4">
            @if ($myOnboardingTasks->isNotEmpty())
                <section class="surface-panel" aria-labelledby="my-checklist-heading">
                    <div class="surface-panel-header">
                        <h2 id="my-checklist-heading">My outstanding checklist tasks</h2>
                        <a class="link-action" href="{{ route('onboarding.index') }}">View checklist</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @foreach ($myOnboardingTasks as $task)
                            <li class="list-group-item px-0">
                                <strong>{{ $task->title }}</strong>
                                @if ($task->due_date)<small class="d-block text-secondary">Due {{ $task->due_date->format('d M Y') }}</small>@endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if ($mySupportRequests->isNotEmpty())
                <section class="surface-panel" aria-labelledby="my-requests-heading">
                    <div class="surface-panel-header">
                        <h2 id="my-requests-heading">My support requests</h2>
                        <a class="link-action" href="{{ route('support-requests.index') }}">View all</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @foreach ($mySupportRequests as $supportRequest)
                            <li class="list-group-item px-0">
                                <a href="{{ route('support-requests.show', $supportRequest) }}"><strong>{{ $supportRequest->subject }}</strong></a>
                                <small class="d-block text-secondary">{{ str_replace('_', ' ', ucfirst($supportRequest->status)) }}</small>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    @endif

    <div class="dashboard-content-grid">
        <section class="surface-panel" aria-labelledby="recent-announcements-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">Company news</p>
                    <h2 id="recent-announcements-heading">Recent announcements</h2>
                </div>
                <a class="link-action" href="{{ route('announcements.index') }}">All announcements</a>
            </div>
            <div class="dashboard-feed">
                @forelse ($announcements as $announcement)
                    <article class="dashboard-feed-item {{ $announcement->is_pinned ? 'is-pinned' : '' }}">
                        <div class="feed-item-topline">
                            <span class="category-pill category-{{ Str::slug($announcement->category) }}">{{ $announcement->category }}</span>
                            @if ($announcement->is_pinned)<span class="pinned-label">Pinned</span>@endif
                        </div>
                        <h3><a href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a></h3>
                        <p>{{ Str::limit(strip_tags($announcement->content), 150) }}</p>
                        <div class="feed-item-meta">
                            @if ($announcement->author)
                                <span class="feed-author"><x-user-avatar :user="$announcement->author" size="tiny" /><span>{{ $announcement->author->name }}</span></span>
                            @else
                                <span>TeamBoard</span>
                            @endif
                            <span>{{ $announcement->published_at?->format('d M Y') }}</span>
                        </div>
                    </article>
                @empty
                    <div class="empty-state compact-empty">
                        <h3 class="h6">No current announcements</h3>
                        <p class="text-secondary mb-0">Company updates will appear here when published.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="surface-panel" aria-labelledby="recent-documents-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">Shared resources</p>
                    <h2 id="recent-documents-heading">Recent documents</h2>
                </div>
                <a class="link-action" href="{{ route('documents.index') }}">Document library</a>
            </div>
            <div class="document-list dashboard-document-list">
                @forelse ($documents as $document)
                    <article class="document-row">
                        <span class="file-type-mark file-type-{{ Str::slug($document->extension) }}">{{ strtoupper($document->extension) }}</span>
                        <div class="document-row-copy">
                            <a href="{{ route('documents.download', $document) }}">{{ $document->title }}</a>
                            <span>{{ $document->category }} · {{ $document->formattedSize() }}</span>
                        </div>
                        <span class="document-row-date">{{ $document->created_at->format('d M') }}</span>
                    </article>
                @empty
                    <div class="empty-state compact-empty">
                        <h3 class="h6">No documents shared yet</h3>
                        <p class="text-secondary mb-0">Shared company resources will be listed here.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="dashboard-phase-two-grid mt-4">
        <section class="surface-panel" aria-labelledby="upcoming-events-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">On the calendar</p>
                    <h2 id="upcoming-events-heading">Upcoming events</h2>
                </div>
                <a class="link-action" href="{{ route('events.index') }}">Open calendar</a>
            </div>
            <div class="dashboard-event-list">
                @forelse ($upcomingEvents as $event)
                    <a class="dashboard-event-row" href="{{ route('events.show', $event) }}">
                        <span class="event-date-block event-date-block-small">
                            <span>{{ $event->starts_at->format('M') }}</span>
                            <strong>{{ $event->starts_at->format('d') }}</strong>
                        </span>
                        <span><strong>{{ $event->title }}</strong><small>{{ $event->starts_at->format('D, d M · H:i') }}@if ($event->location) · {{ $event->location }}@endif</small></span>
                    </a>
                @empty
                    <div class="empty-state compact-empty">
                        <p class="text-secondary mb-0">No upcoming events are scheduled.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="surface-panel org-chart-shortcut" aria-labelledby="org-chart-shortcut-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">People and teams</p>
                    <h2 id="org-chart-shortcut-heading">Organisation chart</h2>
                </div>
                <a class="link-action" href="{{ route('org-chart.index') }}">Explore teams</a>
            </div>
            <div class="surface-panel-body">
                <p class="text-secondary mb-0">See department leadership, team leads, and employee reporting relationships.</p>
            </div>
        </section>

        @if (auth()->user()->isEmployee())
            <section class="surface-panel" aria-labelledby="outstanding-acknowledgements-heading">
                <div class="surface-panel-header">
                    <div>
                        <p class="page-eyebrow mb-1">Important notices</p>
                        <h2 id="outstanding-acknowledgements-heading">Awaiting your acknowledgement</h2>
                    </div>
                </div>
                @if ($outstandingAcknowledgements->isNotEmpty())
                    <div class="dashboard-acknowledgement-list">
                        @foreach ($outstandingAcknowledgements as $announcement)
                            <a class="dashboard-acknowledgement-row" href="{{ route('announcements.show', $announcement) }}">
                                <span class="acknowledgement-mark" aria-hidden="true">!</span>
                                <span><strong>{{ $announcement->title }}</strong><small>{{ $announcement->category }} · {{ $announcement->published_at?->format('d M Y') }}</small></span>
                                <span class="search-result-arrow">Review</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="text-secondary small p-3 mb-0">You have no outstanding acknowledgements.</p>
                @endif
            </section>
        @endif
    </div>

    @if (auth()->user()->isAdmin() || auth()->user()->can('manage-employees'))
        <section class="surface-panel mt-4" aria-labelledby="new-employees-heading">
            <div class="surface-panel-header">
                <div>
                    <p class="page-eyebrow mb-1">People</p>
                    <h2 id="new-employees-heading">Recently added employees</h2>
                </div>
                <a class="link-action" href="{{ route('employees.index') }}">Open directory</a>
            </div>
            <div class="recent-employee-list">
                @forelse ($recentEmployees as $employee)
                    <a class="recent-employee-row" href="{{ route('employees.show', $employee) }}">
                        <span class="person-avatar person-avatar-small">
                            @if ($employee->photo_path)
                                <img src="{{ route('employees.photo', $employee) }}" alt="" loading="lazy">
                            @else
                                <span aria-hidden="true">{{ $employee->initials() }}</span>
                            @endif
                        </span>
                        <span><strong>{{ $employee->name }}</strong><small>{{ $employee->job_title ?: 'Team member' }} · {{ $employee->department?->name ?: 'No department' }}</small></span>
                        <span class="text-secondary small">{{ $employee->created_at->diffForHumans() }}</span>
                    </a>
                @empty
                    <div class="empty-state compact-empty"><p class="text-secondary mb-0">Employee accounts will appear here as they are created.</p></div>
                @endforelse
            </div>
        </section>
    @endif
@endsection
