<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Skill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CMS-170: the skills list agreed on 2026-12-27, and no heading or button
 * that calls the 2018-2022 client work "recent".
 */
class SkillsListAndWordingTest extends TestCase
{
    use RefreshDatabase;

    /** The list that was live on production on 2026-12-27, with its sort orders. */
    private const LIVE = [
        'Back-end' => ['PHP 8.x' => 1, 'Laravel' => 2, 'REST APIs' => 3, 'MySQL' => 4, 'Python' => 5, 'Go' => 6],
        'Front-end' => ['Vue.js 3' => 5, 'TypeScript' => 6, 'Modern JavaScript' => 7, 'Inertia.js' => 8, 'Tailwind CSS' => 9],
        'Tooling' => ['Git' => 10, 'Vite' => 11, 'Scrum / Agile' => 12, 'Linux' => 13],
    ];

    private const AGREED = [
        'Back-end' => ['PHP', 'Laravel', 'PostgreSQL', 'REST APIs', 'Python', 'Go', 'C# / .NET'],
        'Front-end' => ['Vue.js 3', 'TypeScript', 'Inertia.js', 'Tailwind CSS'],
        'Tooling' => ['Git', 'Linux', 'CI/CD', 'Self-hosting'],
    ];

    private const REMOVED = ['PHP 8.x', 'MySQL', 'Modern JavaScript', 'Vite', 'Scrum / Agile'];

    private function runMigration(string $method): void
    {
        $migration = require database_path('migrations/2026_12_27_100000_bring_the_skills_list_up_to_date.php');
        $this->assertInstanceOf(Migration::class, $migration);
        $migration->{$method}();
    }

    private function seedLiveSkills(): void
    {
        foreach (self::LIVE as $category => $skills) {
            foreach ($skills as $name => $sortOrder) {
                Skill::create(['category' => $category, 'name' => $name, 'sort_order' => $sortOrder]);
            }
        }
    }

    /**
     * What a visitor sees: categories and names in display order.
     *
     * @return array<string, list<string>>
     */
    private function shown(): array
    {
        return Skill::ordered()->get()
            ->groupBy('category')
            ->map(fn ($skills) => $skills->pluck('name')->values()->all())
            ->all();
    }

    public function test_the_migration_turns_the_live_list_into_the_agreed_list(): void
    {
        $this->seedLiveSkills();

        $this->runMigration('up');

        $this->assertSame(self::AGREED, $this->shown());
    }

    public function test_running_it_twice_changes_nothing_more(): void
    {
        $this->seedLiveSkills();

        $this->runMigration('up');
        $rows = Skill::withTrashed()->count();
        $this->runMigration('up');

        $this->assertSame(self::AGREED, $this->shown());
        $this->assertSame($rows, Skill::withTrashed()->count());
    }

    public function test_renamed_skills_keep_their_row_and_dropped_ones_go_to_the_trash(): void
    {
        $this->seedLiveSkills();
        $php = Skill::where('name', 'PHP 8.x')->firstOrFail();
        $mysql = Skill::where('name', 'MySQL')->firstOrFail();

        $this->runMigration('up');

        $this->assertSame('PHP', $php->refresh()->name);
        $this->assertSame('PostgreSQL', $mysql->refresh()->name);

        foreach (['Modern JavaScript', 'Vite', 'Scrum / Agile'] as $name) {
            $this->assertSoftDeleted('skills', ['name' => $name]);
        }
    }

    public function test_a_skill_added_in_the_admin_stays_after_the_agreed_ones(): void
    {
        $this->seedLiveSkills();
        Skill::create(['category' => 'Tooling', 'name' => 'Docker', 'sort_order' => 2]);

        $this->runMigration('up');

        $this->assertSame(['Git', 'Linux', 'CI/CD', 'Self-hosting', 'Docker'], $this->shown()['Tooling']);
    }

    public function test_a_database_without_these_categories_is_left_alone(): void
    {
        Skill::create(['category' => 'Infra & Ops', 'name' => 'MySQL', 'sort_order' => 0]);

        $this->runMigration('up');

        $this->assertSame(['Infra & Ops' => ['MySQL']], $this->shown());
    }

    public function test_an_existing_postgresql_entry_is_kept_and_mysql_is_dropped(): void
    {
        $this->seedLiveSkills();
        Skill::create(['category' => 'Back-end', 'name' => 'PostgreSQL', 'sort_order' => 9]);

        $this->runMigration('up');

        $this->assertSame(self::AGREED['Back-end'], $this->shown()['Back-end']);
        $this->assertSoftDeleted('skills', ['name' => 'MySQL']);
    }

    public function test_rolling_back_restores_the_live_list(): void
    {
        $this->seedLiveSkills();

        $this->runMigration('up');
        $this->runMigration('down');

        $this->assertSame(
            array_map(fn (array $skills): array => array_keys($skills), self::LIVE),
            $this->shown(),
        );
    }

    public function test_the_home_page_and_working_with_me_show_the_agreed_skills_in_both_languages(): void
    {
        $this->seedLiveSkills();
        $this->get('/')->assertOk();

        $this->runMigration('up');

        // English first, Dutch last: setLocale() leaks into later requests.
        foreach (['/', '/docs', '/nl', '/nl/docs'] as $path) {
            $html = $this->get($path)->assertOk()->getContent() ?: '';

            foreach (self::AGREED as $names) {
                $list = '<ul>'.implode('', array_map(fn (string $name): string => '<li>'.e($name).'</li>', $names)).'</ul>';
                $this->assertStringContainsString($list, $html, "{$path}: ".implode(', ', $names));
            }

            foreach (self::REMOVED as $name) {
                $this->assertStringNotContainsString('<li>'.e($name).'</li>', $html, "{$path}: {$name}");
            }
        }
    }

    public function test_no_heading_or_button_calls_the_work_recent(): void
    {
        foreach (['BlueVi', 'Bioscape'] as $i => $name) {
            Project::create(['name' => $name, 'client_name' => 'Client '.$i, 'body' => '<p>x</p>', 'published' => true, 'sort_order' => $i]);
        }
        Skill::create(['category' => 'Back-end', 'name' => 'Laravel', 'sort_order' => 0]);

        $expected = [
            '/' => ['Client work', 'Case studies.', 'See the work'],
            '/docs' => ['Projects built with this stack'],
            '/nl' => ['Klantwerk', 'Case studies.', 'Bekijk projecten'],
            '/nl/docs' => ['Projecten gebouwd met deze stack'],
        ];

        foreach ($expected as $path => $labels) {
            $response = $this->get($path)->assertOk();

            foreach ($labels as $label) {
                $response->assertSeeText($label);
            }

            $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#si', '', $response->getContent() ?: '') ?? '');
            $this->assertDoesNotMatchRegularExpression('/\brecente?\b/i', $text, $path);
        }
    }

    public function test_the_home_page_work_section_does_not_repeat_its_heading_as_its_label(): void
    {
        foreach (['en', 'nl'] as $locale) {
            $this->assertNotSame(
                rtrim(__('site.work_headline', [], $locale), '.'),
                __('site.work_label', [], $locale),
                $locale,
            );
        }
    }

    public function test_the_landing_pages_name_postgresql_in_the_stack_line(): void
    {
        $paths = [
            route('landing.enschede'),
            route('landing.remote'),
            route('nl.landing.enschede'),
            route('nl.landing.remote'),
        ];

        foreach ($paths as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSeeText('Laravel, Vue.js, PostgreSQL')
                ->assertDontSeeText('MySQL');
        }
    }
}
