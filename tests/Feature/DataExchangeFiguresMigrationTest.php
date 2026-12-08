<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

class DataExchangeFiguresMigrationTest extends TestCase
{
    use RefreshDatabase;

    private Migration $migration;

    /** @var array<string, array{0: string, 1: string}> */
    private array $changes;

    protected function setUp(): void
    {
        parent::setUp();

        $migration = require database_path('migrations/2026_12_08_100100_drop_unverified_figures_from_data_exchange_portal.php');
        $this->assertInstanceOf(Migration::class, $migration);
        $this->migration = $migration;

        /** @var array<string, array{0: string, 1: string}> $changes */
        $changes = (new ReflectionClass($migration))->getConstant('CHANGES');
        $this->changes = $changes;
    }

    private function liveProject(): Project
    {
        return Project::create([
            'name' => 'Data-Exchange Portal',
            'slug' => 'data-exchange-portal',
            'published' => true,
            'sort_order' => 0,
            ...array_map(fn (array $values): string => $values[0], $this->changes),
        ]);
    }

    public function test_it_removes_every_figure_from_the_live_copy_in_both_languages(): void
    {
        $project = $this->liveProject();

        $this->migration->up();
        $project->refresh();

        foreach (array_keys($this->changes) as $column) {
            $value = (string) $project->getAttribute($column);
            $this->assertSame($this->changes[$column][1], $value, $column);
            $this->assertDoesNotMatchRegularExpression('/\b500\b|200[.,]000|20[.,]000|honderdduizenden|hundreds of thousands/', $value, $column);
        }
    }

    public function test_it_leaves_a_field_alone_that_was_edited_in_the_admin_since(): void
    {
        $project = $this->liveProject();
        $project->update(['outcome' => 'An outcome the owner wrote by hand.']);

        $this->migration->up();
        $project->refresh();

        $this->assertSame('An outcome the owner wrote by hand.', $project->outcome);
        $this->assertSame($this->changes['meta_description'][1], $project->meta_description);
    }

    public function test_down_restores_the_previous_copy(): void
    {
        $project = $this->liveProject();

        $this->migration->up();
        $this->migration->down();
        $project->refresh();

        $this->assertSame($this->changes['description_nl'][0], $project->description_nl);
    }

    public function test_it_does_nothing_without_the_project(): void
    {
        $this->migration->up();

        $this->assertSame(0, Project::withTrashed()->count());
    }
}
