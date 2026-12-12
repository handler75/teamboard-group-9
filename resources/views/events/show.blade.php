@extends('layouts.app')

@section('title', $event->title)
@section('breadcrumb')
    <a href="{{ route('events.index') }}">Events</a>
    <span aria-hidden="true">/</span>
    {{ Str::limit($event->title, 36) }}
@endsection
@section('eyebrow', $event->category)
@section('heading', $event->title)
@section('description', $event->starts_at->format('l, d F Y · H:i').'–'.$event->ends_at->format('H:i'))

@section('page_actions')
    @can('manage-events')
        <a class="btn btn-outline-secondary" href="{{ route('admin.events.edit', $event) }}">Edit event</a>
    @endcan
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="event-detail-grid">
        <article class="event-detail surface-panel">
            <div class="event-detail-banner category-{{ Str::slug($event->category) }}">
                <span class="event-detail-date">{{ $event->starts_at->format('D, d M Y') }}</span>
                <span>{{ $event->starts_at->format('H:i') }}–{{ $event->ends_at->format('H:i') }}</span>
            </div>
            <div class="surface-panel-body">
                @if ($event->description)
                    <div class="event-description">{{ $event->description }}</div>
                @else
                    <p class="text-secondary mb-0">Join colleagues for this company event.</p>
                @endif
                <dl class="event-detail-meta">
                    <div><dt>Location</dt><dd>{{ $event->location ?: 'To be announced' }}</dd></div>
                    <div><dt>Category</dt><dd><span class="category-pill category-{{ Str::slug($event->category) }}">{{ $event->category }}</span></dd></div>
                    <div><dt>Organised by</dt><dd>{{ $event->creator?->name ?: 'TeamBoard' }}</dd></div>
                    <div><dt>Attendance</dt><dd>{{ $event->attendees_count }} {{ Str::plural('employee', $event->attendees_count) }} attending</dd></div>
                </dl>
            </div>
        </article>

        <aside class="surface-panel event-rsvp-panel" aria-labelledby="event-rsvp-heading">
            <div class="surface-panel-header"><h2 id="event-rsvp-heading">Your attendance</h2></div>
            <div class="surface-panel-body">
                @if (auth()->user()->isEmployee() && $event->ends_at->isFuture())
                    <p class="text-secondary small">Let colleagues know whether you plan to attend.</p>
                    <form method="POST" action="{{ route('events.rsvp', $event) }}" class="event-rsvp-actions">
                        @csrf
                        <input type="hidden" name="status" value="{{ \App\Models\EventRsvp::STATUS_ATTENDING }}">
                        <button class="btn btn-primary" type="submit">{{ $rsvp?->status === \App\Models\EventRsvp::STATUS_ATTENDING ? 'Update: attending' : 'I will attend' }}</button>
                    </form>
                    <form method="POST" action="{{ route('events.rsvp', $event) }}" class="event-rsvp-actions">
                        @csrf
                        <input type="hidden" name="status" value="{{ \App\Models\EventRsvp::STATUS_NOT_ATTENDING }}">
                        <button class="btn btn-outline-secondary" type="submit">{{ $rsvp?->status === \App\Models\EventRsvp::STATUS_NOT_ATTENDING ? 'Update: not attending' : 'I cannot attend' }}</button>
                    </form>
                    @if ($rsvp)
                        <p class="text-secondary small mt-3 mb-0">Last updated {{ $rsvp->responded_at->diffForHumans() }}.</p>
                    @endif
                @elseif ($event->ends_at->isPast())
                    <p class="text-secondary mb-0">This event has ended. RSVP registration is closed.</p>
                @else
                    <p class="text-secondary mb-0">RSVP registration is available to employees.</p>
                @endif
            </div>
        </aside>
    </div>

    @can('manage-events')
        <form class="mt-4" method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Delete this event? This will also remove employee RSVPs.');">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger btn-sm" type="submit">Delete event</button>
        </form>
    @endcan
@endsection
