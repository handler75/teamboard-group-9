<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use DateTimeInterface;
use Tests\TestCase;

class ActivityLogFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_filter_activity_by_category_and_time_period(): void
    {
        $administrator = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createActivity($administrator, 'support_request.created', 'Recent support activity.');
        $this->createActivity($administrator, 'account.created', 'Recent account activity.');
        $this->createActivity($administrator, 'support_request.updated', 'Older support activity.', now()->subDays(100));

        $this->actingAs($administrator)
            ->get(route('admin.activity.index', ['category' => 'support', 'range' => '30']))
            ->assertOk()
            ->assertSee('Activity by area')
            ->assertSee('Recent support activity.')
            ->assertSee('activity-mark-support', false)
            ->assertDontSee('Recent account activity.')
            ->assertDontSee('Older support activity.')
            ->assertSee('aria-label="Support activity"', false);
    }

    public function test_activity_filters_reject_unknown_categories(): void
    {
        $administrator = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($administrator)
            ->get(route('admin.activity.index', ['category' => 'unknown']))
            ->assertSessionHasErrors('category');
    }

    private function createActivity(User $user, string $action, string $description, ?DateTimeInterface $createdAt = null): ActivityLog
    {
        $activity = ActivityLog::query()->create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'description' => $description,
        ]);

        if ($createdAt !== null) {
            $activity->created_at = $createdAt;
            $activity->save();
        }

        return $activity;
    }
}
