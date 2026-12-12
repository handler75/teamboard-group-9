@extends('layouts.app')

@section('title', 'Events')
@section('breadcrumb', 'Events')
@section('eyebrow', 'Company calendar')
@section('heading', 'Events')
@section('description', 'See what is happening across TeamBoard and register your attendance.')

@section('page_actions')
    @can('manage-events')
        <a class="btn btn-primary" href="{{ route('admin.events.create') }}">Create event</a>
    @endcan
@endsection

@section('content')
    <div class="event-view-toolbar">
        <nav class="event-view-switch" aria-label="Choose event view">
            <a class="{{ $viewMode === 'list' ? 'is-active' : '' }}" href="{{ route('events.index', ['view' => 'list']) }}" @if ($viewMode === 'list') aria-current="page" @endif>Upcoming list</a>
            <a class="{{ $viewMode === 'calendar' ? 'is-active' : '' }}" href="{{ route('events.index', ['view' => 'calendar', 'month' => $month->format('Y-m')]) }}" @if ($viewMode === 'calendar') aria-current="page" @endif>Calendar</a>
        </nav>

        @if ($viewMode === 'calendar')
            <div class="calendar-month-navigation">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('events.index', ['view' => 'calendar', 'month' => $previousMonth]) }}" aria-label="Previous month">Previous</a>
                <h2 class="calendar-month-title">{{ $month->format('F Y') }}</h2>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('events.index', ['view' => 'calendar', 'month' => $nextMonth]) }}" aria-label="Next month">Next</a>
            </div>
        @endif
    </div>

    @if ($viewMode === 'calendar')
        <section class="calendar-panel surface-panel" aria-label="Events calendar for {{ $month->format('F Y') }}">
            <div class="calendar-weekdays" role="row">
                @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $weekday)
                    <div class="calendar-weekday" role="columnheader">{{ $weekday }}</div>
                @endforeach
            </div>
            <div class="calendar-grid" role="grid" aria-label="{{ $month->format('F Y') }}">
                @foreach ($calendarDays as $calendarDay)
                    <div class="calendar-day {{ $calendarDay['isCurrentMonth'] ? '' : 'is-outside-month' }}" role="gridcell" aria-label="{{ $calendarDay['date']->format('l, F j') }}">
                        <time class="calendar-day-number" datetime="{{ $calendarDay['date']->toDateString() }}">{{ $calendarDay['date']->format('j') }}</time>
                        <div class="calendar-day-events">
                            @foreach ($calendarDay['events']->take(3) as $event)
                                <a class="calendar-event category-{{ Str::slug($event->category) }}" href="{{ route('events.show', $event) }}" title="{{ $event->title }}">
                                    <span>{{ $event->starts_at->format('H:i') }}</span>
                                    <strong>{{ $event->title }}</strong>
                                </a>
                            @endforeach
                            @if ($calendarDay['events']->count() > 3)
                                <span class="calendar-more">+{{ $calendarDay['events']->count() - 3 }} more</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($calendarDays->every(fn (array $day): bool => $day['events']->isEmpty()))
                <div class="empty-state compact-empty">
                    <h2 class="h6">No events this month</h2>
                    <p class="text-secondary mb-0">New company events will appear on the calendar.</p>
                </div>
            @endif
        </section>
    @elseif ($events->isNotEmpty())
        <section class="event-list" aria-label="Upcoming events">
            @foreach ($events as $event)
                @php($rsvp = $event->rsvps->first())
                <article class="event-card surface-panel">
                    <div class="event-date-block">
                        <span>{{ $event->starts_at->format('M') }}</span>
                        <strong>{{ $event->starts_at->format('d') }}</strong>
                        <span>{{ $event->starts_at->format('D') }}</span>
                    </div>
                    <div class="event-card-content">
                        <div class="event-card-topline">
                            <span class="category-pill category-{{ Str::slug($event->category) }}">{{ $event->category }}</span>
                            @if ($rsvp)
                                <span class="status-badge {{ $rsvp->status === \App\Models\EventRsvp::STATUS_ATTENDING ? 'status-active' : 'status-inactive' }}">{{ $rsvp->status === \App\Models\EventRsvp::STATUS_ATTENDING ? 'Attending' : 'Not attending' }}</span>
                            @endif
                        </div>
                        <h2><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h2>
                        <p>{{ Str::limit($event->description ?: 'Join colleagues for this company event.', 160) }}</p>
                        <div class="event-card-meta">
                            <span>{{ $event->starts_at->format('D, d M · H:i') }}–{{ $event->ends_at->format('H:i') }}</span>
                            @if ($event->location)<span>{{ $event->location }}</span>@endif
                            <span>{{ $event->attendees_count }} {{ Str::plural('attendee', $event->attendees_count) }}</span>
                        </div>
                    </div>
                    <a class="event-card-link" href="{{ route('events.show', $event) }}">View event<span class="visually-hidden">: {{ $event->title }}</span></a>
                </article>
            @endforeach
        </section>
        @if ($events->hasPages())
            <div class="surface-panel mt-3 p-3">{{ $events->links() }}</div>
        @endif
    @else
        <div class="empty-state surface-panel">
            <span class="empty-state-mark" aria-hidden="true">E</span>
            <h2 class="h6">No upcoming events</h2>
            <p class="text-secondary mb-0">Check back later for company gatherings and important dates.</p>
        </div>
    @endif
@endsection
