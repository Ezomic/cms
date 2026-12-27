<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\Setting;
use App\Models\User;
use App\Support\PageViewToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ReportsPageViews;
use Tests\TestCase;

class ReferrerCaptureTest extends TestCase
{
    use RefreshDatabase;
    use ReportsPageViews;

    /**
     * The script sends document.referrer along with its report (CMS-175): the
     * report's own Referer header would be the page itself.
     *
     * @param  array{referer?: string}  $headers
     */
    private function visit(string $path = '/', array $headers = []): void
    {
        $this->visitAsPerson($path, $headers['referer'] ?? '');
    }

    public function test_the_referer_header_of_the_page_request_is_not_what_gets_stored(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER, 'referer' => 'https://header.example/'])
            ->get('/')->assertOk();
        $this->assertSame(0, PageView::count());

        $this->withHeaders(['referer' => 'https://header.example/']);
        $this->visitAsPerson('/', 'https://script.example/page');

        $this->assertSame('script.example', PageView::sole()->referrer_host);
    }

    public function test_it_records_the_referrer_host(): void
    {
        $this->visit('/', ['referer' => 'https://www.linkedin.com/feed/']);

        $this->assertSame('linkedin.com', PageView::sole()->referrer_host);
    }

    /**
     * The whole privacy position of this feature: a referrer URL can carry
     * search terms, session ids and usernames, and none of that is stored.
     *
     * @return array<string, array{0: string}>
     */
    public static function referrersWithSensitiveTails(): array
    {
        return [
            'search terms' => ['https://www.google.com/search?q=freelance+laravel+developer+amsterdam'],
            'session id' => ['https://example.com/dashboard?session=abc123&user=robbin'],
            'username in path' => ['https://forum.example.com/users/robbin/posts/42'],
            'fragment' => ['https://news.example.com/article#comment-99'],
        ];
    }

    #[DataProvider('referrersWithSensitiveTails')]
    public function test_it_stores_only_the_host(string $referrer): void
    {
        $this->visit('/', ['referer' => $referrer]);

        $stored = (string) PageView::sole()->referrer_host;

        $this->assertStringNotContainsString('/', $stored);
        $this->assertStringNotContainsString('?', $stored);
        $this->assertStringNotContainsString('#', $stored);
        $this->assertStringNotContainsString('robbin', $stored);
        $this->assertStringNotContainsString('freelance', $stored);
    }

    public function test_no_referrer_is_recorded_as_direct(): void
    {
        $this->visit('/');

        $this->assertSame(PageView::DIRECT, PageView::sole()->referrer_host);
    }

    public function test_an_empty_referrer_is_recorded_as_direct(): void
    {
        $this->visit('/', ['referer' => '   ']);

        $this->assertSame(PageView::DIRECT, PageView::sole()->referrer_host);
    }

    public function test_a_malformed_referrer_is_recorded_as_direct(): void
    {
        $this->visit('/', ['referer' => 'not a url at all']);

        $this->assertSame(PageView::DIRECT, PageView::sole()->referrer_host);
    }

    public function test_internal_navigation_counts_as_direct_not_a_traffic_source(): void
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        $this->visit('/work', ['referer' => 'https://'.$host.'/']);

        $this->assertSame(PageView::DIRECT, PageView::sole()->referrer_host);
    }

    public function test_the_www_prefix_is_normalised_away(): void
    {
        $this->visit('/', ['referer' => 'https://www.github.com/someone']);
        $this->visit('/work', ['referer' => 'https://github.com/someone']);

        $this->assertSame(['github.com'], PageView::pluck('referrer_host')->unique()->values()->all());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function hostsStartingWithWOrDot(): array
    {
        return [
            'www prefix' => ['https://www.example.com/x', 'example.com'],
            'wikipedia' => ['https://wikipedia.org/wiki/Laravel', 'wikipedia.org'],
            'weebly' => ['https://weebly.com/', 'weebly.com'],
            'www on wikipedia' => ['https://www.wikipedia.org/', 'wikipedia.org'],
            'www2 is not www' => ['https://www2.example.com/', 'www2.example.com'],
            'double www keeps one' => ['https://www.www.example.com/', 'www.example.com'],
        ];
    }

    #[DataProvider('hostsStartingWithWOrDot')]
    public function test_only_a_literal_www_prefix_is_stripped(string $referrer, string $expected): void
    {
        $this->visit('/', ['referer' => $referrer]);

        $this->assertSame($expected, PageView::sole()->referrer_host);
    }

    public function test_an_own_domain_starting_with_w_is_still_matched_as_direct(): void
    {
        config(['app.url' => 'https://www.wikipedia.test']);

        $this->visit('/', ['referer' => 'https://wikipedia.test/x']);

        $this->assertSame(PageView::DIRECT, PageView::sole()->referrer_host);
    }

    public function test_the_host_is_lowercased(): void
    {
        $this->visit('/', ['referer' => 'https://LinkedIn.COM/feed']);

        $this->assertSame('linkedin.com', PageView::sole()->referrer_host);
    }

    public function test_crawler_traffic_records_no_referrer_row_at_all(): void
    {
        $this->reportPageView(
            PageViewToken::issue('/'),
            'https://news.ycombinator.com/',
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        )->assertNoContent();

        $this->assertSame(0, PageView::count());
    }

    public function test_the_dashboard_lists_top_referrers(): void
    {
        Setting::updateOrCreate(['name' => Setting::PAGE_VIEWS_PEOPLE_ONLY_SINCE], ['value' => now()->subYear()->toDateTimeString()]);
        PageView::create(['path' => '/', 'referrer_host' => 'linkedin.com']);
        PageView::create(['path' => '/', 'referrer_host' => 'linkedin.com']);
        PageView::create(['path' => '/work', 'referrer_host' => 'github.com']);

        $this->actingAs(User::factory()->create())->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->where('topReferrers.0.host', 'linkedin.com')
                ->where('topReferrers.0.views', 2)
                ->where('topReferrers.1.host', 'github.com')
                ->where('topReferrers.1.views', 1)
                ->etc()
        );
    }

    public function test_the_dashboard_referrer_panel_ignores_rows_outside_the_window(): void
    {
        Setting::updateOrCreate(['name' => Setting::PAGE_VIEWS_PEOPLE_ONLY_SINCE], ['value' => now()->subYear()->toDateTimeString()]);
        PageView::create(['path' => '/', 'referrer_host' => 'fresh.example']);
        PageView::create(['path' => '/', 'referrer_host' => 'stale.example'])
            ->forceFill(['created_at' => now()->subDays(45)])->save();

        $this->actingAs(User::factory()->create())->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->where('topReferrers.0.host', 'fresh.example')
                ->count('topReferrers', 1)
                ->etc()
        );
    }
}
