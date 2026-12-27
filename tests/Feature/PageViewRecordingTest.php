<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\Project;
use App\Support\LandingPages;
use App\Support\PageViewToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ReportsPageViews;
use Tests\TestCase;

/**
 * CMS-175: a page view is reported by the visitor's browser. Fetching the
 * page records nothing, whatever the user agent says.
 */
class PageViewRecordingTest extends TestCase
{
    use RefreshDatabase;
    use ReportsPageViews;

    /**
     * Every public page offers its view for counting under its own path. Kept
     * as one test over the whole list so a newly added public page that
     * forgets its token is caught here rather than silently missing from the
     * dashboard.
     *
     * @return array<string, array{0: string}>
     */
    public static function publicPaths(): array
    {
        $paths = [
            'home' => ['/'],
            'docs' => ['/docs'],
            'work' => ['/work'],
            'blog' => ['/blog'],
            'enschede' => ['/laravel-developer-enschede'],
            'remote' => ['/laravel-developer-remote'],
            'home nl' => ['/nl'],
            'docs nl' => ['/nl/docs'],
            'work nl' => ['/nl/work'],
            'blog nl' => ['/nl/blog'],
            'enschede nl' => ['/nl/laravel-ontwikkelaar-enschede'],
            'remote nl' => ['/nl/laravel-ontwikkelaar-remote'],
        ];

        foreach (LandingPages::all() as $key => $page) {
            $paths[$key] = ['/'.$page['slug']['en']];
            $paths[$key.' nl'] = ['/nl/'.$page['slug']['nl']];
        }

        return $paths;
    }

    #[DataProvider('publicPaths')]
    public function test_fetching_a_public_page_records_nothing_and_reporting_it_records_one_view(string $path): void
    {
        $token = $this->pageViewTokenOn($path);

        $this->assertNotNull($token);
        $this->assertSame(0, PageView::count(), 'a plain GET with a browser user agent was counted');

        $this->reportPageView($token)->assertNoContent();

        $this->assertSame(1, PageView::count());
        $this->assertSame(1, PageView::where('path', $path)->count());
    }

    public function test_project_and_tag_pages_are_counted_under_their_own_path(): void
    {
        Project::create(['name' => 'Acme Site', 'tags' => 'laravel', 'published' => true, 'sort_order' => 0]);

        $this->visitAsPerson('/work/tag/laravel');
        $this->visitAsPerson('/work/acme-site');

        $this->assertSame(1, PageView::where('path', '/work/tag/laravel')->count());
        $this->assertSame(1, PageView::where('path', '/work/acme-site')->count());
    }

    public function test_a_draft_preview_offers_nothing_to_count(): void
    {
        $project = Project::create(['name' => 'Draft', 'published' => false, 'sort_order' => 0]);

        $html = $this->get(URL::signedRoute('project.preview', $project))->assertOk()->getContent() ?: '';

        $this->assertStringNotContainsString(route('page-views.store', [], false), $html);
    }

    public function test_the_not_found_page_offers_nothing_to_count(): void
    {
        $html = $this->get('/no-such-page')->assertNotFound()->getContent() ?: '';

        $this->assertStringNotContainsString(route('page-views.store', [], false), $html);
    }

    public function test_the_script_waits_until_the_page_is_on_screen_and_skips_automated_browsers(): void
    {
        $html = $this->get('/')->assertOk()->getContent() ?: '';

        $this->assertStringContainsString('navigator.webdriver', $html);
        $this->assertStringContainsString("document.visibilityState !== 'visible'", $html);
        $this->assertStringContainsString("credentials: 'omit'", $html);
        $this->assertStringContainsString('referrer: document.referrer', $html);
    }

