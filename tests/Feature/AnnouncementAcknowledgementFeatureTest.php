<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AnnouncementAcknowledgement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementAcknowledgementFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_require_acknowledgement_and_employee_can_acknowledge_once(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($admin)
            ->get(route('admin.announcements.create'))
            ->assertOk()
            ->assertSee('Require employees to acknowledge this announcement');

        $this->post(route('admin.announcements.store'), [
            'title' => 'Updated safety policy',
            'content' => 'Please review the new safety policy.',
            'category' => 'Important',
            'status' => 'published',
            'published_at' => now()->subMinute()->format('Y-m-d\TH:i'),
            'expires_at' => '',
            'is_pinned' => '0',
            'requires_acknowledgement' => '1',
        ])
            ->assertRedirect();

        $announcement = Announcement::firstOrFail();
        $this->assertTrue($announcement->requires_acknowledgement);

        $this->actingAs($employee)
            ->from(route('announcements.show', $announcement))
            ->post(route('announcements.acknowledgements.store', $announcement))
            ->assertRedirect(route('announcements.show', $announcement));

        $acknowledgement = AnnouncementAcknowledgement::firstOrFail();
        $this->assertDatabaseHas('announcement_acknowledgements', [
            'announcement_id' => $announcement->id,
            'user_id' => $employee->id,
        ]);

        $this->post(route('announcements.acknowledgements.store', $announcement))
            ->assertRedirect(route('announcements.show', $announcement));

        $this->assertDatabaseCount('announcement_acknowledgements', 1);
        $this->assertNotNull($acknowledgement->fresh()->acknowledged_at);
    }

    public function test_employee_dashboard_shows_only_unacknowledged_required_notices(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $outstanding = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Outstanding notice',
            'content' => 'Read this notice.',
            'category' => 'Important',
            'status' => 'published',
            'published_at' => now()->subMinute(),
            'requires_acknowledgement' => true,
        ]);
        $acknowledged = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Completed notice',
            'content' => 'Already read.',
            'category' => 'Important',
            'status' => 'published',
            'published_at' => now()->subMinute(),
            'requires_acknowledgement' => true,
        ]);
        AnnouncementAcknowledgement::create([
            'announcement_id' => $acknowledged->id,
            'user_id' => $employee->id,
            'acknowledged_at' => now(),
        ]);

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($outstanding->title)
            ->assertViewHas('outstandingAcknowledgements', fn ($notices) => $notices->contains('id', $outstanding->id)
                && ! $notices->contains('id', $acknowledged->id));
    }

    public function test_administrator_sees_active_employee_acknowledgement_statistics(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'is_active' => false]);
        $announcement = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Required handbook notice',
            'content' => 'Review the handbook.',
            'category' => 'People',
            'status' => 'published',
            'published_at' => now()->subMinute(),
            'requires_acknowledgement' => true,
        ]);
        AnnouncementAcknowledgement::create([
            'announcement_id' => $announcement->id,
            'user_id' => $employee->id,
            'acknowledged_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertSee('1 of 2 active employees acknowledged this notice.');
    }

    public function test_employees_cannot_acknowledge_drafts_or_not_required_notices(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $draft = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Draft notice',
            'content' => 'Not published.',
            'category' => 'General',
            'status' => 'draft',
            'requires_acknowledgement' => true,
        ]);
        $optional = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Optional notice',
            'content' => 'No acknowledgement requested.',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->actingAs($employee)
            ->post(route('announcements.acknowledgements.store', $draft))
            ->assertNotFound();
        $this->post(route('announcements.acknowledgements.store', $optional))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('announcements.acknowledgements.store', $optional))
            ->assertForbidden();

        $this->assertDatabaseCount('announcement_acknowledgements', 0);
    }
}
