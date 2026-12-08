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
    public const COPY_UPDATED_AT = '2026-12-08';

    /**
     * Proof entries are keyed into `proof_items` of the page's lang file. A
     * `url` links to a public repository, a `project` slug links to the case
     * study, and an entry with neither is private work described generically.
     *
     * `ai_note` defaults to true; set it to false where the "AI as a working
     * method" note does not fit the page.
     *
     * @return array<string, array{slug: array{en: string, nl: string}, ai_note?: bool, proof: list<array{key: string, url?: string, project?: string}>}>
     */
    public static function all(): array
    {
        return [
            'go' => [
                'slug' => ['en' => 'freelance-golang-developer', 'nl' => 'freelance-go-ontwikkelaar'],
                'proof' => [
                    ['key' => 'filebox', 'url' => 'https://github.com/Ezomic/filebox'],
                    ['key' => 'streambox', 'url' => 'https://github.com/Ezomic/streambox'],
                ],
            ],
            'python' => [
                'slug' => ['en' => 'freelance-python-developer', 'nl' => 'freelance-python-ontwikkelaar'],
                'proof' => [
                    ['key' => 'sync'],
                    ['key' => 'transcripts'],
                    ['key' => 'tooling'],
                ],
            ],
            'dotnet' => [
                'slug' => ['en' => 'freelance-csharp-dotnet-developer', 'nl' => 'freelance-csharp-dotnet-ontwikkelaar'],
                'proof' => [
                    ['key' => 'overdub', 'url' => 'https://github.com/Ezomic/overdub'],
                    ['key' => 'core', 'url' => 'https://github.com/Ezomic/valheim-core'],
                ],
            ],
            'agencies' => [
                'slug' => ['en' => 'software-developer-for-agencies', 'nl' => 'software-ontwikkelaar-voor-bureaus'],
                'proof' => [
                    ['key' => 'bluevi', 'project' => 'bluevi'],
                    ['key' => 'portal', 'project' => 'data-exchange-portal'],
                    ['key' => 'bioscape', 'project' => 'bioscape'],
                ],
            ],
            'founders' => [
                'slug' => ['en' => 'mvp-developer-for-startups', 'nl' => 'mvp-ontwikkelaar-voor-startups'],
                'proof' => [
                    ['key' => 'tracker', 'url' => 'https://github.com/Ezomic/tracker', 'project' => 'tracker'],
                    ['key' => 'school'],
                ],
            ],
            'smallbusiness' => [
                'slug' => ['en' => 'custom-software-for-small-business', 'nl' => 'maatwerksoftware-voor-mkb'],
                'proof' => [
                    ['key' => 'school'],
                    ['key' => 'tracker', 'url' => 'https://github.com/Ezomic/tracker', 'project' => 'tracker'],
                ],
            ],
            'linux' => [
                'slug' => ['en' => 'linux-server-setup-and-self-hosting', 'nl' => 'linux-servers-en-self-hosting'],
                // Server work has no prototype to build, so the note would not fit.
                'ai_note' => false,
                'proof' => [
                    ['key' => 'filebox', 'url' => 'https://github.com/Ezomic/filebox'],
                    ['key' => 'streambox', 'url' => 'https://github.com/Ezomic/streambox'],
                    ['key' => 'ownserver'],
                ],
            ],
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
