@extends('layouts.app')

@section('title', $announcement->title)
@section('breadcrumb')
    <a href="{{ route('announcements.index') }}">Announcements</a>
    <span aria-hidden="true">/</span>
    {{ Str::limit($announcement->title, 36) }}
@endsection
@section('eyebrow', $announcement->category)
@section('heading', $announcement->title)
@section('description')
    Published {{ $announcement->published_at?->format('d F Y') ?: 'as a draft' }} by {{ $announcement->author?->name ?: 'TeamBoard' }}
@endsection

@section('page_actions')
    @can('manage-announcements')
        <a class="btn btn-outline-secondary" href="{{ route('admin.announcements.edit', $announcement) }}">Edit announcement</a>
    @endcan
@endsection

@section('content')
    @if ($announcement->is_pinned || $announcement->status !== 'published')
        <div class="announcement-detail-flags mb-3">
            @if ($announcement->is_pinned)<span class="pinned-label">Pinned notice</span>@endif
            @if ($announcement->status !== 'published')<span class="status-badge status-draft">{{ ucfirst($announcement->status) }}</span>@endif
        </div>
    @endif
    @if ($announcement->requires_acknowledgement)
        <section class="acknowledgement-panel surface-panel mb-4" aria-labelledby="acknowledgement-heading">
            <div class="acknowledgement-panel-mark" aria-hidden="true">!</div>
            <div class="acknowledgement-panel-copy">
                <h2 id="acknowledgement-heading">Acknowledgement required</h2>
                @can('manage-announcements')
                    @if ($announcement->status === 'published')
                        @php($acknowledgedCount = $announcement->active_acknowledgements_count ?? 0)
                        <p>{{ $acknowledgedCount }} of {{ $activeEmployeeCount }} active employees acknowledged this notice.</p>
                        <div class="progress" role="progressbar" aria-label="Employee acknowledgement progress" aria-valuenow="{{ $activeEmployeeCount > 0 ? (int) round($acknowledgedCount / $activeEmployeeCount * 100) : 0 }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $activeEmployeeCount > 0 ? (int) round($acknowledgedCount / $activeEmployeeCount * 100) : 0 }}%"></div>
                        </div>
                    @else
                        <p class="mb-0">Acknowledgement tracking starts when this announcement is published.</p>
                    @endif
                @elseif ($acknowledgement)
                    <p class="mb-0">Acknowledged {{ $acknowledgement->acknowledged_at->format('d M Y \a\t H:i') }}.</p>
                @else
                    <p>Please confirm that you have read and understood this notice.</p>
                    <form method="POST" action="{{ route('announcements.acknowledgements.store', $announcement) }}">
                        @csrf
                        <button class="btn btn-primary btn-sm" type="submit">Acknowledge this notice</button>
                    </form>
                @endcan
            </div>
        </section>
    @endif
    <article class="announcement-detail surface-panel">
        <div class="announcement-detail-meta">
            <span class="category-pill category-{{ Str::slug($announcement->category) }}">{{ $announcement->category }}</span>
            @if ($announcement->expires_at)
                <span>Expires {{ $announcement->expires_at->format('d M Y') }}</span>
            @endif
        </div>
        <div class="announcement-detail-content">{!! nl2br(e($announcement->content)) !!}</div>
        <footer class="announcement-detail-footer">
            <div class="profile-avatar profile-avatar-tiny">
                <span aria-hidden="true">{{ $announcement->author?->initials() ?: 'TB' }}</span>
            </div>
            <div>
                <strong>{{ $announcement->author?->name ?: 'TeamBoard' }}</strong>
                <span>{{ $announcement->published_at?->format('d M Y, H:i') ?: 'Not yet published' }}</span>
            </div>
        </footer>
    </article>
@endsection
