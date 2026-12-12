<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\DepartmentController as AdminDepartmentController;
use App\Http\Controllers\Admin\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\EmployeeController as AdminEmployeeController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\OnboardingCaseController;
use App\Http\Controllers\Admin\PollController as AdminPollController;
use App\Http\Controllers\Admin\SupportRequestController as AdminSupportRequestController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnnouncementAcknowledgementController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentDirectoryController;
use App\Http\Controllers\DepartmentTeamController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeDirectoryController;
use App\Http\Controllers\EmployeePhotoController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\KnowledgeCentreController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OrgChartController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecognitionPostController;
use App\Http\Controllers\SupportRequestController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('search.index');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/direct', [ChatController::class, 'startDirect'])->name('chat.direct');
    Route::post('/chat/groups', [ChatController::class, 'storeGroup'])->name('chat.groups.store');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::get('/chat/{conversation}/messages', [ChatController::class, 'messages'])
        ->middleware('throttle:30,1')
        ->name('chat.messages');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'storeMessage'])
        ->middleware('throttle:30,1')
        ->name('chat.messages.store');
    Route::get('/org-chart', [OrgChartController::class, 'index'])->name('org-chart.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/employees', [EmployeeDirectoryController::class, 'index'])->name('employees.index');
    Route::get('/employees/{employee}', [EmployeeDirectoryController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employee}/photo', [EmployeePhotoController::class, 'show'])->name('employees.photo');

    Route::get('/departments', [DepartmentDirectoryController::class, 'index'])->name('departments.index');
    Route::get('/departments/{department}', [DepartmentDirectoryController::class, 'show'])->name('departments.show');
    Route::get('/departments/{department}/team', [DepartmentTeamController::class, 'show'])->name('departments.team');
    Route::put('/departments/{department}/team/{employee}', [DepartmentTeamController::class, 'update'])
        ->name('departments.team.update');

    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
    Route::post('/announcements/{announcement}/acknowledgements', [AnnouncementAcknowledgementController::class, 'store'])
        ->name('announcements.acknowledgements.store');
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/knowledge', [KnowledgeCentreController::class, 'index'])->name('knowledge.index');
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::post('/events/{event}/rsvp', [EventController::class, 'rsvp'])->name('events.rsvp');
    Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
    Route::patch('/onboarding-tasks/{task}', [OnboardingController::class, 'updateTask'])->name('onboarding.tasks.update');
    Route::resource('support-requests', SupportRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/support-requests/{supportRequest}/comments', [SupportRequestController::class, 'comment'])
        ->name('support-requests.comments.store');
    Route::get('/polls', [PollController::class, 'index'])->name('polls.index');
    Route::get('/polls/{poll}', [PollController::class, 'show'])->name('polls.show');
    Route::post('/polls/{poll}/votes', [PollController::class, 'vote'])->name('polls.votes.store');
    Route::get('/recognition', [RecognitionPostController::class, 'index'])->name('recognition.index');
    Route::post('/recognition', [RecognitionPostController::class, 'store'])->name('recognition.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::middleware('can:manage-users')->group(function () {
                Route::resource('users', UserController::class)->except('show');
                Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
            });

            Route::middleware('can:manage-employees')->group(function () {
                Route::resource('employees', AdminEmployeeController::class)->only(['create', 'store', 'edit', 'update']);
                Route::patch('/employees/{employee}/status', [AdminEmployeeController::class, 'toggleStatus'])
                    ->name('employees.toggle-status');
            });

            Route::middleware('can:manage-departments')->group(function () {
                Route::resource('departments', AdminDepartmentController::class)
                    ->only(['create', 'store', 'edit', 'update', 'destroy']);
            });

            Route::middleware('can:manage-announcements')->group(function () {
                Route::resource('announcements', AdminAnnouncementController::class)
                    ->only(['create', 'store', 'edit', 'update', 'destroy']);
            });

            Route::middleware('can:manage-events')->group(function () {
                Route::resource('events', AdminEventController::class)
                    ->only(['create', 'store', 'edit', 'update', 'destroy']);
            });

            Route::middleware('can:manage-documents')->group(function () {
                Route::get('/documents/create', [AdminDocumentController::class, 'create'])->name('documents.create');
                Route::get('/documents/{document}/edit', [AdminDocumentController::class, 'edit'])->name('documents.edit');
                Route::post('/documents', [AdminDocumentController::class, 'store'])->name('documents.store');
                Route::put('/documents/{document}', [AdminDocumentController::class, 'update'])->name('documents.update');
                Route::patch('/documents/{document}/archive', [AdminDocumentController::class, 'archive'])->name('documents.archive');
                Route::delete('/documents/{document}', [AdminDocumentController::class, 'destroy'])->name('documents.destroy');
            });

            Route::middleware('can:manage-onboarding')->group(function () {
                Route::get('/onboarding-cases', [OnboardingCaseController::class, 'index'])->name('onboarding-cases.index');
                Route::get('/onboarding-cases/create', [OnboardingCaseController::class, 'create'])->name('onboarding-cases.create');
                Route::post('/onboarding-cases', [OnboardingCaseController::class, 'store'])->name('onboarding-cases.store');
                Route::get('/onboarding-cases/{onboardingCase}', [OnboardingCaseController::class, 'show'])->name('onboarding-cases.show');
            });

            Route::middleware('can:manage-support')->group(function () {
                Route::patch('/support-requests/{supportRequest}', [AdminSupportRequestController::class, 'update'])
                    ->name('support-requests.update');
            });

            Route::middleware('can:manage-polls')->group(function () {
                Route::get('/polls/create', [AdminPollController::class, 'create'])->name('polls.create');
                Route::post('/polls', [AdminPollController::class, 'store'])->name('polls.store');
            });
        });
});
