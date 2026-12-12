<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrgChartFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_org_chart_shows_department_heads_and_nested_reporting_lines(): void
    {
        $department = Department::create(['name' => 'Operations']);
        $head = User::factory()->create([
            'name' => 'Morgan Head',
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
        ]);
        $teamLead = User::factory()->create([
            'name' => 'Taylor Lead',
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
            'reports_to_id' => $head->id,
        ]);
        $colleague = User::factory()->create([
            'name' => 'Casey Colleague',
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
            'reports_to_id' => $teamLead->id,
        ]);
        $department->update(['head_user_id' => $head->id]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)
            ->get(route('org-chart.index'))
            ->assertOk()
            ->assertSee('Operations')
            ->assertSee('org-chart-scroll', false)
            ->assertSee('Scroll horizontally to explore wider teams')
            ->assertSee('Department head')
            ->assertSee('Morgan Head')
            ->assertSee('Taylor Lead')
            ->assertSee('Casey Colleague')
            ->assertSee(route('employees.show', $colleague), false)
            ->assertSee('Team leader');
    }

    public function test_employee_reporting_changes_cannot_create_a_cycle(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $department = Department::create(['name' => 'Design']);
        $manager = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
            'reports_to_id' => $manager->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employees.edit', $manager))
            ->assertOk()
            ->assertSee('Reports to');

        $this->from(route('admin.employees.edit', $manager))
            ->put(route('admin.employees.update', $manager), [
                'name' => $manager->name,
                'email' => $manager->email,
                'department_id' => $department->id,
                'reports_to_id' => $employee->id,
                'job_title' => 'Lead',
                'phone' => '',
                'bio' => '',
                'joined_at' => '',
                'is_active' => '1',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.employees.edit', $manager))
            ->assertSessionHasErrors('reports_to_id');

        $this->assertDatabaseHas('users', [
            'id' => $manager->id,
            'reports_to_id' => null,
        ]);
    }

    public function test_employee_cannot_manage_department_heads_or_reporting_assignments(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $department = Department::create(['name' => 'Research']);

        $this->actingAs($employee)
            ->put(route('admin.departments.update', $department), [
                'name' => 'Research',
                'description' => '',
                'head_user_id' => '',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('departments', [
            'id' => $department->id,
            'head_user_id' => $employee->id,
        ]);
    }

    public function test_admin_can_assign_only_an_active_employee_from_that_department_as_head(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $department = Department::create(['name' => 'Research']);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
        ]);
        $otherDepartment = Department::create(['name' => 'Finance']);
        $otherEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $otherDepartment->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.departments.edit', $department))
            ->assertOk()
            ->assertSee('Department head');

        $this->from(route('admin.departments.edit', $department))
            ->put(route('admin.departments.update', $department), [
                'name' => $department->name,
                'description' => '',
                'head_user_id' => $otherEmployee->id,
            ])
            ->assertRedirect(route('admin.departments.edit', $department))
            ->assertSessionHasErrors('head_user_id');

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'head_user_id' => null,
        ]);

        $this->put(route('admin.departments.update', $department), [
            'name' => $department->name,
            'description' => '',
            'head_user_id' => $employee->id,
        ])->assertRedirect(route('departments.show', $department));

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'head_user_id' => $employee->id,
        ]);
    }
}
