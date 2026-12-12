<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_searches_all_internal_categories_without_drafts_or_inactive_people(): void
    {
        $department = Department::create(['name' => 'Aurora Operations']);
        $employee = User::factory()->create([
            'name' => 'Aurora Colleague',
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
        ]);
        User::factory()->create([
            'name' => 'Aurora Inactive',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => false,
        ]);
        $author = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $published = Announcement::create([
            'author_id' => $author->id,
            'title' => 'Aurora published update',
            'content' => 'Aurora company information.',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        Announcement::create([
            'author_id' => $author->id,
            'title' => 'Aurora confidential draft',
            'content' => 'Aurora unpublished information.',
            'category' => 'General',
            'status' => 'draft',
        ]);
        $document = Document::create([
            'title' => 'Aurora handbook',
            'category' => 'People',
            'path' => 'documents/private-handbook.pdf',
            'original_name' => 'private-handbook.pdf',
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
        ]);
        $event = Event::create([
            'title' => 'Aurora welcome gathering',
            'category' => 'Social',
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHour(),
        ]);

        $response = $this->actingAs($employee)
            ->get(route('search.index', ['q' => 'Aurora']))
            ->assertOk()
            ->assertSee('Aurora Colleague')
            ->assertSee('Aurora Operations')
            ->assertSee('Aurora published update')
            ->assertSee('Aurora handbook')
            ->assertSee('Aurora welcome gathering')
            ->assertDontSee('Aurora confidential draft')
            ->assertDontSee('Aurora Inactive');

        $response->assertSee(route('documents.download', $document), false);
        $response->assertSee(route('events.show', $event), false);
        $response->assertSee(route('announcements.show', $published), false);
    }

    public function test_administrator_search_can_include_drafts_but_search_terms_are_limited(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $draft = Announcement::create([
            'author_id' => $admin->id,
            'title' => 'Search-only draft',
            'content' => 'Internal planning details.',
            'category' => 'General',
            'status' => 'draft',
        ]);

        $this->actingAs($admin)
            ->get(route('search.index', ['q' => 'Search-only']))
            ->assertOk()
            ->assertSee($draft->title);

        $this->get(route('search.index', ['q' => str_repeat('x', 101)]))
            ->assertSessionHasErrors('q');
    }
}
