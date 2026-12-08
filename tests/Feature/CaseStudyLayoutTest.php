<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseStudyLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_sections_render_in_a_fixed_order_with_the_result_above_the_cover(): void
    {
        $project = Project::create([
            'name' => 'Acme',
            'client_name' => 'Acme BV',
            'image' => 'projects/acme.png',
            'outcome' => 'Halved the support queue.',
            'body' => '<p>The body text.</p>',
            'published' => true,
            'sort_order' => 0,
        ]);
        $project->images()->create(['path' => 'projects/shot.jpg', 'sort_order' => 0, 'caption' => 'The queue screen']);
        Project::create(['name' => 'Other', 'body' => '<p>x</p>', 'published' => true, 'sort_order' => 1]);

        $html = $this->get('/work/acme')->getContent() ?: '';

        $order = array_map(fn (string $needle): int|false => strpos($html, $needle), [
            '<h1>Acme</h1>',
            '<dl class="cs-meta">',
            'class="outcome-callout"',
            '<img class="cover"',
            '<div class="body-content">',
            'class="gallery"',
            'class="related"',
            'class="cs-cta"',
        ]);

        $this->assertNotContains(false, $order);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);
        $this->assertStringContainsString('alt="The queue screen"', $html);
    }
}
