<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\OnboardingCase;
use App\Models\Poll;
use App\Models\RecognitionPost;
use App\Models\SupportRequest;
use App\Models\User;
use App\Notifications\InternalUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InternalWorkflowsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_submit_a_private_support_request_and_it_manager_can_resolve_it(): void
    {
        $itDepartment = Department::create(['name' => 'Information Technology']);
        $requester = $this->userWithRoles([]);
        $otherEmployee = $this->userWithRoles([]);
        $itManager = $this->userWithRoles([User::ROLE_DEPARTMENT_MANAGER], $itDepartment);

        $this->actingAs($requester)
            ->post(route('support-requests.store'), [
                'subject' => 'Cannot access team drive',
                'description' => 'The shared drive returns an access error.',
                'category' => 'IT',
                'priority' => 'high',
            ])
            ->assertRedirect();

        $supportRequest = SupportRequest::firstOrFail();
        $this->assertDatabaseHas('support_requests', [
            'id' => $supportRequest->id,
            'requester_id' => $requester->id,
            'status' => 'open',
        ]);
        $this->get(route('support-requests.index'))
            ->assertOk()
            ->assertSee('My requests')
            ->assertSee('support-request-row', false)
            ->assertSee('Cannot access team drive');
        $this->get(route('support-requests.show', $supportRequest))->assertOk();

        $this->actingAs($otherEmployee)
            ->get(route('support-requests.show', $supportRequest))
            ->assertNotFound();

        $this->actingAs($itManager)
            ->patch(route('admin.support-requests.update', $supportRequest), [
                'assigned_to_id' => $itManager->id,
                'status' => 'resolved',
                'priority' => 'high',
                'resolution' => 'Restored the correct department access.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('support_requests', [
            'id' => $supportRequest->id,
            'assigned_to_id' => $itManager->id,
            'status' => 'resolved',
            'resolution' => 'Restored the correct department access.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $requester->id,
            'type' => InternalUpdate::class,
        ]);
    }

    public function test_support_request_cannot_be_resolved_without_a_resolution_summary(): void
    {
        $itDepartment = Department::create(['name' => 'Information Technology']);
        $itManager = $this->userWithRoles([User::ROLE_DEPARTMENT_MANAGER], $itDepartment);
        $requester = $this->userWithRoles([]);
        $supportRequest = SupportRequest::create([
            'requester_id' => $requester->id,
            'subject' => 'Equipment issue',
            'description' => 'Laptop battery is not charging.',
            'category' => 'IT',
            'priority' => 'normal',
            'status' => 'open',
        ]);

        $this->actingAs($itManager)
            ->from(route('support-requests.show', $supportRequest))
            ->patch(route('admin.support-requests.update', $supportRequest), [
                'assigned_to_id' => '',
                'status' => 'resolved',
                'priority' => 'normal',
                'resolution' => '',
            ])
            ->assertSessionHasErrors('resolution');

        $this->assertDatabaseHas('support_requests', ['id' => $supportRequest->id, 'status' => 'open']);
    }

    public function test_hr_manager_can_create_checklist_and_assignee_can_complete_its_task(): void
    {
        $hrManager = $this->userWithRoles([User::ROLE_HR_MANAGER]);
        $employee = $this->userWithRoles([]);

        $this->actingAs($hrManager)
            ->post(route('admin.onboarding-cases.store'), [
                'employee_id' => $employee->id,
                'type' => 'onboarding',
                'due_date' => now()->addWeek()->toDateString(),
                'notes' => 'New starter setup.',
                'tasks' => [
                    ['title' => 'Review workplace handbook', 'assigned_to_id' => $employee->id],
                ],
            ])
            ->assertRedirect();

        $case = OnboardingCase::firstOrFail();
        $this->assertDatabaseHas('onboarding_tasks', [
            'onboarding_case_id' => $case->id,
            'assigned_to_id' => $employee->id,
            'title' => 'Review workplace handbook',
            'status' => 'pending',
        ]);

        $this->actingAs($hrManager)
            ->get(route('admin.onboarding-cases.index'))
            ->assertOk()
            ->assertSee('onboarding-case-card', false)
            ->assertSee('0 of 1 tasks')
            ->assertSee('aria-valuenow="0"', false);
        $this->get(route('admin.onboarding-cases.show', $case))
            ->assertOk()
            ->assertSee('onboarding-detail-overview', false)
            ->assertSee('Review workplace handbook');

        $task = $case->tasks()->firstOrFail();
        $this->actingAs($employee)
            ->patch(route('onboarding.tasks.update', $task), ['status' => 'completed'])
            ->assertRedirect();

        $this->get(route('onboarding.index'))
            ->assertOk()
            ->assertSee('onboarding-task-row', false)
            ->assertSee('Tasks assigned to you')
            ->assertSee('1 of 1 tasks complete');

        $this->assertDatabaseHas('onboarding_tasks', [
            'id' => $task->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('onboarding_cases', [
            'id' => $case->id,
            'status' => 'completed',
        ]);
    }

    public function test_employee_cannot_complete_a_checklist_task_assigned_to_another_person(): void
    {
        $hrManager = $this->userWithRoles([User::ROLE_HR_MANAGER]);
        $assignedEmployee = $this->userWithRoles([]);
        $otherEmployee = $this->userWithRoles([]);
        $case = OnboardingCase::create([
            'employee_id' => $assignedEmployee->id,
            'created_by_id' => $hrManager->id,
            'type' => 'onboarding',
        ]);
        $task = $case->tasks()->create([
            'assigned_to_id' => $assignedEmployee->id,
            'title' => 'Set up payroll details',
        ]);

        $this->actingAs($otherEmployee)
            ->patch(route('onboarding.tasks.update', $task), ['status' => 'completed'])
            ->assertNotFound();

        $this->assertDatabaseHas('onboarding_tasks', ['id' => $task->id, 'status' => 'pending']);
    }

    public function test_communications_editor_can_publish_poll_and_employee_can_vote_only_once(): void
    {
        $editor = $this->userWithRoles([User::ROLE_COMMUNICATIONS_EDITOR]);
        $employee = $this->userWithRoles([]);

        $this->actingAs($editor)
            ->post(route('admin.polls.store'), [
                'title' => 'Which training session should we host?',
                'description' => 'Help select the next topic.',
                'options' => ['Presentation skills', 'Project planning'],
                'ends_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
                'is_anonymous' => '1',
            ])
            ->assertRedirect();

        $poll = Poll::firstOrFail();
        $option = $poll->options()->firstOrFail();

        $this->actingAs($employee)
            ->post(route('polls.votes.store', $poll), ['poll_option_id' => $option->id])
            ->assertRedirect(route('polls.show', $poll));

        $this->assertDatabaseHas('poll_votes', [
            'poll_id' => $poll->id,
            'poll_option_id' => $option->id,
            'user_id' => $employee->id,
        ]);
        $this->get(route('polls.show', $poll))->assertOk()->assertSee('Results (anonymous)');

        $this->post(route('polls.votes.store', $poll), ['poll_option_id' => $option->id])
            ->assertSessionHasErrors('poll_option_id');
        $this->assertDatabaseCount('poll_votes', 1);
    }

    public function test_employee_cannot_vote_for_an_option_from_a_different_poll(): void
    {
        $employee = $this->userWithRoles([]);
        $firstPoll = $this->publishedPoll();
        $secondPoll = $this->publishedPoll('Other poll');
        $foreignOption = $secondPoll->options()->firstOrFail();

        $this->actingAs($employee)
            ->post(route('polls.votes.store', $firstPoll), ['poll_option_id' => $foreignOption->id])
            ->assertSessionHasErrors('poll_option_id');

        $this->assertDatabaseCount('poll_votes', 0);
    }

    public function test_department_recognition_is_only_visible_within_its_department(): void
    {
        $operations = Department::create(['name' => 'Operations']);
        $finance = Department::create(['name' => 'Finance']);
        $author = $this->userWithRoles([], $operations);
        $recipient = $this->userWithRoles([], $operations);
        $outsider = $this->userWithRoles([], $finance);

        $this->actingAs($author)
            ->post(route('recognition.store'), [
                'recipient_id' => $recipient->id,
                'message' => 'Thank you for helping the team complete the launch.',
                'visibility' => 'department',
            ])
            ->assertRedirect(route('recognition.index'));

        $post = RecognitionPost::firstOrFail();
        $this->assertDatabaseHas('recognition_posts', [
            'id' => $post->id,
            'department_id' => $operations->id,
            'visibility' => 'department',
        ]);

        $this->actingAs($outsider)
            ->get(route('recognition.index'))
            ->assertOk()
            ->assertDontSee($post->message);

        $this->actingAs($recipient)
            ->get(route('recognition.index'))
            ->assertOk()
            ->assertSee($post->message);
    }

    public function test_notification_click_redirects_to_internal_paths_but_never_external_hosts(): void
    {
        $employee = $this->userWithRoles([]);
        $internal = $employee->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => InternalUpdate::class,
            'data' => ['title' => 'Open events', 'url' => route('events.index', absolute: false)],
        ]);
        $external = $employee->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => InternalUpdate::class,
            'data' => ['title' => 'Unsafe destination', 'url' => 'https://outside.example/'],
        ]);
        $protocolRelative = $employee->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => InternalUpdate::class,
            'data' => ['title' => 'Protocol-relative destination', 'url' => '//outside.example/'],
        ]);

        $this->actingAs($employee)
            ->patch(route('notifications.read', $internal))
            ->assertRedirect(route('events.index'));

        $this->patch(route('notifications.read', $external))
            ->assertRedirect(route('notifications.index'));
        $this->patch(route('notifications.read', $protocolRelative))
            ->assertRedirect(route('notifications.index'));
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

    private function publishedPoll(string $title = 'Poll question'): Poll
    {
        $poll = Poll::create([
            'created_by_id' => $this->userWithRoles([User::ROLE_COMMUNICATIONS_EDITOR])->id,
            'title' => $title,
            'is_published' => true,
        ]);
        $poll->options()->create(['label' => 'Option one', 'position' => 0]);
        $poll->options()->create(['label' => 'Option two', 'position' => 1]);

        return $poll;
    }
}
