<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use ReflectionClass;
use Tests\TestCase;

/**
 * CMS-172 follow-up: the Bioscape case study no longer names an agency, says
 * about five months for the full project and claims no year.
 */
class BioscapeClaimsMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const COLUMNS = ['description', 'description_nl', 'outcome', 'outcome_nl', 'body', 'body_nl'];

    private function migration(string $file): Migration
    {
        $migration = require database_path('migrations/'.$file);
        $this->assertInstanceOf(Migration::class, $migration);

        return $migration;
    }

    private function correction(): Migration
    {
        return $this->migration('2026_12_27_160000_correct_three_bioscape_claims.php');
    }

    /**
     * The project as the CMS-172 migration leaves it: the state this
     * correction meets on production, where both run in the same deploy.
     */
    private function bioscape(): Project
    {
        $earlier = $this->migration('2026_12_27_140000_deepen_the_three_client_case_studies.php');

        /** @var array<string, array<string, array{0: string, 1: string}>> $changes */
        $changes = (new ReflectionClass($earlier))->getConstant('CHANGES');

        return Project::create([
            'name' => 'Bioscape',
            'slug' => 'bioscape',
            'year' => '2022',
            'published' => true,
            'sort_order' => 0,
            ...array_map(fn (array $values): string => $values[1], $changes['bioscape']),
        ]);
    }

    private function allText(Project $project): string
    {
        return implode(' ', array_map(fn (string $column): string => (string) $project->getAttribute($column), self::COLUMNS));
    }

    public function test_the_three_claims_are_on_the_page_before_the_correction(): void
    {
        $text = $this->allText($this->bioscape());

        $this->assertStringContainsString('subcontracted through a small development agency', $text);
        $this->assertStringContainsString('ingehuurd via een klein ontwikkelbureau', $text);
        $this->assertStringContainsString('two months', $text);
        $this->assertStringContainsString('2022', $text);
    }

    public function test_it_removes_the_agency_the_two_months_and_the_year(): void
    {
        $project = $this->bioscape();

        $this->correction()->up();

        $project->refresh();
        $text = $this->allText($project);

        foreach (['agency', 'subcontract', 'bureau', 'ingehuurd', 'two months', 'twee maanden', '2022', 'later that year', 'later dat jaar'] as $gone) {
            $this->assertStringNotContainsStringIgnoringCase($gone, $text, "\"{$gone}\" is still on the page");
        }

        $this->assertNull($project->year);
        $this->assertStringContainsString('I did this as a freelancer, and the whole project took about five months.', (string) $project->body);
        $this->assertStringContainsString('Ik deed dit als freelancer en het hele project duurde ongeveer vijf maanden.', (string) $project->body_nl);
        $this->assertStringStartsWith('The whole project took about five months.', (string) $project->outcome);
        $this->assertStringStartsWith('Het hele project duurde ongeveer vijf maanden.', (string) $project->outcome_nl);
    }

    public function test_the_rest_of_the_case_study_is_untouched(): void
    {
        $project = $this->bioscape();
        $before = $project->only(self::COLUMNS);

        $this->correction()->up();
        $project->refresh();

        $this->assertSame($before['description'], $project->description);
        $this->assertSame($before['description_nl'], $project->description_nl);
        $this->assertStringContainsString('<h2>The challenge</h2>', (string) $project->body);
        $this->assertStringContainsString('I was the tech lead and built the whole system, front end and back end.', (string) $project->body);
        $this->assertStringContainsString('<li>The backend integration with the external urban-planning simulation platform', (string) $project->body);
        $this->assertSame(substr_count((string) $before['body'], '<li>'), substr_count((string) $project->body, '<li>'));
        $this->assertSame(substr_count((string) $before['body_nl'], '<li>'), substr_count((string) $project->body_nl, '<li>'));
    }

    public function test_the_page_shows_the_corrected_text_and_no_year(): void
    {
        $this->bioscape();
        $this->correction()->up();

        $this->get('/work/bioscape')
            ->assertOk()
            ->assertSee('I did this as a freelancer, and the whole project took about five months.')
            ->assertDontSee('2022')
            ->assertDontSee('agency');

        // Application::setLocale() writes app.locale, so Dutch requests go last.
        $this->get('/nl/work/bioscape')
            ->assertOk()
            ->assertSee('Ik deed dit als freelancer en het hele project duurde ongeveer vijf maanden.')
            ->assertDontSee('2022')
            ->assertDontSee('ontwikkelbureau');
    }

    public function test_it_leaves_an_edited_sentence_and_a_changed_year_alone(): void
    {
        $project = $this->bioscape();
        $project->update(['outcome' => 'Edited in the admin.', 'year' => '2023']);

        $this->correction()->up();
        $project->refresh();

        $this->assertSame('Edited in the admin.', $project->outcome);
        $this->assertSame('2023', $project->year);
        $this->assertStringNotContainsString('agency', (string) $project->body);
    }

    public function test_down_restores_the_earlier_text_and_year(): void
    {
        $project = $this->bioscape();
        $before = $project->only([...self::COLUMNS, 'year']);

        $this->correction()->up();
        $this->correction()->down();

        $this->assertSame($before, $project->refresh()->only([...self::COLUMNS, 'year']));
    }

    public function test_it_does_nothing_without_the_project_and_clears_the_cached_home_page_with_it(): void
    {
        $this->correction()->up();
        $this->assertSame(0, Project::count());

        $this->bioscape();
        Cache::forever('home.page.v2.en', ['stale' => true]);

        $this->correction()->up();

        $this->assertFalse(Cache::has('home.page.v2.en'));
    }
}
