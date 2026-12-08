<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkPageTest extends TestCase
{
    use RefreshDatabase;

    private function project(string $name, array $attributes = []): Project
    {
        return Project::create([
            'name' => $name,
            'published' => true,
            'body' => '<p>Body</p>',
            'sort_order' => 0,
            ...$attributes,
        ]);
    }

    public function test_client_work_and_own_products_are_listed_in_separate_sections(): void
    {
        $this->project('Client Platform', ['client_name' => 'Acme BV']);
        $this->project('Side Tool', ['client_name' => 'Thijssen Software', 'own_product' => true]);

        $html = $this->get('/work')->getContent() ?: '';

        $client = strpos($html, '<h2 id="work-client">Client work</h2>');
        $own = strpos($html, '<h2 id="work-own">Own products</h2>');

        $this->assertNotFalse($client);
        $this->assertNotFalse($own);
        $this->assertLessThan(strpos($html, 'Side Tool'), strpos($html, 'Client Platform'));
        $this->assertGreaterThan($own, strpos($html, 'Side Tool'));
        $this->assertLessThan($own, strpos($html, 'Client Platform'));
    }

    public function test_an_empty_section_is_left_out(): void
    {
        $this->project('Client Platform', ['client_name' => 'Acme BV']);

        $this->get('/work')->assertSee('Client work')->assertDontSee('Own products');
    }

    public function test_own_products_show_a_translated_label_instead_of_the_client_field(): void
    {
        $this->project('Side Tool', ['client_name' => 'Personal project', 'own_product' => true]);

        $this->get('/work')->assertSee('Own product')->assertDontSee('Personal project');
        $this->get('/nl/work')->assertSee('Eigen product')->assertDontSee('Personal project');
    }

    public function test_cards_show_the_outcome_line_in_the_page_locale(): void
    {
        $this->project('Client Platform', ['outcome' => 'Cut import time by 80%.', 'outcome_nl' => 'Importtijd 80% korter.']);

        $this->get('/work')->assertSee('<div class="outcome">Cut import time by 80%.</div>', false);
        $this->get('/nl/work')->assertSee('<div class="outcome">Importtijd 80% korter.</div>', false);
    }

    public function test_the_page_has_an_intro_and_a_closing_call_to_action_without_a_tag_filter(): void
    {
        $this->project('Client Platform', ['tags' => 'Laravel, Vue.js']);

        $html = $this->get('/work')->getContent() ?: '';

        $this->assertStringContainsString('<p class="intro">Client work first', $html);
        $this->assertStringContainsString('Have a project like these?', $html);
        $this->assertStringContainsString('book-call', $html);
        $this->assertStringNotContainsString('filter-btn', $html);
    }

    public function test_tag_pages_have_their_own_h1_in_each_locale(): void
    {
        $this->project('Client Platform', ['tags' => 'Laravel']);

        $this->get('/work')->assertSee('<h1>All case studies.</h1>', false);
        $this->get('/work/tag/Laravel')->assertSee('<h1>Case studies using Laravel.</h1>', false);
        $this->get('/nl/work/tag/Laravel')->assertSee('<h1>Case studies met Laravel.</h1>', false);
    }

    public function test_tag_lookup_ignores_case_and_redirects_to_the_canonical_slug(): void
    {
        $this->project('Client Platform', ['tags' => 'Laravel']);

        $this->get('/work/tag/laravel')->assertMovedPermanently()->assertRedirect('http://localhost/work/tag/Laravel');
        $this->get('/nl/work/tag/LARAVEL')->assertMovedPermanently()->assertRedirect('http://localhost/nl/work/tag/Laravel');
        $this->get('/work/tag/Laravel')->assertOk();
    }

    public function test_own_products_get_no_start_a_similar_project_button(): void
    {
        $this->project('Side Tool', ['own_product' => true]);
        $this->project('Client Platform');

        $this->get('/work/side-tool')->assertDontSee('Start a similar project')->assertSee('Get in touch →')->assertSee('<dt>Type</dt>', false);
        $this->get('/work/client-platform')->assertSee('Start a similar project');
    }

    public function test_the_migration_flags_the_existing_own_products_by_their_client_field(): void
    {
        $migration = require database_path('migrations/2026_12_08_100000_add_own_product_to_projects_table.php');
        $migration->down();

        $id = fn (string $client): int => DB::table('projects')->insertGetId(['name' => $client, 'slug' => str($client)->slug()->toString(), 'client_name' => $client, 'sort_order' => 0]);
        $own = [$id('Thijssen Software'), $id('Personal project')];
        $client = $id('Visma Verzuim');

        $migration->up();

        $this->assertSame([1, 1], DB::table('projects')->whereIn('id', $own)->pluck('own_product')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(0, (int) DB::table('projects')->where('id', $client)->value('own_product'));
    }
}
