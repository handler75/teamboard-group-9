<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\Event;
use App\Models\OnboardingCase;
use App\Models\OnboardingTask;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $user->loadMissing(['department', 'roles']);
        $recentConversations = $user->chatConversations()
            ->with(['participants:id,name', 'latestMessage.sender:id,name'])
            ->orderByDesc('chat_conversations.updated_at')
            ->limit(4)
            ->get();

        foreach ($recentConversations as $conversation) {
            $displayName = $conversation->type === 'group'
                ? ($conversation->name ?: 'Group conversation')
                : ($conversation->participants->firstWhere('id', '!=', $user->id)?->name ?? 'Direct conversation');
            $conversation->setAttribute('dashboard_display_name', $displayName);
        }

        $announcements = Announcement::published()
            ->with('author')
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();
        $documents = Document::visibleTo($user)->with('uploader')->latest()->limit(5)->get();
        $departmentEmployees = $user->department
            ? User::employees()
                ->where('department_id', $user->department_id)
                ->where('is_active', true)
                ->with('department')
                ->orderBy('name')
                ->limit(8)
                ->get()
            : collect();
        $acknowledgementAnnouncements = $user->can('manage-announcements')
            ? Announcement::published()
                ->where('requires_acknowledgement', true)
                ->withCount('acknowledgements')
                ->latest('published_at')
                ->limit(5)
                ->get()
            : collect();
        $notificationSummary = $user->unreadNotificationSummary();
        $headerNotifications = $notificationSummary['notifications'];
        $onboardingProgress = null;

        if ($user->can('manage-onboarding')) {
            $progress = DB::query()
                ->selectSub(
                    OnboardingCase::query()
                        ->whereIn('status', ['pending', 'in_progress'])
                        ->selectRaw('COUNT(*)'),
                    'active',
                )
                ->selectSub(
                    OnboardingTask::query()
                        ->where('status', '!=', 'completed')
                        ->whereDate('due_date', '<', today())
                        ->selectRaw('COUNT(*)'),
                    'overdue',
                )
                ->first();

            $onboardingProgress = [
                'active' => (int) $progress->active,
                'overdue' => (int) $progress->overdue,
            ];
        }
        $stats = DB::query()
            ->selectSub(
                User::employees()->where('is_active', true)->selectRaw('COUNT(*)'),
                'employees',
            )
            ->selectSub(Department::query()->selectRaw('COUNT(*)'), 'departments')
            ->selectSub(Announcement::published()->selectRaw('COUNT(*)'), 'announcements')
            ->selectSub(
                Document::query()->whereNull('archived_at')->selectRaw('COUNT(*)'),
                'documents',
            )
            ->first();

        return view('dashboard', [
            'user' => $user,
            'announcements' => $announcements,
            'documents' => $documents,
            'upcomingEvents' => Event::upcoming()->orderBy('starts_at')->limit(4)->get(),
            'unreadNotifications' => $headerNotifications->take(4),
            'headerNotifications' => $headerNotifications,
            'unreadNotificationCount' => $notificationSummary['count'],
            'outstandingAcknowledgements' => $user->isEmployee()
                ? Announcement::published()
                    ->where('requires_acknowledgement', true)
                    ->whereDoesntHave('acknowledgements', fn (Builder $query) => $query->where('user_id', $user->id))
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('published_at')
                    ->limit(4)
                    ->get()
                : collect(),
            'departmentEmployees' => $departmentEmployees,
            'departmentHeadcounts' => Department::query()
                ->withCount(['employees' => fn (Builder $query) => $query->where('is_active', true)])
                ->orderByDesc('employees_count')
                ->orderBy('name')
                ->limit(6)
                ->get(),
            'recentConversations' => $recentConversations,
            'departmentActivity' => $user->hasRole(User::ROLE_DEPARTMENT_MANAGER) && $user->department
                ? ActivityLog::query()
                    ->whereIn('user_id', $user->department->employees()->select('users.id'))
                    ->with('user')
                    ->latest()
                    ->limit(6)
                    ->get()
                : collect(),
            'acknowledgementAnnouncements' => $acknowledgementAnnouncements,
            'myOnboardingTasks' => OnboardingTask::query()
                ->where('assigned_to_id', $user->id)
                ->where('status', '!=', 'completed')
                ->with('onboardingCase.employee')
                ->orderBy('due_date')
                ->limit(5)
                ->get(),
            'onboardingProgress' => $onboardingProgress,
            'mySupportRequests' => SupportRequest::query()
                ->where('requester_id', $user->id)
                ->latest()
                ->limit(4)
                ->get(),
            'assignedSupportRequests' => $user->can('manage-support')
                ? SupportRequest::query()
                    ->where('assigned_to_id', $user->id)
                    ->whereIn('status', ['open', 'in_progress'])
                    ->latest()
                    ->limit(5)
                    ->get()
                : collect(),
            'stats' => [
                'employees' => (int) $stats->employees,
                'departments' => (int) $stats->departments,
                'announcements' => (int) $stats->announcements,
                'documents' => (int) $stats->documents,
            ],
            'recentEmployees' => User::employees()->where('is_active', true)->with('department')->latest()->limit(5)->get(),
        ]);
    }
}
