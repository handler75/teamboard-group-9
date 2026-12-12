<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('teamboard.admin.password');

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException(
                'Set TEAMBOARD_ADMIN_PASSWORD to at least 12 characters before seeding the administrator.'
            );
        }

        $admin = User::firstOrCreate(
            ['email' => config('teamboard.admin.email')],
            [
                'name' => config('teamboard.admin.name'),
                'password' => $password,
                'role' => User::ROLE_ADMIN,
            ],
        );

        if (! $admin->isAdmin()) {
            throw new RuntimeException(
                'The configured administrator email already belongs to an employee. Choose an unused TEAMBOARD_ADMIN_EMAIL.'
            );
        }

        $systemAdministratorRoleId = Role::query()->where('slug', 'system-administrator')->value('id');

        if ($systemAdministratorRoleId !== null) {
            $admin->roles()->syncWithoutDetaching([$systemAdministratorRoleId]);
        }
    }
}
