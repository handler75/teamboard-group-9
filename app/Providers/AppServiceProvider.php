<?php

namespace App\Providers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-employees', fn (User $user): bool => $user->isAdmin()
            || $user->hasRole(User::ROLE_HR_MANAGER));
        Gate::define('manage-departments', fn (User $user): bool => $user->isAdmin()
            || $user->hasRole(User::ROLE_HR_MANAGER));
        Gate::define('manage-announcements', fn (User $user): bool => $user->isAdmin()
            || $user->hasRole(User::ROLE_COMMUNICATIONS_EDITOR));
        Gate::define('manage-events', fn (User $user): bool => $user->isAdmin()
            || $user->hasRole(User::ROLE_COMMUNICATIONS_EDITOR));
        Gate::define('manage-documents', fn (User $user): bool => $user->isAdmin()
            || $user->hasRole(User::ROLE_DOCUMENT_MANAGER));
        Gate::define('manage-onboarding', fn (User $user): bool => $user->isAdmin()
            || $user->hasRole(User::ROLE_HR_MANAGER));
        Gate::define('manage-support', fn (User $user): bool => $user->isAdmin()
            || ($user->hasRole(User::ROLE_DEPARTMENT_MANAGER)
                && $user->department?->name === 'Information Technology'));
        Gate::define('manage-polls', fn (User $user): bool => $user->isAdmin()
            || $user->hasRole(User::ROLE_COMMUNICATIONS_EDITOR));
        Gate::define('manage-knowledge', fn (User $user): bool => $user->can('manage-documents'));
        Gate::define('manage-department', fn (User $user, Department $department): bool => $user->canManageDepartment($department));

        Paginator::useBootstrapFive();

        View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            $user = auth()->user();
            $data = $view->getData();
            $headerNotifications = $data['headerNotifications'] ?? null;
            $unreadNotificationCount = $data['unreadNotificationCount'] ?? null;

            if ($headerNotifications === null || $unreadNotificationCount === null) {
                $notificationSummary = $user->unreadNotificationSummary();
                $headerNotifications ??= $notificationSummary['notifications'];
                $unreadNotificationCount ??= $notificationSummary['count'];
            }

            $view->with('headerNotifications', $headerNotifications);
            $view->with('unreadNotificationCount', $unreadNotificationCount);
        });
    }
}
