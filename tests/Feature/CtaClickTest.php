<?php

namespace Tests\Feature;

use App\Mail\WeeklyDigest;
use App\Models\CtaClick;
use App\Models\PageView;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use App\Support\PageViewToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\ReportsPageViews;
use Tests\TestCase;

/**
 * CMS-176: clicks on the five contact buttons are counted, with the button
 * and the page, through the same kind of report as a page view (CMS-175).
 */
class CtaClickTest extends TestCase
{
    use RefreshDatabase;
    use ReportsPageViews;

    /**
     * @return TestResponse<Response>
     */
    private function reportClick(mixed $token, mixed $button, ?string $userAgent = self::BROWSER): TestResponse
    {
        return $this->call(
            'POST',
            route('cta-clicks.store'),
            server: ['HTTP_USER_AGENT' => $userAgent, 'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: (string) json_encode(['token' => $token, 'button' => $button]),
        );
    }

    private function click(string $button, string $path, string $at = 'now'): void
    {
        CtaClick::create(['button' => $button, 'path' => $path])
            ->forceFill(['created_at' => Carbon::parse($at)])->save();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function buttons(): array
    {
        return array_map(fn (string $button): array => [$button], array_combine(array_keys(CtaClick::BUTTONS), array_keys(CtaClick::BUTTONS)));
    }

    #[DataProvider('buttons')]
    public function test_a_click_report_stores_the_button_and_the_page_it_was_on(string $button): void
    {
        $token = $this->pageViewTokenOn('/laravel-developer-enschede');

        $this->reportClick($token, $button)->assertNoContent();

        $click = CtaClick::sole();
        $this->assertSame($button, $click->button);
        $this->assertSame('/laravel-developer-enschede', $click->path);
    }

    public function test_the_five_buttons_are_the_ones_agreed_in_the_ticket(): void
    {
        $this->assertSame(['book_call', 'start_project', 'get_in_touch', 'email', 'cv'], array_keys(CtaClick::BUTTONS));
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function unknownButtons(): array
    {
        return [
            'unknown name' => ['newsletter'],
            'a label instead of the key' => ['Book a call'],
            'empty' => [''],
            'missing' => [null],
            'not a string' => [['book_call']],
        ];
    }

    #[DataProvider('unknownButtons')]
    public function test_an_unknown_button_is_rejected(mixed $button): void
    {
        $this->reportClick(PageViewToken::issue('/'), $button)->assertStatus(422);

        $this->assertSame(0, CtaClick::count());
    }

    public function test_a_click_without_a_token_of_ours_is_rejected(): void
    {
        $this->reportClick(null, 'book_call')->assertStatus(422);
        $this->reportClick('/admin', 'book_call')->assertStatus(422);
        $this->reportClick('abc.def.ghi', 'book_call')->assertStatus(422);

        $this->assertSame(0, CtaClick::count());
    }

    public function test_clicks_by_declared_crawlers_are_left_out_like_page_views(): void
    {
        $token = PageViewToken::issue('/');

        $this->reportClick($token, 'cv', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')->assertNoContent();
        $this->reportClick($token, 'cv', 'Mozilla/5.0 (X11; Linux x86_64) HeadlessChrome/126.0.0.0')->assertNoContent();
        $this->reportClick($token, 'cv', null)->assertNoContent();

        $this->assertSame(0, CtaClick::count());
    }

    public function test_repeated_click_reports_from_one_address_are_limited(): void
    {
        $token = PageViewToken::issue('/');

        for ($i = 0; $i < 30; $i++) {
            $this->reportClick($token, 'email')->assertNoContent();
        }

        $this->reportClick($token, 'email')->assertStatus(429);
    }

    public function test_the_report_sets_no_cookie_and_stores_nothing_about_the_visitor(): void
    {
        $response = $this->reportClick(PageViewToken::issue('/'), 'book_call')->assertNoContent();

        $this->assertSame([], $response->headers->getCookies());
        $this->assertSame(['id', 'button', 'path', 'created_at'], array_keys(CtaClick::sole()->getAttributes()));
    }

    /**
     * The buttons are plain links with a marker the script reads: they work
     * without scripts, and the script only listens.
     */
    public function test_the_buttons_are_marked_on_the_pages_that_carry_them(): void
    {
        Profile::current()->update(['email' => 'hello@example.com']);
        Project::create(['name' => 'Client Site', 'client_name' => 'Acme', 'body' => '<p>x</p>', 'published' => true, 'sort_order' => 0]);
        Project::create(['name' => 'Own Tool', 'own_product' => true, 'body' => '<p>x</p>', 'published' => true, 'sort_order' => 1]);

        $expected = [
            '/' => ['book_call', 'get_in_touch', 'email', 'cv'],
            '/work' => ['book_call', 'get_in_touch', 'cv'],
            '/docs' => ['get_in_touch', 'cv'],
            '/work/client-site' => ['start_project', 'get_in_touch', 'cv'],
            '/work/own-tool' => ['get_in_touch', 'cv'],
            '/laravel-developer-enschede' => ['book_call', 'start_project', 'get_in_touch', 'email', 'cv'],
            '/laravel-developer-remote' => ['book_call', 'start_project', 'get_in_touch', 'cv'],
            '/freelance-go-python-csharp-developer' => ['book_call', 'start_project', 'get_in_touch', 'cv'],
        ];

        foreach ($expected as $path => $buttons) {
            $html = $this->get($path)->assertOk()->getContent() ?: '';

            preg_match_all('/<a [^>]*data-cta="([a-z_]+)"/', $html, $matches);
            $found = array_values(array_unique($matches[1]));
            sort($found);
            sort($buttons);

            $this->assertSame($buttons, $found, $path);
            $this->assertStringContainsString("closest('[data-cta]')", $html, $path);
            $this->assertStringNotContainsString('preventDefault', substr($html, (int) strpos($html, "closest('[data-cta]')"), 600), $path);
        }
    }

    public function test_every_marker_in_the_views_names_a_counted_button(): void
    {
        $markers = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile()) {
                preg_match_all('/data-cta="([^"]+)"/', (string) file_get_contents($file->getPathname()), $matches);
                array_push($markers, ...$matches[1]);
            }
        }

        $this->assertNotEmpty($markers);
        $this->assertSame([], array_values(array_diff(array_unique($markers), array_keys(CtaClick::BUTTONS))));
        $this->assertSame([], array_values(array_diff(array_keys(CtaClick::BUTTONS), array_unique($markers))));
    }

    public function test_the_dashboard_shows_clicks_per_button_and_page_for_the_last_30_days(): void
    {
        $this->click('book_call', '/');
        $this->click('book_call', '/', '-3 days');
        $this->click('book_call', '/laravel-developer-enschede', '-10 days');
        $this->click('cv', '/docs', '-20 days');
        $this->click('cv', '/docs', '-45 days');

        $this->actingAs(User::factory()->create())->get('/admin')->assertInertia(
            fn (Assert $page) => $page
                ->count('ctaClicks', 5)
                ->where('ctaClicks.0.button', 'book_call')
                ->where('ctaClicks.0.label', 'Book a call')
                ->where('ctaClicks.0.clicks', 3)
                ->where('ctaClicks.0.pages.0', ['path' => '/', 'clicks' => 2])
                ->where('ctaClicks.0.pages.1', ['path' => '/laravel-developer-enschede', 'clicks' => 1])
                ->where('ctaClicks.1.button', 'start_project')
                ->where('ctaClicks.1.clicks', 0)
                ->where('ctaClicks.1.pages', [])
                ->where('ctaClicks.4.button', 'cv')
                ->where('ctaClicks.4.clicks', 1)
                ->etc()
        );
    }

    public function test_the_weekly_email_shows_the_weeks_clicks_against_the_week_before(): void
    {
        // A Monday morning: the digest covers 21 to 27 September.
        $this->travelTo(Carbon::parse('2026-09-28 07:00:00'));
        Profile::current()->update(['email' => 'owner@example.com']);
        Mail::fake();

        $this->click('book_call', '/', '2026-09-22 10:00:00');
        $this->click('book_call', '/', '2026-09-23 10:00:00');
        $this->click('book_call', '/laravel-developer-enschede', '2026-09-24 10:00:00');
        $this->click('email', '/', '2026-09-25 10:00:00');
        $this->click('book_call', '/', '2026-09-16 10:00:00');
        $this->click('cv', '/docs', '2026-09-28 06:00:00');
        PageView::create(['path' => '/'])->forceFill(['created_at' => Carbon::parse('2026-09-22 10:00:00')])->save();

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $this->assertSame(['label' => 'Book a call', 'clicks' => 3, 'previous' => 1], $mail->clicks[0]);
            $this->assertSame(['label' => 'Email link', 'clicks' => 1, 'previous' => 0], $mail->clicks[3]);
            $this->assertSame(['label' => 'CV download', 'clicks' => 0, 'previous' => 0], $mail->clicks[4]);
            $this->assertSame(['label' => 'Book a call', 'path' => '/', 'clicks' => 2], $mail->clickPages[0]);

            $mail->assertSeeInOrderInHtml(['Leads', 'Contact buttons', 'Book a call', '3', '1', 'Email link', '1', '0', 'From search engines']);
            $mail->assertSeeInOrderInHtml(['On page', 'Book a call', '/', '2']);

            return true;
        });
    }

    public function test_a_week_without_clicks_leaves_the_section_out(): void
    {
        $this->travelTo(Carbon::parse('2026-09-28 07:00:00'));
        Profile::current()->update(['email' => 'owner@example.com']);
        Mail::fake();
        PageView::create(['path' => '/'])->forceFill(['created_at' => Carbon::parse('2026-09-22 10:00:00')])->save();

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $this->assertSame([], $mail->clicks);
            $mail->assertDontSeeInHtml('Contact buttons');

            return true;
        });
    }

    public function test_old_clicks_are_pruned_on_the_page_view_schedule(): void
    {
        $this->click('cv', '/', '-120 days');
        $this->click('cv', '/', '-91 days');
        $this->click('cv', '/', '-5 days');

        $this->artisan('page-views:prune', ['--days' => 90])
            ->expectsOutputToContain('Pruned 2 cta_click rows')
            ->assertExitCode(0);

        $this->assertSame(1, CtaClick::count());
    }
}
