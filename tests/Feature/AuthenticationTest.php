<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in to your workspace')
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('data-password-icon="show"', false)
            ->assertSee('data-password-icon="hide"', false)
            ->assertSee('teamboard-mark.svg')
            ->assertSee('class="brand-mark"', false)
            ->assertSee('data-login-failed="false"', false);
    }

    public function test_user_can_sign_in_and_view_the_dashboard(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $dashboardQueryCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$dashboardQueryCount): void {
            $dashboardQueryCount++;
        });

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('notification-bell-icon', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('teamboard-mark.svg')
            ->assertSee('dashboard-shortcut-link', false);

        $this->assertLessThanOrEqual(
            16,
            $dashboardQueryCount,
            "The dashboard executed {$dashboardQueryCount} database queries.",
        );
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-login-failed="true"', false)
            ->assertDontSee('incorrect-password');

        $this->assertGuest();
    }

    public function test_user_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_public_registration_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }
}
