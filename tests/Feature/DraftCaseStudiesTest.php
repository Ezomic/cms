<?php

namespace Tests\Feature;

use App\Models\Project;
use Database\Seeders\ReintegrationPlatformProjectSeeder;
use Database\Seeders\SchoolRegistrationAppProjectSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * CMS-167: the school registration app and the re-integration platform arrive
 * as unpublished drafts, in English and Dutch, for the owner to check.
 */
class DraftCaseStudiesTest extends TestCase
{
    use RefreshDatabase;

    private const TEXT_FIELDS = ['name', 'description', 'outcome', 'body', 'meta_title', 'meta_description'];

    private const DUTCH_FIELDS = ['description_nl', 'outcome_nl', 'body_nl', 'meta_title_nl', 'meta_description_nl'];

    /**
     * @return array<string, array{0: class-string<Seeder>, 1: string}>
     */
    public static function drafts(): array
    {
        return [
            'school registration app' => [SchoolRegistrationAppProjectSeeder::class, SchoolRegistrationAppProjectSeeder::SLUG],
            're-integration platform' => [ReintegrationPlatformProjectSeeder::class, ReintegrationPlatformProjectSeeder::SLUG],
        ];
    }

    /**
     * @param  class-string<Seeder>  $seeder
     */
    private function seedDraft(string $seeder, string $slug): Project
    {
        $this->seed($seeder);

        return Project::where('slug', $slug)->firstOrFail();
    }

    private function migration(): Migration
    {
        $migration = require database_path('migrations/2026_12_27_170000_add_two_draft_case_studies.php');
        $this->assertInstanceOf(Migration::class, $migration);

        return $migration;
    }

    /**
     * @param  class-string<Seeder>  $seeder
     */
    #[DataProvider('drafts')]
    public function test_the_draft_is_unpublished_client_work_with_text_in_both_languages(string $seeder, string $slug): void
    {
        $project = $this->seedDraft($seeder, $slug);

        $this->assertFalse($project->published);
        $this->assertFalse($project->featured);
        $this->assertFalse($project->isOwnWork());
        $this->assertSame('2026', $project->year);
        $this->assertNotEmpty($project->client_name);
        $this->assertNotEmpty($project->tagList());

        foreach ([...self::TEXT_FIELDS, ...self::DUTCH_FIELDS] as $field) {
            $this->assertNotEmpty($project->getAttribute($field), "{$field} is empty");
        }

        $this->assertLessThanOrEqual(255, mb_strlen((string) $project->meta_description));
        $this->assertLessThanOrEqual(255, mb_strlen((string) $project->meta_description_nl));
        $this->assertSame(substr_count((string) $project->body, '<li>'), substr_count((string) $project->body_nl, '<li>'));
        $this->assertSame(substr_count((string) $project->body, '<h2>'), substr_count((string) $project->body_nl, '<h2>'));
        $this->assertStringNotContainsString('—', implode(' ', $project->only([...self::TEXT_FIELDS, ...self::DUTCH_FIELDS])));
    }

    /**
     * @param  class-string<Seeder>  $seeder
     */
    #[DataProvider('drafts')]
    public function test_the_draft_shows_nowhere_on_the_public_site(string $seeder, string $slug): void
    {
        Project::create(['name' => 'Live Project', 'body' => 'x', 'published' => true, 'sort_order' => 0]);
        $project = $this->seedDraft($seeder, $slug);

        $this->get("/work/{$slug}")->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee($project->name)->assertDontSee("/work/{$slug}", false);
        $this->get('/work')->assertOk()->assertSee('Live Project')->assertDontSee($project->name);
        $this->assertStringNotContainsString($slug, (string) $this->get('/sitemap.xml')->getContent());
        $this->get("/og/work/{$slug}.png")->assertNotFound();
        // Application::setLocale() writes app.locale, so Dutch requests go last.
        $this->get("/nl/work/{$slug}")->assertNotFound();
    }

