<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_event_and_the_calendar_lists_it(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $startsAt = now()->addDays(3)->startOfHour();
        $endsAt = $startsAt->copy()->addHour();

        $this->actingAs($admin)
            ->get(route('admin.events.create'))
            ->assertOk()
            ->assertSee('Create an event');

        $this->post(route('admin.events.store'), [
            'title' => 'Team planning session',
            'description' => 'Quarterly planning for all teams.',
            'category' => 'People',
            'location' => 'Room 4',
            'starts_at' => $startsAt->format('Y-m-d\TH:i'),
            'ends_at' => $endsAt->format('Y-m-d\TH:i'),
        ])
            ->assertRedirect();

        $event = Event::firstOrFail();
        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Team planning session')
            ->assertSee('RSVP registration is available to employees.');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'event.created',
            'subject_id' => $event->id,
        ]);
        $this->get(route('events.index', [
            'view' => 'calendar',
            'month' => $startsAt->format('Y-m'),
        ]))
            ->assertOk()
            ->assertSee('Team planning session');
    }

    public function test_employees_can_register_and_update_an_event_rsvp(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $event = Event::create([
            'title' => 'Learning hour',
            'category' => 'Learning',
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHour(),
        ]);

        $this->actingAs($employee)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('I will attend');

        $this->post(route('events.rsvp', $event), ['status' => EventRsvp::STATUS_ATTENDING])
            ->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('event_rsvps', [
            'event_id' => $event->id,
            'user_id' => $employee->id,
            'status' => EventRsvp::STATUS_ATTENDING,
        ]);

        $this->post(route('events.rsvp', $event), ['status' => EventRsvp::STATUS_NOT_ATTENDING])
            ->assertRedirect(route('events.show', $event));

        $this->assertDatabaseCount('event_rsvps', 1);
        $this->assertDatabaseHas('event_rsvps', [
            'event_id' => $event->id,
            'user_id' => $employee->id,
            'status' => EventRsvp::STATUS_NOT_ATTENDING,
        ]);
    }

    public function test_employee_cannot_manage_events_or_register_after_an_event_ends(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $event = Event::create([
            'title' => 'Past event',
            'category' => 'General',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);

        $this->actingAs($employee)
            ->post(route('admin.events.store'), [])
            ->assertForbidden();

        $this->post(route('events.rsvp', $event), ['status' => EventRsvp::STATUS_ATTENDING])
            ->assertNotFound();

        $this->assertDatabaseCount('event_rsvps', 0);
    }

    public function test_event_end_must_be_after_its_start(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $startsAt = now()->addDays(2);

        $this->actingAs($admin)
            ->from(route('admin.events.create'))
            ->post(route('admin.events.store'), [
                'title' => 'Invalid event',
                'category' => 'General',
                'starts_at' => $startsAt->format('Y-m-d\TH:i'),
                'ends_at' => $startsAt->copy()->subHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('admin.events.create'))
            ->assertSessionHasErrors('ends_at');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_admin_can_update_and_delete_an_event(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $event = Event::create([
            'title' => 'Original event',
            'category' => 'General',
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHour(),
        ]);
        $startsAt = now()->addDays(4);
        $endsAt = $startsAt->copy()->addHours(2);

        $this->actingAs($admin)
            ->put(route('admin.events.update', $event), [
                'title' => 'Updated event',
                'description' => 'An updated event description.',
                'category' => 'Social',
                'location' => 'Atrium',
                'starts_at' => $startsAt->format('Y-m-d\TH:i'),
                'ends_at' => $endsAt->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Updated event',
            'location' => 'Atrium',
        ]);

        $this->delete(route('admin.events.destroy', $event))
            ->assertRedirect(route('events.index'));

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'event.deleted',
            'subject_id' => $event->id,
        ]);
    }
}
