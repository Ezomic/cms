<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaticAssetResponsesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function assets(): array
    {
        return [
            'robots' => ['/robots.txt', 'max-age=86400, public'],
            'sitemap' => ['/sitemap.xml', 'max-age=3600, public'],
            'og home' => ['/og/home.png', 'max-age=604800, public'],
            'og project' => ['/og/work/acme.png', 'max-age=604800, public'],
            'cv' => ['/cv.pdf', 'max-age=3600, public'],
            'cv nl' => ['/nl/cv.pdf', 'max-age=3600, public'],
        ];
    }

    #[DataProvider('assets')]
    public function test_assets_served_by_laravel_set_no_cookies_and_are_cacheable(string $path, string $cacheControl): void
    {
        Project::create(['name' => 'Acme', 'published' => true, 'sort_order' => 0]);

        $response = $this->get($path);

        $response->assertOk();
        $this->assertSame([], $response->headers->getCookies(), $path);
        $this->assertSame($cacheControl, $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_the_dutch_cv_is_still_rendered_in_dutch(): void
    {
        Profile::current()->update(['name' => 'Robbin Thijssen']);

        $this->get('/cv.pdf')->assertHeader('Content-Disposition', 'attachment; filename=robbin-thijssen-cv.pdf');
        $this->get('/nl/cv.pdf')->assertHeader('Content-Disposition', 'attachment; filename=robbin-thijssen-cv-nl.pdf');
    }

    public function test_pages_still_get_a_session(): void
    {
        $this->assertNotSame([], $this->get('/')->headers->getCookies());
    }
}
