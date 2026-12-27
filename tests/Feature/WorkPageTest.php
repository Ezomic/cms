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

        $this->assertStringContainsString('<p class="intro">Client work first, then the products I build and run myself, then side projects.', $html);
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

    public function test_side_projects_form_a_third_group_after_client_work_and_own_products(): void
    {
        $this->project('Weekend Recorder', ['client_name' => 'Personal project', 'own_product' => true, 'side_project' => true, 'sort_order' => 0]);
        $this->project('Own Tool', ['client_name' => 'Thijssen Software', 'own_product' => true, 'sort_order' => 1]);
        $this->project('Client Platform', ['client_name' => 'Acme BV', 'sort_order' => 2]);

        $html = $this->get('/work')->getContent() ?: '';

        $client = strpos($html, '<h2 id="work-client">Client work</h2>');
        $own = strpos($html, '<h2 id="work-own">Own products</h2>');
        $side = strpos($html, '<h2 id="work-side">Side projects</h2>');

        $this->assertNotFalse($client);
        $this->assertNotFalse($own);
        $this->assertNotFalse($side);
        $this->assertLessThan($own, $client);
        $this->assertLessThan($side, $own);

        // Each card sits under its own heading, whatever the sort order says.
        $this->assertGreaterThan($client, strpos($html, 'Client Platform'));
        $this->assertLessThan($own, strpos($html, 'Client Platform'));
        $this->assertGreaterThan($own, strpos($html, 'Own Tool'));
        $this->assertLessThan($side, strpos($html, 'Own Tool'));
        $this->assertGreaterThan($side, strpos($html, 'Weekend Recorder'));

        $this->get('/nl/work')->assertSeeInOrder(['Klantwerk', 'Eigen producten', 'Zijprojecten']);
    }

    public function test_a_side_project_is_not_listed_twice(): void
    {
        $this->project('Weekend Recorder', ['own_product' => true, 'side_project' => true]);

        $html = $this->get('/work')->getContent() ?: '';

        $this->assertSame(1, substr_count($html, 'href="'.url('/work/weekend-recorder').'"'));
        $this->assertStringNotContainsString('id="work-own"', $html);
        $this->assertStringNotContainsString('id="work-client"', $html);
    }

    public function test_the_side_projects_heading_is_left_out_when_there_are_none(): void
    {
        $this->project('Client Platform', ['client_name' => 'Acme BV']);
        $this->project('Own Tool', ['own_product' => true]);

        $this->get('/work')->assertSee('Own products')->assertDontSee('id="work-side"', false);
    }

    public function test_side_projects_show_a_translated_label_and_no_start_a_similar_project_button(): void
    {
        $this->project('Weekend Recorder', ['client_name' => 'Personal project', 'side_project' => true]);

        $this->get('/work')->assertSee('Side project')->assertDontSee('Personal project');
        $this->get('/work/weekend-recorder')
            ->assertOk()
            ->assertSee('<dd>Side project</dd>', false)
            ->assertDontSee('Start a similar project')
            ->assertSee('Get in touch →');
        $this->get('/nl/work/weekend-recorder')->assertOk()->assertSee('<dd>Zijproject</dd>', false);
    }

    public function test_side_projects_stay_reachable_on_tag_pages_and_in_the_sitemap(): void
    {
        $this->project('Weekend Recorder', ['side_project' => true, 'tags' => 'Audio']);

        $this->get('/work/tag/Audio')->assertOk()->assertSee('Weekend Recorder');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/work/weekend-recorder');
    }

    private function runTheSideProjectMigration(): void
    {
        $migration = require database_path('migrations/2026_12_27_130000_add_side_project_to_projects_and_choose_the_home_page.php');
        $migration->down();
        $migration->up();
    }

    public function test_the_migration_moves_hablas_and_overdub_and_chooses_the_home_page(): void
    {
        foreach (['BlueVi', 'Data-Exchange Portal', 'Bioscape'] as $name) {
            $this->project($name, ['client_name' => 'Client']);
        }

        foreach (['Tracker', 'ID', 'Hablas', 'Overdub'] as $name) {
            $this->project($name, ['own_product' => true]);
        }

        $this->project('Tempo', ['own_product' => true, 'published' => false]);
        $this->get('/')->assertSee('Overdub');

        $this->runTheSideProjectMigration();

        $this->assertEqualsCanonicalizing(['hablas', 'overdub'], Project::where('side_project', true)->pluck('slug')->all());
        $this->assertEqualsCanonicalizing(
            ['bluevi', 'data-exchange-portal', 'bioscape', 'tracker', 'id'],
            Project::where('featured', true)->pluck('slug')->all(),
        );

        // The cached home page was cleared: the five show, the side projects do not.
        $this->get('/')
            ->assertSee('BlueVi')->assertSee('Data-Exchange Portal')->assertSee('Bioscape')
            ->assertSee(url('/work/tracker'))->assertSee(url('/work/id'))
            ->assertDontSee(url('/work/hablas'))->assertDontSee(url('/work/overdub'));

        foreach (['/work/hablas', '/work/overdub', '/nl/work/hablas', '/nl/work/overdub'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_the_migration_leaves_a_home_page_choice_made_in_the_admin_alone(): void
    {
        $this->project('BlueVi');
        $this->project('Hablas', ['own_product' => true]);
        $chosen = $this->project('Chosen Case', ['featured' => true]);

        $migration = require database_path('migrations/2026_12_27_130000_add_side_project_to_projects_and_choose_the_home_page.php');
        DB::table('projects')->update(['side_project' => false]);
        $migration->down();
        $chosen->update(['featured' => true]);
        $migration->up();

        $this->assertSame(['chosen-case'], Project::where('featured', true)->pluck('slug')->all());
        $this->assertSame(['hablas'], Project::where('side_project', true)->pluck('slug')->all());
    }
}
