<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\PageView;
use App\Models\PageViewTotal;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_dashboard_renders_the_inertia_component(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('projectCount')
                ->has('sparkline')
                ->has('topPaths')
                ->has('activity')
        );
    }

    public function test_activity_feed_hides_redundant_label_matching_subject_type(): void
    {
        $user = User::factory()->create();
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'updated',
            'subject_type' => 'Profile',
            'subject_label' => 'Profile',
        ]);

        $this->actingAs($user)->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('activity.0.action', 'updated')
                ->where('activity.0.subject', 'Profile')
                ->where('activity.0.label', null)
        );
    }

    public function test_activity_feed_shows_label_when_it_differs_from_subject_type(): void
    {
        $user = User::factory()->create();
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'updated',
            'subject_type' => 'Project',
            'subject_label' => 'Arbo SaaS',
        ]);

        $this->actingAs($user)->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->where('activity.0.subject', 'Project')
                ->where('activity.0.label', 'Arbo SaaS')
        );
    }

    public function test_page_view_count_includes_rolled_up_totals(): void
    {
        $user = User::factory()->create();
        PageView::create(['path' => '/']);
        PageView::create(['path' => '/work']);
        PageViewTotal::create(['path' => '/', 'views' => 5]);

        $this->actingAs($user)->get('/admin')->assertInertia(
            fn (Assert $page) => $page->where('pageViewCount', 7)
        );
    }

    private function countingPeopleSince(string $moment): void
    {
        Setting::updateOrCreate(['name' => Setting::PAGE_VIEWS_PEOPLE_ONLY_SINCE], ['value' => $moment]);
    }

    private function pageView(string $path, int $daysAgo = 0, string $referrer = PageView::DIRECT): void
    {
        PageView::create(['path' => $path, 'referrer_host' => $referrer])
            ->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
    }

    public function test_top_paths_cover_the_last_30_days_and_leave_the_rolled_up_history_out(): void
    {
        $this->countingPeopleSince(now()->subDays(60)->toDateTimeString());

        $this->pageView('/');
        $this->pageView('/docs', 3);
        $this->pageView('/docs', 10);
        $this->pageView('/docs', 20);
        $this->pageView('/work', 45);
        PageViewTotal::create(['path' => '/', 'views' => 10]);
        PageViewTotal::create(['path' => '/work', 'views' => 4]);

        $this->actingAs(User::factory()->create())->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->count('topPaths', 2)
                ->where('topPaths.0.path', '/docs')
                ->where('topPaths.0.views', 3)
                ->where('topPaths.1.path', '/')
                ->where('topPaths.1.views', 1)
                ->where('rankedFromStart', false)
                ->where('peopleOnlySince', now()->subDays(60)->toDateString())
                ->where('pageViewCount', 19)
                ->etc()
        );
    }

    /**
     * Before that day most rows are programs fetching pages. They would lead
     * both rankings for a month if the window reached back past it.
     */
    public function test_the_rankings_never_reach_back_past_the_day_counting_moved_to_the_browser(): void
    {
        $this->countingPeopleSince(now()->subDays(5)->toDateTimeString());

        for ($i = 0; $i < 6; $i++) {
            $this->pageView('/crawled', 12, 'spam.example');
        }
        $this->pageView('/work', 2, 'google.com');
        $this->pageView('/work', 1, 'google.com');
        $this->pageView('/', 1);

        $this->actingAs(User::factory()->create())->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->count('topPaths', 2)
                ->where('topPaths.0.path', '/work')
                ->where('topPaths.0.views', 2)
                ->where('topPaths.1.path', '/')
                ->where('topReferrers.0.host', 'google.com')
                ->where('topReferrers.0.views', 2)
                ->where('rankedFromStart', true)
                ->where('peopleOnlySince', now()->subDays(5)->toDateString())
                // The old figures stay in the totals and in the chart.
                ->where('pageViewCount', 9)
                ->where('sparkline', fn ($days) => collect($days)->sum() === 9)
                ->etc()
        );
    }

    public function test_the_start_date_is_stored_when_the_migration_runs(): void
    {
        $since = Setting::moment(Setting::PAGE_VIEWS_PEOPLE_ONLY_SINCE);

        $this->assertNotNull($since);
        $this->assertTrue($since->lessThanOrEqualTo(now()));
    }

    public function test_without_a_start_date_the_dashboard_still_renders(): void
    {
        Setting::query()->delete();
        $this->pageView('/', 3);

        $this->actingAs(User::factory()->create())->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->where('peopleOnlySince', null)
                ->where('rankedFromStart', false)
                ->where('topPaths.0.path', '/')
                ->etc()
        );
    }
}
