<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
        });

        $now = now();
        $roles = [
            ['slug' => 'system-administrator', 'name' => 'System Administrator'],
            ['slug' => 'hr-manager', 'name' => 'HR Manager'],
            ['slug' => 'department-manager', 'name' => 'Department Manager'],
            ['slug' => 'communications-editor', 'name' => 'Communications Editor'],
            ['slug' => 'document-manager', 'name' => 'Document Manager'],
            ['slug' => 'employee', 'name' => 'Employee'],
        ];

        DB::table('roles')->insert(array_map(
            fn (array $role): array => [...$role, 'created_at' => $now, 'updated_at' => $now],
            $roles,
        ));

        $roleIds = DB::table('roles')->pluck('id', 'slug');
        DB::table('users')->orderBy('id')->select(['id', 'role'])->chunkById(100, function ($users) use ($roleIds): void {
            foreach ($users as $user) {
                $roleSlug = $user->role === 'admin' ? 'system-administrator' : 'employee';
                DB::table('role_user')->insertOrIgnore([
                    'role_id' => $roleIds[$roleSlug],
                    'user_id' => $user->id,
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
    }
};