    /**
     * Search engines and some crawlers do run scripts, and still say who they
     * are.
     *
     * @return array<string, array{0: string}>
     */
    public static function crawlerAgents(): array
    {
        return [
            'googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'],
            'bingbot' => ['Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)'],
            'ahrefs' => ['Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)'],
            'curl' => ['curl/8.4.0'],
            'wget' => ['Wget/1.21.3'],
            'python requests' => ['python-requests/2.31.0'],
            'headless chrome' => ['Mozilla/5.0 (X11; Linux x86_64) HeadlessChrome/126.0.0.0'],
            'facebook link preview' => ['facebookexternalhit/1.1'],
            'uptime monitor' => ['Better Uptime Bot'],
            'spaced bot name' => ['Some Weird Search Bot/1.0'],
        ];
    }

    #[DataProvider('crawlerAgents')]
    public function test_a_report_from_a_crawler_is_answered_and_not_recorded(string $userAgent): void
    {
        $this->reportPageView(PageViewToken::issue('/'), userAgent: $userAgent)->assertNoContent();

        $this->assertSame(0, PageView::count());
    }

    public function test_a_report_without_a_user_agent_is_not_recorded(): void
    {
        $this->reportPageView(PageViewToken::issue('/'), userAgent: null)->assertNoContent();
        $this->reportPageView(PageViewToken::issue('/'), userAgent: '  ')->assertNoContent();

        $this->assertSame(0, PageView::count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function browserAgents(): array
    {
        return [
            'chrome' => [self::BROWSER],
            'safari ios' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1'],
            'firefox' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:127.0) Gecko/20100101 Firefox/127.0'],
        ];
    }

    #[DataProvider('browserAgents')]
    public function test_real_browsers_are_recorded(string $userAgent): void
    {
        $this->visitAsPerson('/', userAgent: $userAgent);

        $this->assertSame(1, PageView::count());
    }

    /**
     * Only a path this site put in a token of its own can be counted.
     *
     * @return array<string, array{0: mixed}>
     */
    public static function unacceptableTokens(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'a bare path' => ['/admin'],
            'garbage' => ['abc.def.ghi'],
            'not a string' => [['/']],
            'unsigned' => [rtrim(strtr(base64_encode('/admin'), '+/', '-_'), '=').'.'.time().'.'.str_repeat('0', 64)],
        ];
    }

    #[DataProvider('unacceptableTokens')]
    public function test_a_report_without_a_token_of_ours_is_rejected(mixed $token): void
    {
        $this->postJson(route('page-views.store'), ['token' => $token, 'path' => '/admin'], ['User-Agent' => self::BROWSER])
            ->assertStatus(422);

        $this->assertSame(0, PageView::count());
    }

    public function test_a_token_cannot_be_moved_to_another_path(): void
    {
        [, $issuedAt, $signature] = explode('.', PageViewToken::issue('/'));
        $forged = rtrim(strtr(base64_encode('/admin/login'), '+/', '-_'), '=').'.'.$issuedAt.'.'.$signature;

        $this->reportPageView($forged)->assertStatus(422);

        $this->assertSame(0, PageView::count());
    }

    public function test_a_token_stops_working_after_a_day(): void
    {
        $token = PageViewToken::issue('/');

        $this->travel(23)->hours();
        $this->reportPageView($token)->assertNoContent();

        $this->travel(2)->hours();
        $this->reportPageView($token)->assertStatus(422);

        $this->assertSame(1, PageView::count());
    }

    public function test_repeated_reports_from_one_address_are_limited(): void
    {
        $token = PageViewToken::issue('/');

        for ($i = 0; $i < 30; $i++) {
            $this->reportPageView($token)->assertNoContent();
        }

        $this->reportPageView($token)->assertStatus(429);

        $this->assertSame(30, PageView::count());
    }

    public function test_the_report_sets_no_cookie(): void
    {
        $response = $this->reportPageView(PageViewToken::issue('/'))->assertNoContent();

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_a_failure_to_store_the_view_is_not_the_visitors_problem(): void
    {
        Schema::drop('page_views');

        $this->reportPageView(PageViewToken::issue('/'))->assertNoContent();
    }
}