    /**
     * @param  class-string<Seeder>  $seeder
     */
    #[DataProvider('drafts')]
    public function test_the_owner_can_read_the_draft_through_its_signed_preview(string $seeder, string $slug): void
    {
        $project = $this->seedDraft($seeder, $slug);

        $this->get("/work/{$slug}/preview")->assertForbidden();

        $this->get(URL::signedRoute('project.preview', ['project' => $slug]))
            ->assertOk()
            ->assertSee($project->name)
            ->assertSee('<h2>The challenge</h2>', false)
            ->assertSee('<h2>My role</h2>', false)
            ->assertSee('<h2>What I built</h2>', false);

        // Application::setLocale() writes app.locale, so Dutch requests go last.
        $this->get(URL::signedRoute('nl.project.preview', ['project' => $slug]))
            ->assertOk()
            ->assertSee('<h2>De uitdaging</h2>', false)
            ->assertSee('<h2>Mijn rol</h2>', false)
            ->assertSee('<h2>Wat ik heb gebouwd</h2>', false);
    }

    /**
     * @param  class-string<Seeder>  $seeder
     */
    #[DataProvider('drafts')]
    public function test_a_second_run_never_overwrites_what_is_there(string $seeder, string $slug): void
    {
        $project = $this->seedDraft($seeder, $slug);
        $project->update(['outcome' => 'Edited in the admin.', 'published' => true]);

        $this->seed($seeder);

        $this->assertSame(1, Project::where('slug', $slug)->count());
        $this->assertSame('Edited in the admin.', $project->refresh()->outcome);
        $this->assertTrue($project->published);

        $project->delete();
        $this->seed($seeder);

        $this->assertSame(1, Project::withTrashed()->where('slug', $slug)->count());
    }

    /**
     * These columns are varchar(255). SQLite does not enforce that, PostgreSQL
     * refuses the insert, so the limit is checked here.
     *
     * @param  class-string<Seeder>  $seeder
     */
    #[DataProvider('drafts')]
    public function test_the_short_fields_fit_their_columns(string $seeder, string $slug): void
    {
        $project = $this->seedDraft($seeder, $slug);

        foreach (['name', 'client_name', 'year', 'tags', 'outcome', 'outcome_nl', 'meta_title', 'meta_title_nl', 'meta_description', 'meta_description_nl'] as $field) {
            $value = $project->getAttribute($field);

            $this->assertIsString($value, $field);
            $this->assertLessThanOrEqual(255, mb_strlen($value), $field);
        }
    }

    public function test_the_drafts_sort_after_the_existing_case_studies(): void
    {
        Project::create(['name' => 'Existing', 'body' => 'x', 'published' => true, 'sort_order' => 8]);

        $school = $this->seedDraft(SchoolRegistrationAppProjectSeeder::class, SchoolRegistrationAppProjectSeeder::SLUG);
        $platform = $this->seedDraft(ReintegrationPlatformProjectSeeder::class, ReintegrationPlatformProjectSeeder::SLUG);

        $this->assertSame(9, $school->sort_order);
        $this->assertSame(10, $platform->sort_order);
    }

    public function test_a_published_draft_is_client_work_on_the_work_page(): void
    {
        $school = $this->seedDraft(SchoolRegistrationAppProjectSeeder::class, SchoolRegistrationAppProjectSeeder::SLUG);
        $school->update(['published' => true]);

        $this->get('/work')
            ->assertOk()
            ->assertSeeInOrder(['Client work', 'School registration app'])
            ->assertSee('Dutch primary school');

        $this->get('/work/'.SchoolRegistrationAppProjectSeeder::SLUG)->assertOk()->assertSee('more than 450 Pest tests');
    }

    public function test_the_migration_skips_the_test_database_and_down_only_removes_unpublished_drafts(): void
    {
        $this->migration()->up();
        $this->assertSame(0, Project::count());

        $school = $this->seedDraft(SchoolRegistrationAppProjectSeeder::class, SchoolRegistrationAppProjectSeeder::SLUG);
        $this->seedDraft(ReintegrationPlatformProjectSeeder::class, ReintegrationPlatformProjectSeeder::SLUG);
        $school->update(['published' => true]);

        $this->migration()->down();

        $this->assertSame([SchoolRegistrationAppProjectSeeder::SLUG], Project::withTrashed()->pluck('slug')->all());
    }
}
