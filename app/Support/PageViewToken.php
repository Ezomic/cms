<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

/**
 * Page views are counted from the visitor's browser, not when the page is
 * requested (CMS-175): a program that only fetches the HTML never runs the
 * script that reports the view, whatever user agent it sends.
 *
 * Each counted page carries a token that names its own path, signed with the
 * app key. The report endpoint takes the path from the token, so only a page
 * this site actually served can be counted, and nobody can post paths of
 * their own.
 */
final class PageViewToken
{
    /**
     * A tab opened in the background reports when it is first looked at,
     * which can be hours later. A day covers that and bounds how long a
     * scraped token stays usable.
     */
    private const MAX_AGE_SECONDS = 86400;

    public static function forRequest(Request $request): string
    {
        return self::issue('/'.ltrim($request->path(), '/'));
    }

    public static function issue(string $path): string
    {
        $payload = rtrim(strtr(base64_encode($path), '+/', '-_'), '=').'.'.now()->getTimestamp();

        return $payload.'.'.self::sign($payload);
    }

    /**
     * The path the token was issued for, or null when the token is missing,
     * altered or too old.
     */
    public static function path(?string $token): ?string
    {
        if ($token === null) {
            return null;
        }

        $parts = explode('.', $token);

        if (count($parts) !== 3 || ! ctype_digit($parts[1])) {
            return null;
        }

        [$encoded, $issuedAt, $signature] = $parts;

        if (! hash_equals(self::sign($encoded.'.'.$issuedAt), $signature)) {
            return null;
        }

        $age = now()->getTimestamp() - (int) $issuedAt;

        if ($age < 0 || $age > self::MAX_AGE_SECONDS) {
            return null;
        }

        $path = base64_decode(strtr($encoded, '-_', '+/'), true);

        return is_string($path) && str_starts_with($path, '/') ? $path : null;
    }

    private static function sign(string $payload): string
    {
        return hash_hmac('sha256', 'page-view:'.$payload, Config::string('app.key'));
    }
}
