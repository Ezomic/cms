<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Tests\TestCase;

/**
 * CMS-172: the three client case studies state the role, the team and the
 * figures Robbin gave on 2026-12-27, in English and Dutch.
 */
class ClientCaseStudiesMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const NAMES = ['bluevi' => 'BlueVi', 'data-exchange-portal' => 'Data-Exchange Portal', 'bioscape' => 'Bioscape'];

    private const COLUMNS = ['description', 'description_nl', 'outcome', 'outcome_nl', 'body', 'body_nl'];

    private Migration $migration;

    /** @var array<string, array<string, array{0: string, 1: string}>> */
    private array $changes;

    protected function setUp(): void
    {
        parent::setUp();

        $migration = require database_path('migrations/2026_12_27_140000_deepen_the_three_client_case_studies.php');
        $this->assertInstanceOf(Migration::class, $migration);
        $this->migration = $migration;

        /** @var array<string, array<string, array{0: string, 1: string}>> $changes */
        $changes = (new ReflectionClass($migration))->getConstant('CHANGES');
        $this->changes = $changes;
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function slugs(): array
    {
        return ['bluevi' => ['bluevi'], 'data-exchange-portal' => ['data-exchange-portal'], 'bioscape' => ['bioscape']];
    }

    private function liveProject(string $slug): Project
    {
        return Project::create([
            'name' => self::NAMES[$slug],
            'slug' => $slug,
            'published' => true,
            'sort_order' => 0,
            ...array_map(fn (array $values): string => $values[0], $this->changes[$slug]),
        ]);
    }

    private function migrated(string $slug): Project
    {
        $project = $this->liveProject($slug);
        $this->migration->up();

        return $project->refresh();
    }

    private function text(Project $project, string $suffix = ''): string
    {
        return implode(' ', array_map(
            fn (string $column): string => strip_tags((string) $project->getAttribute($column.$suffix)),
            ['description', 'outcome', 'body'],
        ));
    }

    public function test_it_covers_the_three_client_case_studies_in_both_languages(): void
    {
        $this->assertSame(array_keys(self::NAMES), array_keys($this->changes));

        foreach ($this->changes as $slug => $columns) {
            $this->assertSame(self::COLUMNS, array_keys($columns), $slug);

            foreach ($columns as $column => [$live, $new]) {
                $this->assertNotSame($live, $new, "$slug.$column");
            }
        }
    }

    #[DataProvider('slugs')]
    public function test_it_replaces_the_live_copy(string $slug): void
    {
        $project = $this->migrated($slug);

        foreach (self::COLUMNS as $column) {
            $this->assertSame($this->changes[$slug][$column][1], $project->getAttribute($column), $column);
        }
    }

    public function test_bluevi_states_the_role_the_team_and_the_period_without_a_figure_for_the_outcome(): void
    {
        $project = $this->migrated('bluevi');

        $english = $this->text($project);
        $this->assertStringContainsString('back-end developer, and as technical lead on parts of the platform', $english);
        $this->assertStringContainsString('I started as the first developer', $english);
        $this->assertStringContainsString('two teams with about 15 developers', $english);
        $this->assertStringContainsString('from 2018 to 2022', $english);

        $dutch = $this->text($project, '_nl');
        $this->assertStringContainsString('backendontwikkelaar, en als technisch lead op delen van het platform', $dutch);
        $this->assertStringContainsString('Ik begon als eerste developer', $dutch);
        $this->assertStringContainsString("twee teams aan met samen zo'n 15 developers", $dutch);
        $this->assertStringContainsString('van 2018 tot 2022', $dutch);
    }

    public function test_the_portal_states_the_role_the_team_and_about_600_partners(): void
    {
        $project = $this->migrated('data-exchange-portal');

        $english = $this->text($project);
        $this->assertStringContainsString('main tech lead', $english);
        $this->assertStringContainsString('It started with two people, me included; when I left the team was five.', $english);
        $this->assertStringContainsString('about 600 partners had been integrated or migrated', (string) $project->outcome);
        $this->assertStringContainsString('from 2021 to 2022', $english);

        $dutch = $this->text($project, '_nl');
        $this->assertStringContainsString('de tech lead van het project', $dutch);
        $this->assertStringContainsString('We begonnen met twee mensen, mijzelf meegerekend; toen ik vertrok, bestond het team uit vijf.', $dutch);
        $this->assertStringContainsString('ongeveer 600 partners mee gekoppeld of gemigreerd', (string) $project->outcome_nl);

        // The counts that were taken out as unverified on 8 December stay out.
        $this->assertDoesNotMatchRegularExpression('/\b500\b|200[.,]000|20[.,]000/', $english.' '.$dutch);
    }

    public function test_bioscape_no_longer_credits_teammates_for_work_robbin_did(): void
    {
        $project = $this->migrated('bioscape');

        $english = $this->text($project);
        $dutch = $this->text($project, '_nl');

        $this->assertDoesNotMatchRegularExpression('/teammate|team of three|\bwe built\b/i', $english);
        $this->assertDoesNotMatchRegularExpression('/teamgeno|team van drie|bouwden we/i', $dutch);

        $this->assertStringContainsString('I was the tech lead and built the whole system, front end and back end.', $english);
        $this->assertStringContainsString('one other person, who acted as product owner', $english);
        $this->assertStringContainsString('The backend integration with the external urban-planning simulation platform', $english);
        $this->assertStringStartsWith('The foundation I built in about two months', (string) $project->outcome);

        $this->assertStringContainsString('Ik was de tech lead en bouwde het hele systeem, frontend en backend.', $dutch);
        $this->assertStringContainsString('één andere persoon, die de rol van product owner had', $dutch);
        $this->assertStringContainsString('De backendkoppeling met het externe simulatieplatform', $dutch);
        $this->assertStringStartsWith('De basis die ik in ongeveer twee maanden bouwde', (string) $project->outcome_nl);
    }

    #[DataProvider('slugs')]
    public function test_the_pages_show_the_new_copy_in_english_and_dutch(string $slug): void
    {
        $project = $this->migrated($slug);

        $this->get("/work/{$slug}")
            ->assertOk()
            ->assertSee((string) $project->outcome)
            ->assertSee((string) $project->body, false)
            ->assertSee('<h2>My role</h2>', false);
        $this->get('/work')->assertSee((string) $project->description)->assertSee((string) $project->outcome);

        $this->get("/nl/work/{$slug}")
            ->assertOk()
            ->assertSee((string) $project->outcome_nl)
            ->assertSee((string) $project->body_nl, false)
            ->assertSee('<h2>Mijn rol</h2>', false)
            ->assertDontSee((string) $project->outcome);
        $this->get('/nl/work')->assertSee((string) $project->description_nl)->assertSee((string) $project->outcome_nl);
    }

    public function test_it_leaves_a_field_alone_that_was_edited_in_the_admin_since(): void
    {
        $project = $this->liveProject('bioscape');
        $project->update(['outcome' => 'An outcome the owner wrote by hand.']);

        $this->migration->up();
        $project->refresh();

        $this->assertSame('An outcome the owner wrote by hand.', $project->outcome);
        $this->assertSame($this->changes['bioscape']['description'][1], $project->description);
    }

    public function test_down_restores_the_previous_copy(): void
    {
        $project = $this->migrated('bluevi');

        $this->migration->down();
        $project->refresh();

        foreach (self::COLUMNS as $column) {
            $this->assertSame($this->changes['bluevi'][$column][0], $project->getAttribute($column), $column);
        }
    }

    public function test_it_skips_a_case_study_that_does_not_exist(): void
    {
        $project = $this->liveProject('bioscape');

        $this->migration->up();

        $this->assertSame(1, Project::withTrashed()->count());
        $this->assertSame($this->changes['bioscape']['body'][1], $project->refresh()->body);
    }

    public function test_the_changed_cards_clear_the_cached_home_page(): void
    {
        $project = $this->liveProject('bioscape');
        $this->get('/')->assertSee('built by my teammates');

        $this->migration->up();

        $this->get('/')->assertDontSee('built by my teammates')->assertSee((string) $project->refresh()->description);
    }
}
