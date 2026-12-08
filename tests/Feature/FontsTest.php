<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FontsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<array{string}>
     */
    public static function publicUrls(): array
    {
        return [
            ['/'],
            ['/work'],
            ['/docs'],
            ['/this-page-does-not-exist'],
        ];
    }

    #[DataProvider('publicUrls')]
    public function test_public_pages_self_host_fonts_without_google_cdn(string $url): void
    {
        $response = $this->get($url);

        $response->assertSee(asset('fonts/fonts.css'), false);
        $response->assertDontSee('fonts.googleapis.com');
        $response->assertDontSee('fonts.gstatic.com');
    }

    public function test_the_stylesheet_no_longer_declares_space_grotesk(): void
    {
        $css = (string) file_get_contents(public_path('fonts/fonts.css'));

        $this->assertStringNotContainsString('Space Grotesk', $css);
        $this->assertFileDoesNotExist(public_path('fonts/SpaceGrotesk.woff2'));
        $this->assertStringContainsString("font-family: 'IBM Plex Mono'", $css);
    }
}
