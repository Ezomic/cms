<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * The keyword and audience landing pages that share one controller action and
 * one view. Copy lives in lang/{locale}/pages/{key}.php; this holds only what
 * is not translated: the slugs, the proof links and the copy date.
 *
 * The Enschede and remote pages predate this and keep their own views.
 */
final class LandingPages
{
    /**
     * The landing copy lives in lang files, so no updated_at tracks it.
     * Bump this date whenever a page's copy changes (sitemap lastmod).
     */
    public const COPY_UPDATED_AT = '2026-12-27';

    /**
     * Proof entries are keyed into `proof_items` of the page's lang file. A
     * `url` links to a public repository, a `project` slug links to the case
     * study, and an entry with neither is private work described generically.
     *
     * `ai_note` defaults to true; set it to false where the "AI as a working
     * method" note does not fit the page (no page does at the moment).
     *
     * @return array<string, array{slug: array{en: string, nl: string}, ai_note?: bool, proof: list<array{key: string, url?: string, project?: string}>}>
     */
    public static function all(): array
    {
        return [
            'languages' => [
                'slug' => ['en' => 'freelance-go-python-csharp-developer', 'nl' => 'freelance-go-python-csharp-ontwikkelaar'],
                // One example per language. The Python one is private work.
                'proof' => [
                    ['key' => 'filebox', 'url' => 'https://github.com/Ezomic/filebox'],
                    ['key' => 'sync'],
                    ['key' => 'overdub', 'url' => 'https://github.com/Ezomic/overdub'],
                ],
            ],
            'smallbusiness' => [
                'slug' => ['en' => 'custom-software-for-small-business', 'nl' => 'maatwerksoftware-voor-mkb'],
                'proof' => [
                    ['key' => 'school'],
                    ['key' => 'tracker', 'url' => 'https://github.com/Ezomic/tracker', 'project' => 'tracker'],
                ],
            ],
        ];
    }

    /**
     * Addresses of the landing pages that were removed (CMS-171), each with
     * the page that replaces it. They answer with a permanent redirect, so a
     * visitor or search engine that still has the old address ends up on the
     * closest page that stayed; the home page where none fits.
     *
     * @return array<string, string> old path => new path
     */
    public static function retired(): array
    {
        $languages = self::all()['languages']['slug'];
        $smallBusiness = self::all()['smallbusiness']['slug'];

        return [
            // Go, Python and C# / .NET were merged into one page.
            '/freelance-golang-developer' => '/'.$languages['en'],
            '/nl/freelance-go-ontwikkelaar' => '/nl/'.$languages['nl'],
            '/freelance-python-developer' => '/'.$languages['en'],
            '/nl/freelance-python-ontwikkelaar' => '/nl/'.$languages['nl'],
            '/freelance-csharp-dotnet-developer' => '/'.$languages['en'],
            '/nl/freelance-csharp-dotnet-ontwikkelaar' => '/nl/'.$languages['nl'],
            // For agencies: the remote page describes the same way of working.
            '/software-developer-for-agencies' => '/laravel-developer-remote',
            '/nl/software-ontwikkelaar-voor-bureaus' => '/nl/laravel-ontwikkelaar-remote',
            // For startups: the small business page.
            '/mvp-developer-for-startups' => '/'.$smallBusiness['en'],
            '/nl/mvp-ontwikkelaar-voor-startups' => '/nl/'.$smallBusiness['nl'],
            // Linux servers and self-hosting: no page that fits.
            '/linux-server-setup-and-self-hosting' => '/',
            '/nl/linux-servers-en-self-hosting' => '/nl',
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return list<string>
     */
    public static function projectSlugs(string $key): array
    {
        return array_values(array_filter(array_column(self::all()[$key]['proof'], 'project')));
    }

    public static function showsAiNote(string $key): bool
    {
        return self::all()[$key]['ai_note'] ?? true;
    }

    public static function copyUpdatedAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::COPY_UPDATED_AT);
    }
}
