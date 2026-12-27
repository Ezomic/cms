<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\WeeklyDigest;
use App\Models\Booking;
use App\Models\ContactSubmission;
use App\Models\CtaClick;
use App\Models\PageView;
use App\Models\Profile;
use App\Models\Setting;
use App\Support\SearchEngines;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendWeeklyDigest extends Command
{
    protected $signature = 'digest:weekly';

    protected $description = 'Queue an email to the profile address summarising last week\'s leads and search traffic';

    public function handle(): int
    {
        $email = Profile::current()->email;

        if (! $email) {
            $this->info('No profile email set, weekly digest skipped.');

            return self::SUCCESS;
        }

        // The Monday-to-Sunday week that has fully ended, so a rerun later in
        // the week reports the same figures as the scheduled run did.
        $end = now()->toImmutable()->startOfWeek(CarbonInterface::MONDAY);
        $start = $end->subWeek();

        $traffic = $this->traffic($start, $end);
        $previousTraffic = $this->traffic($start->subWeek(), $start);

        // Since CMS-175 a view is reported by the visitor's browser, so the
        // totals count people. A week that started before that moment still
        // holds automated traffic posing as browsers: its total swings for
        // reasons no content change causes, and stays a footnote. A week that
        // lies wholly after it gets its own section, with the top pages.
        $peopleOnlySince = Setting::moment(Setting::PAGE_VIEWS_PEOPLE_ONLY_SINCE);

        $digest = new WeeklyDigest(
            period: $this->period($start, $end->subDay()),
            enquiries: ContactSubmission::where('created_at', '>=', $start)->where('created_at', '<', $end)->count(),
            previousEnquiries: ContactSubmission::where('created_at', '>=', $start->subWeek())->where('created_at', '<', $start)->count(),
            bookings: $this->bookings($start, $end),
            previousBookings: $this->bookings($start->subWeek(), $start),
            unreadEnquiries: ContactSubmission::whereNull('read_at')->count(),
            searchViews: $this->searchViews($traffic),
            previousSearchViews: $this->searchViews($previousTraffic),
            searchPages: $this->searchPages($traffic),
            referrals: $this->referrals($traffic),
            views: $this->total($traffic),
            previousViews: $this->total($previousTraffic),
            pages: $this->pages($traffic),
            clicks: $this->clicks($start, $end),
            clickPages: $this->clickPages($start, $end),
            peopleOnlySince: $peopleOnlySince?->format('j F Y'),
            peopleOnly: $peopleOnlySince !== null && $peopleOnlySince->lessThanOrEqualTo($start),
            previousPeopleOnly: $peopleOnlySince !== null && $peopleOnlySince->lessThanOrEqualTo($start->subWeek()),
        );

        if ($digest->isQuiet()) {
            $this->info('Nothing to report for '.$digest->period.', weekly digest skipped.');

            return self::SUCCESS;
        }

        // A digest is a nudge, not a record: a failure is reported, and the
        // scheduled run still succeeds.
        try {
            Mail::to($email)->queue($digest);
        } catch (Throwable $e) {
            report($e);
            $this->error('Weekly digest could not be queued: '.$e->getMessage());

            return self::SUCCESS;
        }

        $this->info('Weekly digest queued for '.$digest->period.'.');

        return self::SUCCESS;
    }

    /**
     * Page views in the window, counted per path and referrer host. Small
     * enough on a portfolio site to classify the hosts in PHP, which keeps
     * the search engine list out of SQL.
     *
     * @return Collection<int, array{path: string, host: string, views: int}>
     */
    private function traffic(CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        /** @var Builder<PageView> $query */
        $query = PageView::where('created_at', '>=', $from)->where('created_at', '<', $until);

        return $query
            ->selectRaw('path, referrer_host, count(*) as views')
            ->groupBy('path', 'referrer_host')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'path' => is_string($row->path ?? null) ? $row->path : '',
                'host' => is_string($row->referrer_host ?? null) ? $row->referrer_host : PageView::DIRECT,
                'views' => $this->toInt($row->views ?? 0),
            ])
            ->values();
    }

    private function period(CarbonImmutable $first, CarbonImmutable $last): string
    {
        $format = match (true) {
            $first->format('Y-m') === $last->format('Y-m') => 'j',
            $first->year === $last->year => 'j F',
            default => 'j F Y',
        };

        return $first->format($format).' to '.$last->format('j F Y');
    }

    /**
     * Clicks per contact button in the week, against the week before
     * (CMS-176). Empty when nobody clicked anything in either week.
     *
     * @return list<array{label: string, clicks: int, previous: int}>
     */
    private function clicks(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $week = $this->clicksPerButton($from, $until);
        $previous = $this->clicksPerButton($from->subWeek(), $from);

        if ($week === [] && $previous === []) {
            return [];
        }

        $rows = [];

        foreach (CtaClick::BUTTONS as $button => $label) {
            $rows[] = ['label' => $label, 'clicks' => $week[$button] ?? 0, 'previous' => $previous[$button] ?? 0];
        }

        return $rows;
    }

    /**
     * @return array<string, int>
     */
    private function clicksPerButton(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $counts = [];

        $rows = CtaClick::where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw('button, count(*) as clicks')
            ->groupBy('button')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            if (is_string($row->button ?? null)) {
                $counts[$row->button] = $this->toInt($row->clicks ?? 0);
            }
        }

        return $counts;
    }

    /**
     * Where the week's clicks happened: the five busiest button and page
     * pairs.
     *
     * @return list<array{label: string, path: string, clicks: int}>
     */
    private function clickPages(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $pairs = [];

        $rows = CtaClick::where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw('button, path, count(*) as clicks')
            ->groupBy('button', 'path')
            ->orderByDesc('clicks')
            ->orderBy('path')
            ->orderBy('button')
            ->limit(5)
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            if (is_string($row->button ?? null) && is_string($row->path ?? null)) {
                $pairs[] = [
                    'label' => CtaClick::BUTTONS[$row->button] ?? $row->button,
                    'path' => $row->path,
                    'clicks' => $this->toInt($row->clicks ?? 0),
                ];
            }
        }

        return $pairs;
    }

    /**
     * Calls booked in the window that are still on.
     */
    private function bookings(CarbonImmutable $from, CarbonImmutable $until): int
    {
        return Booking::where('booked_at', '>=', $from)
            ->where('booked_at', '<', $until)
            ->whereNull('cancelled_at')
            ->count();
    }

    /**
     * @param  Collection<int, array{path: string, host: string, views: int}>  $traffic
     */
    private function total(Collection $traffic): int
    {
        return $this->toInt($traffic->sum('views'));
    }

    /**
     * @param  Collection<int, array{path: string, host: string, views: int}>  $traffic
     */
    private function searchViews(Collection $traffic): int
    {
        return $this->toInt($traffic->filter(fn (array $row): bool => SearchEngines::isSearchEngine($row['host']))->sum('views'));
    }

    /**
     * The pages search engines sent visitors to: where new copy is landing.
     *
     * @param  Collection<int, array{path: string, host: string, views: int}>  $traffic
     * @return list<array{path: string, views: int}>
     */
    private function searchPages(Collection $traffic): array
    {
        $top = $this->top($traffic->filter(fn (array $row): bool => SearchEngines::isSearchEngine($row['host'])), 'path');

        return array_map(fn (array $row): array => ['path' => $row['name'], 'views' => $row['views']], $top);
    }

    /**
     * The most viewed pages, whatever brought the visitor there.
     *
     * @param  Collection<int, array{path: string, host: string, views: int}>  $traffic
     * @return list<array{path: string, views: int}>
     */
    private function pages(Collection $traffic): array
    {
        return array_map(fn (array $row): array => ['path' => $row['name'], 'views' => $row['views']], $this->top($traffic, 'path'));
    }

    /**
     * Other sites linking here: neither direct nor a search engine.
     *
     * @param  Collection<int, array{path: string, host: string, views: int}>  $traffic
     * @return list<array{host: string, views: int}>
     */
    private function referrals(Collection $traffic): array
    {
        $top = $this->top($traffic->reject(fn (array $row): bool => $row['host'] === PageView::DIRECT || SearchEngines::isSearchEngine($row['host'])), 'host');

        return array_map(fn (array $row): array => ['host' => $row['name'], 'views' => $row['views']], $top);
    }

    /**
     * The five biggest groups by views, ties broken alphabetically.
     *
     * @param  Collection<int, array{path: string, host: string, views: int}>  $rows
     * @param  'path'|'host'  $key
     * @return list<array{name: string, views: int}>
     */
    private function top(Collection $rows, string $key): array
    {
        $totals = [];

        foreach ($rows as $row) {
            $totals[$row[$key]] = ($totals[$row[$key]] ?? 0) + $row['views'];
        }

        $top = [];

        foreach ($totals as $name => $views) {
            $top[] = ['name' => (string) $name, 'views' => $views];
        }

        usort($top, fn (array $a, array $b): int => [$b['views'], $a['name']] <=> [$a['views'], $b['name']]);

        return array_slice($top, 0, 5);
    }

    private function toInt(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
