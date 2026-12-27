<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Crawlers, HTTP clients, headless browsers and link-preview bots that say
 * who they are (CMS-107). Programs that only fetch HTML never reach the
 * reporting endpoints at all (CMS-175); this catches the ones that run the
 * page's script, as search engines do.
 */
final class AutomatedTraffic
{
    private const SIGNATURES = [
        'bot', 'crawl', 'spider', 'slurp', 'scrape', 'fetcher', 'monitor', 'uptime',
        'curl', 'wget', 'python-requests', 'http-client', 'httpx', 'axios', 'okhttp',
        'headless', 'lighthouse', 'pagespeed', 'phantomjs', 'puppeteer', 'playwright',
        'facebookexternalhit', 'whatsapp', 'telegram', 'discord', 'embedly', 'preview',
        'ahrefs', 'semrush', 'mj12', 'dotbot', 'petal', 'yandex', 'baidu', 'applebot',
    ];

    /**
     * A missing user agent counts as automated: browsers always send one, so
     * an absent header means a script, a health check or a scraper hiding.
     */
    public static function is(?string $userAgent): bool
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return true;
        }

        // Spaces stripped so "Google Bot" is caught alongside "Googlebot".
        return Str::contains(str_replace(' ', '', mb_strtolower($userAgent)), self::SIGNATURES);
    }
}
