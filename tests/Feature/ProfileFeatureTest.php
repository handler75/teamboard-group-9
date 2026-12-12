<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_update_personal_details_and_photo_without_changing_privileges(): void
    {
        Storage::fake('private');
        $oldPhotoPath = 'demo/avatars/admin.svg';
        Storage::disk('private')->put($oldPhotoPath, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'photo_path' => $oldPhotoPath,
        ]);
        $originalPassword = $admin->password;
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rXcAAAAASUVORK5CYII=');

        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profile photograph')
            ->assertSee('aria-controls="current_password"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false);

        $this->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Updated Administrator',
                'email' => 'updated-admin@example.test',
                'phone' => '+1 555 0199',
                'bio' => 'A profile updated by its owner.',
                'role' => User::ROLE_EMPLOYEE,
                'photo' => UploadedFile::fake()->createWithContent('administrator.png', $png),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $admin->refresh();
        $this->assertSame('Updated Administrator', $admin->name);
        $this->assertSame('updated-admin@example.test', $admin->email);
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertSame($originalPassword, $admin->password);
        $this->assertNotSame($oldPhotoPath, $admin->photo_path);
        Storage::disk('private')->assertExists($admin->photo_path);
        Storage::disk('private')->assertMissing($oldPhotoPath);
    }

    public function test_profile_photo_rejects_svg_uploads(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => '',
                'bio' => '',
                'photo' => UploadedFile::fake()->createWithContent(
                    'administrator.svg',
                    '<svg xmlns="http://www.w3.org/2000/svg"></svg>',
                ),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('photo');

        $this->assertSame($admin->email, $admin->fresh()->email);
        $this->assertNull($admin->fresh()->photo_path);
    }
}
