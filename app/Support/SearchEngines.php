<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Tells a search engine referrer apart from every other source.
 *
 * Works on the stored referrer_host: lowercased, "www." already stripped.
 * Visits from search are the one traffic source that new or rewritten copy
 * can move, so the weekly digest reports them on their own.
 */
final class SearchEngines
{
    /** Hosts matched exactly or as a parent domain (nl.search.yahoo.com). */
    private const DOMAINS = [
        'bing.com',
        'duckduckgo.com',
        'ecosia.org',
        'startpage.com',
        'qwant.com',
        'search.brave.com',
        'yahoo.com',
        'kagi.com',
        'baidu.com',
    ];

    public static function isSearchEngine(string $host): bool
    {
        // Every Google country domain: google.com, google.nl, google.co.uk.
        if (preg_match('/(^|\.)google\.[a-z]{2,3}(\.[a-z]{2})?$/', $host) === 1) {
            return true;
        }

        // Yandex runs on country domains too.
        if (preg_match('/(^|\.)yandex\.[a-z]{2,3}$/', $host) === 1) {
            return true;
        }

        foreach (self::DOMAINS as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
