<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoOrganisationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_repeatable_and_does_not_reset_existing_passwords(): void
    {
        Storage::fake('private');
        config([
            'teamboard.admin.name' => 'Development Administrator',
            'teamboard.admin.email' => 'admin@teamboard.demo.local',
            'teamboard.admin.password' => 'Initial-admin-password-123',
            'teamboard.demo.password' => 'Initial-demo-password-123',
        ]);

        Storage::disk('private')->put('profile-photos/aisha-custom.png', 'Existing uploaded photo');
        $existingEmployee = User::factory()->create([
            'name' => 'Aisha Bello',
            'email' => 'aisha.bello@teamboard.demo',
            'role' => User::ROLE_EMPLOYEE,
            'password' => 'Existing-employee-password-123',
            'photo_path' => 'profile-photos/aisha-custom.png',
        ]);
        $existingAdministrator = User::factory()->create([
            'name' => 'Vuyof Bless',
            'email' => 'vuyof.bless@teamboard.demo',
            'role' => User::ROLE_ADMIN,
            'password' => 'Existing-extra-admin-password-123',
        ]);

        $this->seed();

        $admin = User::query()->where('email', 'admin@teamboard.demo.local')->firstOrFail();
        $employee = User::query()->where('email', 'avery.cole@teamboard.demo')->firstOrFail();
        $this->assertTrue(Hash::check('Initial-admin-password-123', $admin->password));
        $this->assertTrue(Hash::check('Initial-demo-password-123', $employee->password));
        $this->assertTrue(Hash::check('Existing-employee-password-123', $existingEmployee->fresh()->password));
        $this->assertTrue(Hash::check('Existing-extra-admin-password-123', $existingAdministrator->fresh()->password));
        $this->assertDatabaseCount('users', 46);
        $this->assertDatabaseCount('departments', 7);
        $this->assertDatabaseCount('announcements', 6);
        $this->assertDatabaseCount('events', 4);
        $this->assertDatabaseCount('documents', 8);
        $this->assertDatabaseHas('documents', ['extension' => 'pdf', 'title' => 'Sample policy document (PDF)']);
        $this->assertDatabaseHas('documents', ['extension' => 'wav', 'title' => 'Sample welcome tone (audio)']);

        $additionalAdministrators = [
            'anye.wencelaus@teamboard.demo' => 'Anye Wencelaus',
            'ankain.lesly@teamboard.demo' => 'Ankain Lesly',
            'cho.blaise@teamboard.demo' => 'Cho Blaise',
            'chung.collins@teamboard.demo' => 'Chung Collins',
            'vuyof.bless@teamboard.demo' => 'Vuyof Bless',
        ];

        foreach ($additionalAdministrators as $email => $name) {
            $additionalAdministrator = User::query()->where('email', $email)->firstOrFail();
            $this->assertSame($name, $additionalAdministrator->name);
            $this->assertTrue($additionalAdministrator->isAdmin());
            $this->assertTrue($additionalAdministrator->hasRole('system-administrator'));

            if ($email !== $existingAdministrator->email) {
                $this->assertTrue(Hash::check('Initial-admin-password-123', $additionalAdministrator->password));
            }
        }

        $administrators = User::query()->where('role', User::ROLE_ADMIN)->get();
        $this->assertCount(6, $administrators);
        foreach ($administrators as $administrator) {
            $this->assertSame(100, $administrator->profileCompleteness());
            Storage::disk('private')->assertExists($administrator->photo_path);
        }

        $avatarUsers = User::employees()
            ->where('email', 'like', '%@teamboard.demo')
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(30)
            ->get();
        $this->assertCount(30, $avatarUsers->filter(fn (User $user): bool => filled($user->photo_path)));
        $this->assertSame('profile-photos/aisha-custom.png', $existingEmployee->fresh()->photo_path);
        Storage::disk('private')->assertExists('profile-photos/aisha-custom.png');
        Storage::disk('private')->assertExists($admin->fresh()->photo_path);
        $this->assertStringContainsString(
            '<svg',
            Storage::disk('private')->get($admin->fresh()->photo_path),
        );
        $this->actingAs($admin)
            ->get(route('employees.photo', $admin))
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml');
        $this->assertCount(35, Storage::disk('private')->allFiles('demo/avatars'));
        Storage::disk('private')->assertExists('demo/sample-policy-document-pdf.pdf');
        Storage::disk('private')->assertExists('demo/sample-welcome-tone-audio.wav');

        $counts = [
            'users' => User::count(),
            'departments' => Department::count(),
            'announcements' => Announcement::count(),
            'events' => Event::count(),
            'documents' => Document::count(),
            'notifications' => DB::table('notifications')->count(),
            'activity_logs' => DB::table('activity_logs')->count(),
        ];

        config([
            'teamboard.admin.password' => 'Changed-admin-password-456',
            'teamboard.demo.password' => 'Changed-demo-password-456',
        ]);

        $this->seed();

        $this->assertSame($counts['users'], User::count());
        $this->assertSame($counts['departments'], Department::count());
        $this->assertSame($counts['announcements'], Announcement::count());
        $this->assertSame($counts['events'], Event::count());
        $this->assertSame($counts['documents'], Document::count());
        $this->assertSame($counts['notifications'], DB::table('notifications')->count());
        $this->assertSame($counts['activity_logs'], DB::table('activity_logs')->count());
        $this->assertTrue(Hash::check('Initial-admin-password-123', $admin->fresh()->password));
        $this->assertTrue(Hash::check('Initial-demo-password-123', $employee->fresh()->password));
        $this->assertTrue(Hash::check('Existing-extra-admin-password-123', $existingAdministrator->fresh()->password));
        $this->assertCount(35, Storage::disk('private')->allFiles('demo/avatars'));
    }
}
