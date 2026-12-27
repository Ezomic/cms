<?php

namespace Tests\Feature;

use App\Models\Project;
use Database\Seeders\ReintegrationPlatformProjectSeeder;
use Database\Seeders\SchoolRegistrationAppProjectSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * CMS-167: the reworded text reaches a draft that is still as the first
 * migration left it, and never one the owner has edited or published.
 */
class DraftCaseStudyRewordingTest extends TestCase
{
    use RefreshDatabase;

    private const EARLIER = [
        'description' => 'Earlier description.',
        'outcome' => 'Earlier outcome.',
        'body' => '<p>Earlier body.</p>',
        'meta_description' => 'Earlier meta description.',
        'description_nl' => 'Eerdere beschrijving.',
        'outcome_nl' => 'Eerder resultaat.',
        'body_nl' => '<p>Eerdere tekst.</p>',
        'meta_description_nl' => 'Eerdere metabeschrijving.',
    ];

    /**
     * @return array<string, array{0: SchoolRegistrationAppProjectSeeder|ReintegrationPlatformProjectSeeder}>
     */
    public static function drafts(): array
    {
        return [
            'school registration app' => [new SchoolRegistrationAppProjectSeeder],
            're-integration platform' => [new ReintegrationPlatformProjectSeeder],
        ];
    }

    private function migration(): Migration
    {
        $migration = require database_path('migrations/2026_12_27_190000_reword_the_two_draft_case_studies.php');
        $this->assertInstanceOf(Migration::class, $migration);

        return $migration;
    }

    /**
     * The draft as the first migration left it, holding the earlier wording:
     * created and never saved again.
     *
     * @param  array<string, mixed>  $extra
     */
    private function earlierDraft(string $slug, array $extra = []): Project
    {
        return Project::create([
            'slug' => $slug,
            'name' => 'Draft',
            'published' => false,
            ...self::EARLIER,
            ...$extra,
        ]);
    }

    #[DataProvider('drafts')]
    public function test_an_untouched_draft_gets_the_reworded_text(SchoolRegistrationAppProjectSeeder|ReintegrationPlatformProjectSeeder $seeder): void
    {
        $draft = $this->earlierDraft($seeder::SLUG);

        $this->migration()->up();

        $draft->refresh();

        foreach ($seeder->copy() as $field => $text) {
            $this->assertSame($text, $draft->getAttribute($field), $field);
        }

        $this->assertFalse($draft->published);
    }

    #[DataProvider('drafts')]
    public function test_a_draft_the_owner_edited_keeps_his_text(SchoolRegistrationAppProjectSeeder|ReintegrationPlatformProjectSeeder $seeder): void
    {
        $draft = $this->earlierDraft($seeder::SLUG);

        $this->travelTo(now()->addMinute(), fn () => $draft->update(['outcome' => 'Edited in the admin.']));

        $this->migration()->up();

        $draft->refresh();

        $this->assertSame('Edited in the admin.', $draft->outcome);
        $this->assertSame(self::EARLIER['body'], $draft->body);
        $this->assertSame(self::EARLIER['body_nl'], $draft->body_nl);
    }

    #[DataProvider('drafts')]
    public function test_a_published_case_study_is_left_alone(SchoolRegistrationAppProjectSeeder|ReintegrationPlatformProjectSeeder $seeder): void
    {
        $draft = $this->earlierDraft($seeder::SLUG, ['published' => true]);

        $this->migration()->up();

        $this->assertSame(self::EARLIER['body'], $draft->refresh()->body);
    }

    #[DataProvider('drafts')]
    public function test_a_trashed_draft_is_left_alone(SchoolRegistrationAppProjectSeeder|ReintegrationPlatformProjectSeeder $seeder): void
    {
        $draft = $this->earlierDraft($seeder::SLUG);
        Project::withoutTimestamps(fn () => $draft->delete());

        $this->migration()->up();

        $this->assertSame(self::EARLIER['body'], Project::withTrashed()->findOrFail($draft->id)->body);
    }

    public function test_it_creates_nothing_when_the_drafts_do_not_exist(): void
    {
        $this->migration()->up();

        $this->assertSame(0, Project::withTrashed()->count());
    }

    public function test_a_second_run_changes_nothing(): void
    {
        $seeder = new SchoolRegistrationAppProjectSeeder;
        $draft = $this->earlierDraft($seeder::SLUG);

        $this->migration()->up();
        $after = $draft->refresh()->updated_at;

        $this->travelTo(now()->addMinute(), fn () => $this->migration()->up());

        $this->assertEquals($after, $draft->refresh()->updated_at);
    }

    public function test_down_keeps_the_reworded_text(): void
    {
        $seeder = new ReintegrationPlatformProjectSeeder;
        $draft = $this->earlierDraft($seeder::SLUG);

        $this->migration()->up();
        $this->migration()->down();

        $this->assertSame($seeder->copy()['body'], $draft->refresh()->body);
    }
}
