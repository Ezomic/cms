<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ReorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_reordering_skills_reorders_the_cached_home_page(): void
    {
        $first = Skill::create(['category' => 'Backend', 'name' => 'Laravel', 'sort_order' => 0]);
        $second = Skill::create(['category' => 'Backend', 'name' => 'Postgres', 'sort_order' => 1]);

        $this->get('/')->assertSeeInOrder(['Laravel', 'Postgres']);
        $this->get('/nl');

        $this->actingAs(User::factory()->create())
            ->post('/admin/skills/reorder', ['ids' => [$second->id, $first->id]])
            ->assertNoContent();

        $this->assertFalse(Cache::has('home.page.data.en'));
        $this->assertFalse(Cache::has('home.page.data.nl'));
        $this->get('/')->assertSeeInOrder(['Postgres', 'Laravel']);
    }

    public function test_reordering_projects_reorders_the_cached_home_page(): void
    {
        $first = Project::create(['name' => 'Alpha Project', 'published' => true, 'sort_order' => 0]);
        $second = Project::create(['name' => 'Beta Project', 'published' => true, 'sort_order' => 1]);

        $this->get('/')->assertSeeInOrder(['Alpha Project', 'Beta Project']);

        $this->actingAs(User::factory()->create())
            ->post('/admin/projects/reorder', ['ids' => [$second->id, $first->id]])
            ->assertNoContent();

        $this->get('/')->assertSeeInOrder(['Beta Project', 'Alpha Project']);
    }
}
