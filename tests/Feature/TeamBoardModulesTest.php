<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\ChatConversation;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamBoardModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_an_announcement_and_notify_active_employees(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $inactiveEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'is_active' => false]);

        $this->actingAs($admin)
            ->post(route('admin.announcements.store'), [
                'title' => 'Office closure notice',
                'content' => 'The office will be closed on Friday.',
                'category' => 'Important',
                'status' => 'published',
                'published_at' => now()->subMinute()->format('Y-m-d\TH:i'),
                'expires_at' => '',
                'is_pinned' => '1',
            ])
            ->assertRedirect();

        $announcement = Announcement::firstOrFail();
        $this->assertTrue($announcement->is_pinned);
        $this->assertSame('published', $announcement->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'announcement.published',
            'subject_id' => $announcement->id,
        ]);
        Notification::assertSentTo($employee, AnnouncementPublished::class);
        Notification::assertNotSentTo($inactiveEmployee, AnnouncementPublished::class);
    }

    public function test_employees_can_read_published_announcements_but_not_drafts_or_admin_pages(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $published = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Published update',
            'content' => 'Visible to employees.',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $draft = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Private draft',
            'content' => 'Not visible to employees.',
            'category' => 'General',
            'status' => 'draft',
        ]);

        $this->actingAs($employee)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Published update')
            ->assertDontSee('Private draft');

        $this->get(route('announcements.show', $published))->assertOk();
        $this->get(route('announcements.show', $draft))->assertNotFound();
        $this->get(route('admin.announcements.create'))->assertForbidden();
    }

    public function test_announcement_page_loads_roles_once_for_all_permission_checks(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        Announcement::query()->create([
            'author_id' => $user->id,
            'title' => 'Published update',
            'content' => 'Visible to employees.',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $roleQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$roleQueries): void {
            if (str_contains($query->sql, 'role_user')) {
                $roleQueries++;
            }
        });

        $this->actingAs($user)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Published update');

        $this->assertSame(1, $roleQueries);
    }

    public function test_document_upload_is_private_and_download_requires_authentication(): void
    {
        Storage::fake('private');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.documents.store'), [
                'title' => 'Staff handbook',
                'description' => 'Current employee handbook.',
                'category' => 'People',
                'file' => UploadedFile::fake()->create('staff-handbook.pdf', 16, 'application/pdf'),
            ])
            ->assertRedirect(route('documents.index'));

        $document = Document::firstOrFail();
        Storage::disk('private')->assertExists($document->path);

        $this->get(route('documents.download', $document))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('documents.index'))
            ->assertOk()
            ->assertSee('aria-label="Download Staff handbook"', false)
            ->assertSee('aria-label="Delete Staff handbook"', false);

        auth()->logout();
        $this->get(route('documents.download', $document))->assertRedirect(route('login'));
    }

    public function test_admin_can_upload_and_download_an_audio_document(): void
    {
        Storage::fake('private');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sampleAudio = file_get_contents(database_path('seeders/files/teamboard-sample-audio.wav'));
        $this->assertIsString($sampleAudio);

        $this->actingAs($admin)
            ->post(route('admin.documents.store'), [
                'title' => 'Team introduction audio',
                'description' => 'A sample audio file for the document library.',
                'category' => 'General',
                'file' => UploadedFile::fake()->createWithContent('team-introduction.wav', $sampleAudio),
            ])
            ->assertRedirect(route('documents.index'));

        $document = Document::query()->where('title', 'Team introduction audio')->firstOrFail();
        $this->assertSame('wav', $document->extension);
        Storage::disk('private')->assertExists($document->path);

        $this->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Team introduction audio')
            ->assertSee('file-type-audio', false)
            ->assertSee('aria-label="Download Team introduction audio"', false);

        $this->get(route('documents.download', $document))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_document_upload_rejects_disallowed_mime_types(): void
    {
        Storage::fake('private');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->from(route('admin.documents.create'))
            ->post(route('admin.documents.store'), [
                'title' => 'Unexpected file',
                'description' => '',
                'category' => 'General',
                'file' => UploadedFile::fake()->create('payload.pdf', 10, 'text/plain'),
            ])
            ->assertRedirect(route('admin.documents.create'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_department_cannot_be_deleted_while_employees_are_assigned(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $department = Department::create(['name' => 'Operations']);
        User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
        ]);

        $this->actingAs($admin)
            ->from(route('departments.show', $department))
            ->delete(route('admin.departments.destroy', $department))
            ->assertRedirect(route('departments.show', $department))
            ->assertSessionHasErrors('department');

        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }

    public function test_department_detail_lists_only_active_employees(): void
    {
        $department = Department::create([
            'name' => 'People',
            'description' => 'People and culture.',
        ]);
        $activeEmployee = User::factory()->create([
            'name' => 'Active Employee',
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
        ]);
        $inactiveEmployee = User::factory()->create([
            'name' => 'Inactive Employee',
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
            'is_active' => false,
        ]);

        $this->actingAs($activeEmployee)
            ->get(route('departments.show', $department))
            ->assertOk()
            ->assertSee('People and culture.')
            ->assertSee('Active Employee')
            ->assertDontSee('Inactive Employee');
    }

    public function test_employees_can_mark_their_notifications_as_read(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $otherEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $announcement = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Office update',
            'content' => 'The office will open at 9am.',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $employee->notify(new AnnouncementPublished($announcement));
        $employee->notify(new AnnouncementPublished($announcement));
        $otherEmployee->notify(new AnnouncementPublished($announcement));
        $notification = $employee->notifications()->firstOrFail();
        $otherNotification = $otherEmployee->notifications()->firstOrFail();

        $this->actingAs($employee)
            ->patch(route('notifications.read', $notification->id))
            ->assertRedirect(route('announcements.show', $announcement));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->patch(route('notifications.read-all'))
            ->assertSessionHas('status', 'All notifications were marked as read.');
        $this->assertSame(0, $employee->unreadNotifications()->count());
        $this->assertNull($otherNotification->fresh()->read_at);

        $this->actingAs($otherEmployee)
            ->patch(route('notifications.read', $notification->id))
            ->assertNotFound();
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_inactive_accounts_cannot_sign_in(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => false,
            'password' => Hash::make('employee-password-123'),
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'employee-password-123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_employee_dashboard_directory_and_profile_pages_render(): void
    {
        $department = Department::create(['name' => 'People']);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
            'job_title' => 'Analyst',
        ]);

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome')
            ->assertSee('Team sizes')
            ->assertSee('Recent conversations')
            ->assertSee('data-sidebar-scroll', false)
            ->assertSee('aria-label="Messages"', false)
            ->assertSee('aria-label="Account options for '.$employee->name.'"', false)
            ->assertSee('account-dropdown', false)
            ->assertSee('Sign out')
            ->assertSee('class="ui-icon"', false);

        $this->get(route('employees.index'))->assertOk()->assertSee($employee->name);
        $this->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee('Analyst')
            ->assertDontSee('aria-label="Send message to '.$employee->name.'"', false);
        $this->get(route('departments.index'))->assertOk()->assertSee('People');
        $this->get(route('profile.edit'))->assertOk()->assertSee('Change password');
    }

    public function test_employee_profile_can_open_a_direct_message_to_an_active_colleague(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $colleague = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'phone' => '+237 555 123 456',
        ]);

        $this->actingAs($viewer)
            ->get(route('employees.show', $colleague))
            ->assertOk()
            ->assertSee('href="tel:+237555123456"', false)
            ->assertSee('action="'.route('chat.direct').'"', false)
            ->assertSee('name="recipient_id" value="'.$colleague->id.'"', false)
            ->assertSee('aria-label="Send message to '.$colleague->name.'"', false);
    }

    public function test_dashboard_lists_recent_conversations_and_department_headcounts(): void
    {
        $department = Department::create(['name' => 'Operations']);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
        ]);
        $colleague = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
        ]);
        $conversation = ChatConversation::query()->create([
            'created_by_id' => $employee->id,
            'type' => 'direct',
            'direct_key' => min($employee->id, $colleague->id).':'.max($employee->id, $colleague->id),
        ]);
        $conversation->participants()->attach([
            $employee->id => ['last_read_at' => now()],
            $colleague->id => ['last_read_at' => null],
        ]);
        $conversation->messages()->create([
            'sender_id' => $colleague->id,
            'body' => 'Quick check-in from the operations team.',
        ]);

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Operations')
            ->assertSee('aria-valuenow="2"', false)
            ->assertSee('Recent conversations')
            ->assertSee($colleague->name)
            ->assertSee('Quick check-in from the operations team.');
    }
}
