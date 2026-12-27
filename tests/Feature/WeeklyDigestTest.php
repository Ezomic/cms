<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\WeeklyDigest;
use App\Models\Booking;
use App\Models\ContactSubmission;
use App\Models\PageView;
use App\Models\Profile;
use App\Models\Setting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class WeeklyDigestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A Monday morning, when the schedule runs it: the digest covers the
        // Monday-to-Sunday week that just ended, 21 to 27 September.
        $this->travelTo(Carbon::parse('2026-09-28 07:00:00'));

        Profile::current()->update(['email' => 'owner@example.com']);
        Mail::fake();
    }

    private function pageView(string $path, string $at, ?string $referrer = PageView::DIRECT): void
    {
        PageView::create(['path' => $path, 'referrer_host' => $referrer])
            ->forceFill(['created_at' => Carbon::parse($at)])
            ->save();
    }

    private function pageViews(int $count, string $path, string $at, ?string $referrer = PageView::DIRECT): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->pageView($path, $at, $referrer);
        }
    }

    private function enquiry(bool $read = false, string $at = '2026-09-24 10:00:00'): void
    {
        ContactSubmission::create([
            'name' => 'Jane Client',
            'email' => 'jane@example.com',
            'message' => 'I would like to discuss a project.',
        ])->forceFill(['read_at' => $read ? now() : null, 'created_at' => Carbon::parse($at)])->save();
    }

    private function booking(string $bookedAt, ?string $cancelledAt = null): void
    {
        Booking::forceCreate([
            'uuid' => (string) Str::uuid(),
            'type' => 'Intro call',
            'starts_at' => Carbon::parse($bookedAt)->addWeek(),
            'ends_at' => Carbon::parse($bookedAt)->addWeek()->addMinutes(30),
            'guest_name' => 'Jane Doe',
            'guest_email' => 'jane@example.com',
            'guest_timezone' => 'Europe/Amsterdam',
            'locale' => 'nl',
            'booked_at' => Carbon::parse($bookedAt),
            'cancelled_at' => $cancelledAt === null ? null : Carbon::parse($cancelledAt),
        ]);
    }

    private function seedBusyWeek(): void
    {
        // The week being reported: 14 views, 6 of them from search engines.
        $this->pageViews(4, '/', '2026-09-21 00:00:00', 'linkedin.com');
        $this->pageViews(3, '/work', '2026-09-23 12:00:00', 'google.com');
        $this->pageView('/work', '2026-09-23 13:00:00', 'duckduckgo.com');
        $this->pageViews(2, '/work/acme', '2026-09-25 09:00:00');
        $this->pageView('/nl', '2026-09-26 18:00:00', 'google.nl');
        $this->pageView('/docs', '2026-09-27 23:59:59', 'bing.com');
        $this->pageView('/work/tag/laravel', '2026-09-27 10:00:00', null);
        $this->pageView('/docs', '2026-09-22 10:00:00', 'github.com');

        // The week before: 4 views, 1 from search.
        $this->pageViews(3, '/', '2026-09-14 08:00:00', 'github.com');
        $this->pageView('/', '2026-09-15 08:00:00', 'google.com');

        // Outside both weeks, on either side: never counted.
        $this->pageViews(5, '/cv.pdf', '2026-09-13 23:59:59', 'google.com');
        $this->pageViews(5, '/cv.pdf', '2026-09-28 06:00:00', 'google.com');

        // Three enquiries this week (two still unread), one the week before.
        $this->enquiry();
        $this->enquiry();
        $this->enquiry(read: true);
        $this->enquiry(read: true, at: '2026-09-16 10:00:00');

        // Two calls still on this week; a cancelled one does not count.
        $this->booking('2026-09-22 09:00:00');
        $this->booking('2026-09-27 21:00:00');
        $this->booking('2026-09-23 09:00:00', cancelledAt: '2026-09-24 09:00:00');
        $this->booking('2026-09-28 06:00:00');
    }

    public function test_it_queues_the_figures_for_the_week_that_just_ended_to_the_profile_address(): void
    {
        $this->seedBusyWeek();

        $this->artisan('digest:weekly')
            ->expectsOutputToContain('Weekly digest queued')
            ->assertExitCode(0);

        Mail::assertQueuedCount(1);
        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $this->assertTrue($mail->hasTo('owner@example.com'));
            $this->assertSame('21 to 27 September 2026', $mail->period);
            $this->assertSame(3, $mail->enquiries);
            $this->assertSame(1, $mail->previousEnquiries);
            $this->assertSame(2, $mail->bookings);
            $this->assertSame(0, $mail->previousBookings);
            $this->assertSame(2, $mail->unreadEnquiries);
            $this->assertSame(6, $mail->searchViews);
            $this->assertSame(1, $mail->previousSearchViews);
            $this->assertSame([
                ['path' => '/work', 'views' => 4],
                ['path' => '/docs', 'views' => 1],
                ['path' => '/nl', 'views' => 1],
            ], $mail->searchPages);
            $this->assertSame([
                ['host' => 'linkedin.com', 'views' => 4],
                ['host' => 'github.com', 'views' => 1],
            ], $mail->referrals);
            $this->assertSame(14, $mail->views);
            $this->assertSame(4, $mail->previousViews);

            return true;
        });
    }

    public function test_the_email_renders_the_figures(): void
    {
        $this->seedBusyWeek();

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $mail->assertHasSubject('Weekly digest: 21 to 27 September 2026');
            $mail->assertSeeInOrderInHtml(['Leads', 'Enquiries', '3', '1', 'Calls booked', '2', '0']);
            $mail->assertSeeInOrderInHtml(['From search engines', '6 visits', 'against 1 the week before']);
            $mail->assertSeeInOrderInHtml(['/work', '4', '/docs', '1', '/nl', '1']);
            $mail->assertSeeInOrderInHtml(['Other sites linking here', 'linkedin.com', '4', 'github.com', '1']);
            $mail->assertSeeInOrderInHtml(['From search engines', 'All page views: 14', '4 the week before']);
            $mail->assertSeeInHtml('2 unread enquiries');
            $mail->assertSeeInHtml(route('admin.contact-submissions.index', ['state' => 'unread']), false);

            return true;
        });
    }

    private function countingPeopleSince(string $moment): void
    {
        Setting::updateOrCreate(['name' => Setting::PAGE_VIEWS_PEOPLE_ONLY_SINCE], ['value' => $moment]);
    }

    /**
     * The week of 21 to 27 September lies wholly after the day counting moved
     * to the visitor's browser (CMS-175), the week before it does not.
     */
    public function test_a_week_counted_from_browsers_gets_its_own_section_with_the_top_pages(): void
    {
        $this->countingPeopleSince('2026-09-18 14:00:00');
        $this->seedBusyWeek();

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $this->assertTrue($mail->peopleOnly);
            $this->assertFalse($mail->previousPeopleOnly);
            $this->assertSame('18 September 2026', $mail->peopleOnlySince);
            $views = array_column($mail->pages, 'views');
            $sorted = $views;
            rsort($sorted);
            $this->assertCount(5, $mail->pages);
            $this->assertSame($sorted, $views);
            $this->assertSame(14, $mail->views);

            $mail->assertSeeInOrderInHtml(['Page views by people', '14 page views', 'against 4 the week before', 'cannot be compared yet']);
            $mail->assertSeeInHtml('Since 18 September 2026 a page view is reported by the visitor');
            $mail->assertDontSeeInHtml('All page views:');
            $mail->assertDontSeeInHtml('usually means a bot');

            return true;
        });
    }

    public function test_once_both_weeks_are_counted_from_browsers_they_are_compared_without_a_caveat(): void
    {
        $this->countingPeopleSince('2026-09-01 09:00:00');
        $this->seedBusyWeek();

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $this->assertTrue($mail->peopleOnly);
            $this->assertTrue($mail->previousPeopleOnly);
            $mail->assertSeeInHtml('Page views by people');
            $mail->assertDontSeeInHtml('cannot be compared yet');

            return true;
        });
    }

    public function test_a_week_that_started_before_the_change_keeps_the_footnote_and_names_the_date(): void
    {
        $this->countingPeopleSince('2026-09-23 12:00:00');
        $this->seedBusyWeek();

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $this->assertFalse($mail->peopleOnly);
            $mail->assertSeeInHtml('All page views: 14');
            $mail->assertSeeInHtml('From 23 September 2026 a page view is reported by the visitor');
            $mail->assertDontSeeInHtml('Page views by people');

            return true;
        });
    }

    public function test_a_week_spanning_two_months_names_both(): void
    {
        $this->travelTo(Carbon::parse('2026-10-05 07:00:00'));
        $this->pageView('/', '2026-10-01 10:00:00');

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, fn (WeeklyDigest $mail): bool => $mail->period === '28 September to 4 October 2026');
    }

    public function test_a_quiet_week_sends_nothing(): void
    {
        // Activity the week before and an enquiry already read do not make the
        // week that just ended any less quiet.
        $this->pageViews(3, '/', '2026-09-14 08:00:00');
        $this->enquiry(read: true, at: '2026-09-16 10:00:00');

        $this->artisan('digest:weekly')
            ->expectsOutputToContain('Nothing to report')
            ->assertExitCode(0);

        Mail::assertNothingOutgoing();
    }

    public function test_unread_enquiries_alone_are_worth_a_digest(): void
    {
        $this->enquiry();

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $this->assertSame(0, $mail->views);
            $this->assertSame(1, $mail->unreadEnquiries);
            $this->assertSame(1, $mail->enquiries);
            $mail->assertSeeInHtml('1 unread enquiry');

            return true;
        });
    }

    public function test_views_alone_are_worth_a_digest_and_leave_out_the_enquiries_section(): void
    {
        $this->pageView('/', '2026-09-22 10:00:00');

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail): bool {
            $mail->assertSeeInHtml('All page views: 1');
            $mail->assertDontSeeInHtml('unread');
            $mail->assertDontSeeInHtml('Other sites linking here');

            return true;
        });
    }

    public function test_a_booked_call_alone_is_worth_a_digest(): void
    {
        $this->booking('2026-09-24 09:00:00');

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertQueued(WeeklyDigest::class, fn (WeeklyDigest $mail): bool => $mail->bookings === 1);
    }

    public function test_it_is_queued_rather_than_sent_inline(): void
    {
        $this->pageView('/', '2026-09-22 10:00:00');

        $this->artisan('digest:weekly')->assertExitCode(0);

        Mail::assertNothingSent();
        Mail::assertQueued(WeeklyDigest::class);
    }

    public function test_without_a_profile_address_it_sends_nothing(): void
    {
        Profile::current()->update(['email' => null]);
        $this->pageView('/', '2026-09-22 10:00:00');

        $this->artisan('digest:weekly')
            ->expectsOutputToContain('No profile email')
            ->assertExitCode(0);

        Mail::assertNothingOutgoing();
    }

    public function test_a_send_failure_is_reported_and_never_fails_the_scheduled_run(): void
    {
        Exceptions::fake();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('Queue unavailable'));
        $this->pageView('/', '2026-09-22 10:00:00');

        $this->artisan('digest:weekly')
            ->expectsOutputToContain('Weekly digest could not be queued: Queue unavailable')
            ->assertExitCode(0);

        Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'Queue unavailable');
    }

    public function test_it_is_scheduled_for_monday_morning(): void
    {
        $this->artisan('schedule:list')->assertExitCode(0);

        $digest = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains((string) $event->command, 'digest:weekly'));

        $this->assertCount(1, $digest);
        $this->assertSame('0 7 * * 1', $digest->sole()->expression);
    }
}
