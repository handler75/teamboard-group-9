@extends('layouts.app')

@section('title', 'Announcements')
@section('breadcrumb', 'Announcements')
@section('eyebrow', 'Company news')
@section('heading', 'Announcements')
@section('description', auth()->user()->can('manage-announcements') ? 'Publish and manage internal updates for your colleagues.' : 'The latest updates, notices, and news from across the company.')

@section('page_actions')
    @can('manage-announcements')
        <a class="btn btn-primary" href="{{ route('admin.announcements.create') }}">Write announcement</a>
    @endcan
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <section class="surface-panel mb-4" aria-label="Filter announcements">
        <form class="directory-filters announcement-filters" method="GET" action="{{ route('announcements.index') }}">
            <div class="form-field-wide">
                <label class="form-label" for="announcement-search">Search announcements</label>
                <input class="form-control" id="announcement-search" name="search" type="search" value="{{ request('search') }}" placeholder="Search title or content">
            </div>
            <div>
                <label class="form-label" for="announcement-category">Category</label>
                <select class="form-select" id="announcement-category" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            @can('manage-announcements')
                <div>
                    <label class="form-label" for="announcement-status">Status</label>
                    <select class="form-select" id="announcement-status" name="status">
                        <option value="">All statuses</option>
                        <option value="published" @selected(request('status') === 'published')>Published</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    </select>
                </div>
            @endcan
            <div class="directory-filter-actions">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                @if (request()->hasAny(['search', 'category', 'status']))
                    <a class="btn btn-outline-secondary" href="{{ route('announcements.index') }}">Clear</a>
                @endif
            </div>
        </form>
    </section>

    <section class="announcement-feed" aria-label="Announcement feed">
        @forelse ($announcements as $announcement)
            <article class="announcement-card surface-panel {{ $announcement->is_pinned ? 'announcement-pinned' : '' }}">
                @if ($announcement->is_pinned)
                    <span class="announcement-pin-rail" aria-hidden="true"></span>
                @endif
                <div class="announcement-card-content">
                    <div class="announcement-card-topline">
                        <span class="category-pill category-{{ Str::slug($announcement->category) }}">{{ $announcement->category }}</span>
                        @if (auth()->user()->can('manage-announcements'))
                            <span class="status-badge {{ $announcement->status === 'published' ? 'status-active' : 'status-draft' }}">{{ ucfirst($announcement->status) }}</span>
                        @endif
                        @if ($announcement->is_pinned)<span class="pinned-label">Pinned</span>@endif
                        @if ($announcement->requires_acknowledgement)
                            @if (auth()->user()->can('manage-announcements'))
                                <span class="status-badge status-ack-required">Acknowledgement required</span>
                            @elseif ($announcement->current_user_acknowledged_count > 0)
                                <span class="status-badge status-acknowledged">Acknowledged</span>
                            @else
                                <span class="status-badge status-ack-required">Action required</span>
                            @endif
                        @endif
                    </div>
                    <h2><a href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a></h2>
                    <p class="announcement-excerpt">{{ Str::limit(strip_tags($announcement->content), 260) }}</p>
                    <div class="announcement-card-footer">
                        <span>{{ $announcement->author?->name ?: 'TeamBoard' }}</span>
                        <time datetime="{{ $announcement->published_at?->toIso8601String() }}">{{ $announcement->published_at?->format('d M Y') ?: 'Draft' }}</time>
                        <a class="link-action" href="{{ route('announcements.show', $announcement) }}">Read update</a>
                    </div>
                    @can('manage-announcements')
                        <div class="announcement-admin-actions">
                            <a class="link-action" href="{{ route('admin.announcements.edit', $announcement) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" onsubmit="return confirm('Delete this announcement? This action cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button class="link-action link-action-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    @endcan
                </div>
            </article>
        @empty
            <div class="empty-state surface-panel">
                <span class="empty-state-mark" aria-hidden="true">A</span>
                <h2 class="h6">No announcements match</h2>
                <p class="text-secondary mb-0">{{ auth()->user()->can('manage-announcements') ? 'Create a new announcement or change your filters.' : 'Company announcements will appear here when published.' }}</p>
            </div>
        @endforelse
    </section>

    @if ($announcements->hasPages())
        <div class="surface-panel mt-3 p-3">{{ $announcements->links() }}</div>
    @endif
@endsection
