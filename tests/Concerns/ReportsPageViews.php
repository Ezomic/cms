<?php

namespace Tests\Concerns;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * A page view is reported by the script in the public layout (CMS-175), which
 * the test client does not run. These helpers do what a browser does: load
 * the page, then post the token it was served with.
 */
trait ReportsPageViews
{
    protected const BROWSER = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';

    /**
     * The token a page was served with, or null when it carries no report
     * script at all.
     */
    protected function pageViewTokenOn(string $path, string $userAgent = self::BROWSER): ?string
    {
        $html = $this->withHeaders(['User-Agent' => $userAgent])->get($path)->assertOk()->getContent() ?: '';

        return preg_match('/JSON\.stringify\(\{token: "([^"]+)"/', $html, $match) === 1 ? $match[1] : null;
    }

    /**
     * @return TestResponse<Response>
     */
    protected function reportPageView(?string $token, ?string $referrer = '', ?string $userAgent = self::BROWSER): TestResponse
    {
        return $this->call(
            'POST',
            route('page-views.store'),
            server: ['HTTP_USER_AGENT' => $userAgent, 'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: (string) json_encode(['token' => $token, 'referrer' => $referrer]),
        );
    }

    /**
     * Load a page and report the view, as a person's browser would.
     */
    protected function visitAsPerson(string $path = '/', ?string $referrer = '', string $userAgent = self::BROWSER): void
    {
        $token = $this->pageViewTokenOn($path, $userAgent);
        $this->assertNotNull($token, "{$path} carries no page view token");

        $this->reportPageView($token, $referrer, $userAgent)->assertNoContent();
    }
}
