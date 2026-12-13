<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace') · {{ config('app.name', 'TeamBoard') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('teamboard-mark.svg') }}">
    <meta name="theme-color" content="#14283f">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
            <div class="offcanvas-header sidebar-mobile-header d-lg-none">
                <a class="brand-lockup" href="{{ route('dashboard') }}">
                    <x-brand-mark />
                    <span class="brand-name" id="appSidebarLabel">{{ config('app.name', 'TeamBoard') }}</span>
                </a>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Close navigation"></button>
            </div>
            <div class="offcanvas-body p-0" data-sidebar-scroll>
                <div class="sidebar-inner">
                    <a class="brand-lockup d-none d-lg-flex" href="{{ route('dashboard') }}">
                        <x-brand-mark />
                        <span class="brand-name">{{ config('app.name', 'TeamBoard') }}</span>
                    </a>

                    <nav aria-label="Main navigation">
                        <p class="sidebar-section-label">Workspace</p>
                        <div class="sidebar-nav">
                            <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
                               href="{{ route('dashboard') }}"
                               @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                                <x-ui-icon name="dashboard" />
                                <span>Dashboard</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('announcements.*', 'admin.announcements.*') ? 'is-active' : '' }}"
                               href="{{ route('announcements.index') }}"
                               @if (request()->routeIs('announcements.*', 'admin.announcements.*')) aria-current="page" @endif>
                                <x-ui-icon name="announcement" />
                                <span>Announcements</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('chat.*') ? 'is-active' : '' }}"
                               href="{{ route('chat.index') }}"
                               @if (request()->routeIs('chat.*')) aria-current="page" @endif>
                                <x-ui-icon name="message" />
                                <span>Messages</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('employees.*', 'admin.employees.*') ? 'is-active' : '' }}"
                               href="{{ route('employees.index') }}"
                               @if (request()->routeIs('employees.*', 'admin.employees.*')) aria-current="page" @endif>
                                <x-ui-icon name="employee" />
                                <span>Employee directory</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('departments.*', 'admin.departments.*') ? 'is-active' : '' }}"
                               href="{{ route('departments.index') }}"
                               @if (request()->routeIs('departments.*', 'admin.departments.*')) aria-current="page" @endif>
                                <x-ui-icon name="building" />
                                <span>Departments</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('org-chart.*') ? 'is-active' : '' }}"
                               href="{{ route('org-chart.index') }}"
                               @if (request()->routeIs('org-chart.*')) aria-current="page" @endif>
                                <x-ui-icon name="org-chart" />
                                <span>Organisation chart</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('events.*', 'admin.events.*') ? 'is-active' : '' }}"
                               href="{{ route('events.index') }}"
                               @if (request()->routeIs('events.*', 'admin.events.*')) aria-current="page" @endif>
                                <x-ui-icon name="calendar" />
                                <span>Events and calendar</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('documents.*', 'admin.documents.*') ? 'is-active' : '' }}"
                               href="{{ route('documents.index') }}"
                               @if (request()->routeIs('documents.*', 'admin.documents.*')) aria-current="page" @endif>
                                <x-ui-icon name="document" />
                                <span>Document library</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('knowledge.*') ? 'is-active' : '' }}"
                               href="{{ route('knowledge.index') }}"
                               @if (request()->routeIs('knowledge.*')) aria-current="page" @endif>
                                <x-ui-icon name="book" />
                                <span>Knowledge centre</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('support-requests.*') ? 'is-active' : '' }}"
                               href="{{ route('support-requests.index') }}"
                               @if (request()->routeIs('support-requests.*')) aria-current="page" @endif>
                                <x-ui-icon name="support" />
                                <span>Support requests</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('polls.*') ? 'is-active' : '' }}"
                               href="{{ route('polls.index') }}"
                               @if (request()->routeIs('polls.*')) aria-current="page" @endif>
                                <x-ui-icon name="chart" />
                                <span>Employee polls</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('recognition.*') ? 'is-active' : '' }}"
                               href="{{ route('recognition.index') }}"
                               @if (request()->routeIs('recognition.*')) aria-current="page" @endif>
                                <x-ui-icon name="star" />
                                <span>Recognition</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('onboarding.*') ? 'is-active' : '' }}"
                               href="{{ route('onboarding.index') }}"
                               @if (request()->routeIs('onboarding.*')) aria-current="page" @endif>
                                <x-ui-icon name="checklist" />
                                <span>My checklists</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}"
                               href="{{ route('notifications.index') }}"
                               @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                                <x-ui-icon name="bell" />
                                <span>Notifications</span>
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}"
                               href="{{ route('profile.edit') }}"
                               @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                                <x-ui-icon name="profile" />
                                <span>My profile</span>
                            </a>
                        </div>

                        @can('manage-users')
                            <p class="sidebar-section-label">Administration</p>
                            <div class="sidebar-nav">
                                <a class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}"
                                   href="{{ route('admin.users.index') }}"
                                   @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                                    <x-ui-icon name="users" />
                                    <span>User accounts</span>
                                </a>
                                <a class="sidebar-link {{ request()->routeIs('admin.activity.*') ? 'is-active' : '' }}"
                                   href="{{ route('admin.activity.index') }}"
                                   @if (request()->routeIs('admin.activity.*')) aria-current="page" @endif>
                                    <x-ui-icon name="activity" />
                                    <span>Activity log</span>
                                </a>
                            </div>
                        @endcan
                        @can('manage-onboarding')
                            <p class="sidebar-section-label">People operations</p>
                            <div class="sidebar-nav">
                                <a class="sidebar-link {{ request()->routeIs('admin.onboarding-cases.*') ? 'is-active' : '' }}"
                                   href="{{ route('admin.onboarding-cases.index') }}"
                                   @if (request()->routeIs('admin.onboarding-cases.*')) aria-current="page" @endif>
                                    <x-ui-icon name="checklist" />
                                    <span>Onboarding and offboarding</span>
                                </a>
                            </div>
                        @endcan
                    </nav>

                    <div class="sidebar-footer">
                        Internal workspace
                    </div>
                </div>
            </div>
        </aside>

        <div class="main-panel">
            <header class="topbar">
                <button class="btn btn-outline-secondary btn-sm mobile-menu-button"
                        type="button"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#appSidebar"
                        aria-controls="appSidebar"
                        aria-label="Open navigation">
                    <x-ui-icon name="menu" />
                </button>

                <nav class="breadcrumbs" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}">TeamBoard</a>
                    <span aria-hidden="true">/</span>
                    <span class="breadcrumbs-current">@yield('breadcrumb', 'Dashboard')</span>
                </nav>

                <form class="global-search-form" method="GET" action="{{ route('search.index') }}" role="search">
                    <label class="visually-hidden" for="global-search-query">Search TeamBoard</label>
                    <input class="form-control" id="global-search-query" name="q" type="search" value="{{ request()->routeIs('search.*') ? request('q') : '' }}" placeholder="Search TeamBoard" maxlength="100">
                    <button class="visually-hidden" type="submit">Search</button>
                </form>

                <a class="mobile-search-link" href="{{ route('search.index') }}" aria-label="Search TeamBoard">
                    <x-ui-icon name="search" />
                </a>

                <div class="topbar-account">
                    <button class="theme-toggle" type="button" data-theme-toggle
                            aria-label="Switch to dark mode" title="Switch to dark mode" aria-pressed="false">
                        <x-ui-icon name="moon" data-theme-icon="dark" />
                        <x-ui-icon name="sun" data-theme-icon="light" hidden />
                    </button>
                    <a class="chat-topbar-link" href="{{ route('chat.index') }}" aria-label="Messages" title="Messages">
                        <x-ui-icon name="message" />
                    </a>
                    <div class="dropdown">
                        <button class="notification-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications, {{ $unreadNotificationCount }} unread">
                            <svg class="notification-bell-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Z"/>
                                <path d="M10 21h4"/>
                            </svg>
                            @if ($unreadNotificationCount > 0)
                                <span class="notification-count">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                            @endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end notification-menu">
                            <div class="notification-menu-heading">
                                <strong>Notifications</strong>
                                @if ($unreadNotificationCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="link-action" type="submit">Mark all read</button>
                                    </form>
                                @endif
                            </div>
                            @forelse ($headerNotifications as $notification)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="notification-item" type="submit">
                                        <strong>{{ data_get($notification->data, 'title', 'New TeamBoard update') }}</strong>
                                        <span>{{ $notification->created_at->diffForHumans() }}</span>
                                    </button>
                                </form>
                            @empty
                                <p class="notification-empty">You’re all caught up.</p>
                            @endforelse
                            <a class="notification-footer" href="{{ route('notifications.index') }}">View notification history</a>
                        </div>
                    </div>
                    <div class="dropdown account-menu">
                        <button class="account-avatar-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="true"
                                aria-expanded="false" aria-haspopup="true"
                                aria-label="Account options for {{ auth()->user()->name }}" title="Account">
                            <x-user-avatar :user="auth()->user()" size="tiny" />
                        </button>
                        <div class="dropdown-menu dropdown-menu-end account-dropdown">
                            <div class="account-dropdown-heading">
                                <strong>{{ auth()->user()->name }}</strong>
                                <span>{{ auth()->user()->job_title ?: (auth()->user()->isAdmin() ? 'System administrator' : 'TeamBoard account') }}</span>
                            </div>
                            <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                <x-ui-icon name="profile" />
                                <span>My profile</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item account-signout" type="submit">
                                    <x-ui-icon name="logout" />
                                    <span>Sign out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content-container page-enter">
                <header class="page-header @yield('page_header_class')">
                    <div>
                        <p class="page-eyebrow">@yield('eyebrow', 'Workspace')</p>
                        <h1 class="page-title">@yield('heading', 'Dashboard')</h1>
                        @hasSection('description')
                            <p class="page-description">@yield('description')</p>
                        @endif
                    </div>
                    @hasSection('page_actions')
                        <div class="page-header-actions">@yield('page_actions')</div>
                    @endif
                </header>

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
