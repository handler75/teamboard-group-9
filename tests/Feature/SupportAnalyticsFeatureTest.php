<?php

namespace Tests\Feature;

use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportAnalyticsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_sees_only_their_request_counts_and_can_filter_by_status(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $otherEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $ownRequest = $this->createRequest($employee, 'My open request', 'open');
        $this->createRequest($otherEmployee, 'Private resolved request', 'resolved');

        $this->actingAs($employee)
            ->get(route('support-requests.index'))
            ->assertOk()
            ->assertSee('Requests by status')
            ->assertSee('aria-label="Open requests"', false)
            ->assertSee('aria-valuenow="1"', false)
            ->assertSee('aria-label="Resolved requests"', false)
            ->assertDontSee('Private resolved request')
            ->assertSee('My open request');

        $this->get(route('support-requests.index', ['status' => 'open']))
            ->assertOk()
            ->assertSee('My open request')
            ->assertDontSee('Private resolved request');

        $this->get(route('support-requests.index', ['status' => 'resolved']))
            ->assertOk()
            ->assertSee('No requests yet')
            ->assertDontSee($ownRequest->subject);
    }

    public function test_support_manager_can_filter_requests_and_sees_organisation_wide_counts(): void
    {
        $administrator = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $firstEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $secondEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->createRequest($firstEmployee, 'Open access request', 'open');
        $resolvedRequest = $this->createRequest($secondEmployee, 'Resolved equipment request', 'resolved');

        $this->actingAs($administrator)
            ->get(route('support-requests.index'))
            ->assertOk()
            ->assertSee('Open access request')
            ->assertSee('Resolved equipment request')
            ->assertSee('aria-valuenow="1"', false);

        $this->get(route('support-requests.index', ['status' => 'resolved']))
            ->assertOk()
            ->assertSee($resolvedRequest->subject)
            ->assertDontSee('Open access request');
    }

    public function test_support_status_filter_rejects_unknown_values(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)
            ->get(route('support-requests.index', ['status' => 'pending']))
            ->assertSessionHasErrors('status');
    }

    private function createRequest(User $requester, string $subject, string $status): SupportRequest
    {
        return SupportRequest::query()->create([
            'requester_id' => $requester->id,
            'subject' => $subject,
            'description' => 'A sample request for dashboard analytics coverage.',
            'category' => 'IT',
            'priority' => 'normal',
            'status' => $status,
        ]);
    }
}
