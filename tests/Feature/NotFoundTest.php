<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_url_renders_custom_404_page(): void
    {
        $response = $this->get('/this-page-does-not-exist');

        $response->assertStatus(404);
        $response->assertSee('Page not found.');
        $response->assertSee(route('home'));
        $response->assertSee(route('work.index'));
    }

    public function test_unpublished_project_returns_404(): void
    {
        $project = Project::create(['name' => 'Hidden', 'published' => false, 'sort_order' => 0]);

        $response = $this->get("/work/{$project->slug}");

        $response->assertStatus(404);
        $response->assertSee('Page not found.');
    }

    public function test_404_page_has_a_main_landmark(): void
    {
        $response = $this->get('/this-page-does-not-exist');

        $response->assertSee('<main id="main"', false);
    }

    public function test_404_page_uses_the_public_layout_with_the_brand_in_the_title(): void
    {
        $response = $this->get('/this-page-does-not-exist');

        $response->assertNotFound();
        $response->assertSee('<title>Page not found · Thijssen Software</title>', false);
        $response->assertSee('<nav class="site">', false);
        $response->assertSee('<footer class="site">', false);
        $response->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_dutch_404_page_is_in_dutch(): void
    {
        $response = $this->get('/nl/deze-pagina-bestaat-niet');

        $response->assertNotFound();
        $response->assertSee('<title>Pagina niet gevonden · Thijssen Software</title>', false);
        $response->assertSee('Pagina niet gevonden.');
        $response->assertSee('<html lang="nl">', false);
    }
}
