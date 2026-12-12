<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_an_employee_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Jordan Lee',
                'email' => 'jordan@example.test',
                'role' => User::ROLE_EMPLOYEE,
                'password' => 'employee-password-123',
                'password_confirmation' => 'employee-password-123',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'name' => 'Jordan Lee',
            'email' => 'jordan@example.test',
            'role' => User::ROLE_EMPLOYEE,
        ]);
    }

    public function test_account_creation_requires_matching_password_confirmation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Jordan Lee',
                'email' => 'jordan@example.test',
                'role' => User::ROLE_EMPLOYEE,
                'password' => 'employee-password-123',
                'password_confirmation' => 'a-different-password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'jordan@example.test']);
    }

    public function test_employee_cannot_access_administration_pages(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_administrator_can_update_an_account_without_changing_its_password(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = User::factory()->create([
            'email' => 'employee@example.test',
            'role' => User::ROLE_EMPLOYEE,
        ]);
        $originalPassword = $employee->password;

        $this->actingAs($admin)
            ->put(route('admin.users.update', $employee), [
                'name' => 'Updated Employee',
                'email' => 'employee@example.test',
                'role' => User::ROLE_EMPLOYEE,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $employee->refresh();
        $this->assertSame('Updated Employee', $employee->name);
        $this->assertSame($originalPassword, $employee->password);
    }

    public function test_administrator_cannot_demote_or_delete_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_EMPLOYEE,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasErrors('role');

        $this->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('account');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_admin_seeder_creates_an_administrator_with_a_configured_password(): void
    {
        config([
            'teamboard.admin.name' => 'Seeded Administrator',
            'teamboard.admin.email' => 'seeded-admin@example.test',
            'teamboard.admin.password' => 'secure-admin-password',
        ]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', 'seeded-admin@example.test')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('secure-admin-password', $admin->password));
    }
}
