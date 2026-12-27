<?php

namespace App\Http\Controllers;

use App\Models\PageView;
use App\Support\PageViewToken;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Takes the report the script in the public layout sends once a page is on
 * a visitor's screen (CMS-175). robots.txt and the sitemap actively invite
 * crawlers, and many pose as a normal browser, so counting page requests
 * measured programs far more than people.
 */
class PageViewController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = $request->input('token');
        $path = PageViewToken::path(is_string($token) ? $token : null);

        if ($path === null) {
            return response()->noContent(422);
        }

        // Crawlers that do run scripts (search engines render pages) still say
        // who they are. They get the same answer as a visitor, and no row.
        if ($this->isAutomatedTraffic($request->userAgent())) {
            return response()->noContent();
        }

        $referrer = $request->input('referrer');

        // Counting is never worth an error in the visitor's browser.
        rescue(fn () => PageView::create([
            'path' => Str::limit($path, 255, ''),
            'referrer_host' => $this->referrerHost(is_string($referrer) ? $referrer : null),
        ]));

        return response()->noContent();
    }

    /**
     * The host, never the full referrer.
     *
     * A referrer URL can carry search terms, session ids and usernames in its
     * query string, so storing it whole would put personal data in the
     * database and drag the site into consent-banner territory. The host alone
     * answers the only question being asked: where did this visit come from.
     * Own-domain referrals are internal navigation, not a traffic source, and
     * are recorded as direct.
     */
    private function referrerHost(?string $referrer): string
    {
        if ($referrer === null || trim($referrer) === '') {
            return PageView::DIRECT;
        }

        $host = parse_url(trim($referrer), PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return PageView::DIRECT;
        }

        $host = Str::of($host)->lower()->chopStart('www.')->toString();

        return $host === Str::of((string) parse_url(config()->string('app.url'), PHP_URL_HOST))->lower()->chopStart('www.')->toString()
            ? PageView::DIRECT
            : Str::limit($host, 255, '');
    }

    /**
     * A missing user agent counts as automated: browsers always send one, so
     * an absent header means a script, a health check or a scraper hiding.
     */
    private function isAutomatedTraffic(?string $userAgent): bool
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return true;
        }

        $signatures = [
            'bot', 'crawl', 'spider', 'slurp', 'scrape', 'fetcher', 'monitor', 'uptime',
            'curl', 'wget', 'python-requests', 'http-client', 'httpx', 'axios', 'okhttp',
            'headless', 'lighthouse', 'pagespeed', 'phantomjs', 'puppeteer', 'playwright',
            'facebookexternalhit', 'whatsapp', 'telegram', 'discord', 'embedly', 'preview',
            'ahrefs', 'semrush', 'mj12', 'dotbot', 'petal', 'yandex', 'baidu', 'applebot',
        ];

        // Spaces stripped so "Google Bot" is caught alongside "Googlebot".
        $normalised = str_replace(' ', '', mb_strtolower($userAgent));

        return Str::contains($normalised, $signatures);
    }
}
