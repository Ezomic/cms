<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\SearchEngines;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SearchEnginesTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function hosts(): array
    {
        return [
            'google.com' => ['google.com', true],
            'google.nl' => ['google.nl', true],
            'google.co.uk' => ['google.co.uk', true],
            'news.google.com' => ['news.google.com', true],
            'bing.com' => ['bing.com', true],
            'duckduckgo.com' => ['duckduckgo.com', true],
            'nl.search.yahoo.com' => ['nl.search.yahoo.com', true],
            'ecosia.org' => ['ecosia.org', true],
            'search.brave.com' => ['search.brave.com', true],
            'yandex.ru' => ['yandex.ru', true],
            'direct' => ['direct', false],
            'linkedin.com' => ['linkedin.com', false],
            'github.com' => ['github.com', false],
            'brave.com' => ['brave.com', false],
            'notgoogle.com' => ['notgoogle.com', false],
            'google.example.org' => ['google.example.org', false],
        ];
    }

    #[DataProvider('hosts')]
    public function test_it_recognises_search_engine_hosts(string $host, bool $expected): void
    {
        $this->assertSame($expected, SearchEngines::isSearchEngine($host));
    }
}
