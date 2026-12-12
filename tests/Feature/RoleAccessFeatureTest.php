<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Document;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleAccessFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_and_communications_roles_receive_only_their_management_access(): void
    {
        $hrManager = $this->userWithRoles([User::ROLE_HR_MANAGER]);
        $communicationsEditor = $this->userWithRoles([User::ROLE_COMMUNICATIONS_EDITOR]);

        $this->actingAs($hrManager)
            ->get(route('admin.employees.create'))
            ->assertOk();
        $this->get(route('admin.departments.create'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.announcements.create'))->assertForbidden();

        $this->actingAs($communicationsEditor)
            ->get(route('admin.announcements.create'))
            ->assertOk();
        $this->get(route('admin.events.create'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.employees.create'))->assertForbidden();
    }

    public function test_document_manager_can_manage_documents_but_cannot_manage_user_accounts(): void
    {
        Storage::fake('private');
        $department = Department::create(['name' => 'Research']);
        $documentManager = $this->userWithRoles([User::ROLE_DOCUMENT_MANAGER]);

        $this->actingAs($documentManager)
            ->post(route('admin.documents.store'), [
                'title' => 'Research guide',
                'category' => 'Knowledge',
                'visibility' => Document::VISIBILITY_COMPANY,
                'description' => 'Approved internal guidance.',
                'file' => UploadedFile::fake()->createWithContent('research.txt', 'Safe internal text.'),
            ])
            ->assertRedirect(route('documents.index'));

        $document = Document::firstOrFail();
        Storage::disk('private')->assertExists($document->path);
        $this->assertModelExists($document);

        $this->get(route('admin.documents.edit', $document))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();

        $hrManager = $this->userWithRoles([User::ROLE_HR_MANAGER], $department);
        $this->actingAs($hrManager)
            ->post(route('admin.documents.store'), [
                'title' => 'Restricted attempt',
                'category' => 'Policy',
                'visibility' => Document::VISIBILITY_COMPANY,
                'file' => UploadedFile::fake()->createWithContent('policy.txt', 'Policy.'),
            ])
            ->assertForbidden();
    }

    public function test_department_manager_can_manage_their_team_but_not_another_department(): void
    {
        $operations = Department::create(['name' => 'Operations']);
        $finance = Department::create(['name' => 'Finance']);
        $manager = $this->userWithRoles([User::ROLE_DEPARTMENT_MANAGER], $operations);
        $teamMember = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $operations->id,
            'reports_to_id' => $manager->id,
        ]);
        $unrelatedEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $finance->id,
        ]);

        $this->actingAs($manager)
            ->get(route('departments.team', $operations))
            ->assertOk();
        $this->get(route('departments.team', $finance))->assertForbidden();

        $this->put(route('departments.team.update', [$operations, $teamMember]), [
            'job_title' => 'Operations Specialist',
            'phone' => '+1 555 0100',
            'reports_to_id' => $manager->id,
        ])->assertRedirect(route('departments.team', $operations));

        $this->assertDatabaseHas('users', [
            'id' => $teamMember->id,
            'job_title' => 'Operations Specialist',
            'reports_to_id' => $manager->id,
        ]);

        $this->put(route('departments.team.update', [$operations, $unrelatedEmployee]), [
            'job_title' => 'Unauthorized edit',
            'phone' => '',
            'reports_to_id' => '',
        ])->assertNotFound();
    }

    public function test_user_can_hold_multiple_roles_without_gaining_system_administrator_access(): void
    {
        $user = $this->userWithRoles([User::ROLE_HR_MANAGER, User::ROLE_COMMUNICATIONS_EDITOR]);

        $this->assertTrue($user->hasRole(User::ROLE_HR_MANAGER));
        $this->assertTrue($user->hasRole(User::ROLE_COMMUNICATIONS_EDITOR));
        $this->assertTrue($user->hasRole(User::ROLE_EMPLOYEE));
        $this->assertFalse($user->can('manage-users'));
        $this->assertSame(3, $user->roles()->count());
    }

    public function test_system_administrator_can_assign_multiple_roles_to_a_new_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Taylor Rivera',
                'email' => 'taylor.rivera@example.test',
                'roles' => [User::ROLE_HR_MANAGER, User::ROLE_COMMUNICATIONS_EDITOR],
                'password' => 'strong-new-password-123',
                'password_confirmation' => 'strong-new-password-123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $newUser = User::query()->where('email', 'taylor.rivera@example.test')->firstOrFail();
        $this->assertTrue($newUser->hasRole(User::ROLE_EMPLOYEE));
        $this->assertTrue($newUser->hasRole(User::ROLE_HR_MANAGER));
        $this->assertTrue($newUser->hasRole(User::ROLE_COMMUNICATIONS_EDITOR));
        $this->assertFalse($newUser->isAdmin());
    }

    public function test_employee_profile_update_cannot_escalate_user_roles(): void
    {
        $employee = $this->userWithRoles([]);

        $this->actingAs($employee)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => $employee->name,
                'email' => $employee->email,
                'role' => User::ROLE_ADMIN,
                'roles' => ['system-administrator'],
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertFalse($employee->fresh()->isAdmin());
        $this->assertDatabaseMissing('role_user', [
            'user_id' => $employee->id,
            'role_id' => Role::where('slug', 'system-administrator')->value('id'),
        ]);
    }

    public function test_department_documents_are_only_listed_and_downloaded_by_that_department(): void
    {
        Storage::fake('private');
        $engineering = Department::create(['name' => 'Engineering']);
        $finance = Department::create(['name' => 'Finance']);
        $document = Document::create([
            'title' => 'Engineering runbook',
            'category' => 'Knowledge',
            'visibility' => Document::VISIBILITY_DEPARTMENT,
            'path' => 'private/engineering.txt',
            'original_name' => 'engineering.txt',
            'extension' => 'txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 12,
        ]);
        $document->departments()->attach($engineering);
        Storage::disk('private')->put($document->path, 'Private guide');

        $engineeringEmployee = $this->userWithRoles([], $engineering);
        $financeEmployee = $this->userWithRoles([], $finance);

        $this->actingAs($engineeringEmployee)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Engineering runbook');
        $this->get(route('documents.download', $document))->assertOk();

        $this->actingAs($financeEmployee)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertDontSee('Engineering runbook');
        $this->get(route('documents.download', $document))->assertNotFound();

        $documentManager = $this->userWithRoles([User::ROLE_DOCUMENT_MANAGER], $finance);
        $this->actingAs($documentManager)
            ->get(route('documents.download', $document))
            ->assertNotFound();

        $administrator = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($administrator)
            ->get(route('documents.download', $document))
            ->assertOk();
    }

    public function test_dashboard_hides_documents_outside_the_users_department(): void
    {
        Storage::fake('private');
        $engineering = Department::create(['name' => 'Engineering']);
        $finance = Department::create(['name' => 'Finance']);
        $privateDocument = Document::create([
            'title' => 'Finance-only forecast',
            'category' => 'Policy',
            'visibility' => Document::VISIBILITY_DEPARTMENT,
            'path' => 'private/forecast.txt',
            'original_name' => 'forecast.txt',
            'extension' => 'txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 12,
        ]);
        $privateDocument->departments()->attach($finance);
        $companyDocument = Document::create([
            'title' => 'Company-wide handbook',
            'category' => 'Policy',
            'visibility' => Document::VISIBILITY_COMPANY,
            'path' => 'private/handbook.txt',
            'original_name' => 'handbook.txt',
            'extension' => 'txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 12,
        ]);
        Storage::disk('private')->put($companyDocument->path, 'Company guide');

        $employee = $this->userWithRoles([], $engineering);

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Finance-only forecast')
            ->assertSee('Company-wide handbook');
    }

    private function userWithRoles(array $roles, ?Department $department = null): User
    {
        $user = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department?->id,
        ]);
        $user->syncRoleSlugs(array_values(array_unique([...$roles, User::ROLE_EMPLOYEE])));

        return $user;
    }
}
