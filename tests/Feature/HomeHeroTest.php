<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    private function hero(string $html): string
    {
        $start = strpos($html, '<header class="hero">');
        $end = strpos($html, '</header>', (int) $start);

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }

    public function test_the_hero_has_one_primary_button_and_one_secondary_link_to_the_work(): void
    {
        $hero = $this->hero($this->get('/')->getContent() ?: '');

        $this->assertSame(1, substr_count($hero, 'btn pri'));
        $this->assertSame(1, substr_count($hero, 'btn sec'));
        $this->assertStringContainsString('See recent work', $hero);
        $this->assertStringNotContainsString(route('landing.enschede'), $hero);
        $this->assertStringNotContainsString(route('landing.remote'), $hero);
        $this->assertStringNotContainsString(route('cv'), $hero);
    }

    public function test_the_landing_page_links_stay_in_the_footer(): void
    {
        $html = $this->get('/')->getContent() ?: '';
        $footer = substr($html, (int) strpos($html, '<footer class="site">'));

        $this->assertStringContainsString(route('landing.enschede'), $footer);
        $this->assertStringContainsString(route('landing.remote'), $footer);
    }

    public function test_the_featured_testimonial_sits_in_the_hero_card_and_is_not_repeated_below(): void
    {
        Testimonial::create(['quote' => 'Shipped on time.', 'author_name' => 'A Client', 'author_role' => 'Founder', 'featured' => true]);

        $html = $this->get('/')->getContent() ?: '';

        $this->assertStringContainsString('Shipped on time.', $this->hero($html));
        $this->assertSame(1, substr_count($html, 'Shipped on time.'));
        $this->assertStringNotContainsString('id="testimonial-carousel"', $html);
    }

    public function test_further_featured_testimonials_go_to_the_carousel(): void
    {
        Testimonial::create(['quote' => 'Older quote.', 'author_name' => 'B', 'featured' => true])
            ->forceFill(['created_at' => now()->subDay()])->save();
        Testimonial::create(['quote' => 'Newest quote.', 'author_name' => 'A', 'featured' => true]);

        $html = $this->get('/')->getContent() ?: '';

        $this->assertStringContainsString('Newest quote.', $this->hero($html));
        $this->assertStringNotContainsString('Older quote.', $this->hero($html));
        $this->assertStringContainsString('Older quote.', $html);
    }

    public function test_the_dutch_hero_shows_the_dutch_quote(): void
    {
        Testimonial::create(['quote' => 'Great work.', 'quote_nl' => 'Goed werk.', 'author_name' => 'A', 'featured' => true]);

        $this->get('/');
        $html = $this->get('/nl')->getContent() ?: '';

        $this->assertStringContainsString('Goed werk.', $this->hero($html));
    }

    public function test_without_a_photo_the_card_shows_initials(): void
    {
        Profile::current()->update(['name' => 'Robbin Thijssen']);

        $hero = $this->hero($this->get('/')->getContent() ?: '');

        $this->assertStringContainsString('<span class="avatar mono" aria-hidden="true">RT</span>', $hero);
        $this->assertStringNotContainsString('<img class="avatar"', $hero);
    }

    public function test_with_a_photo_file_the_card_shows_it_with_dimensions(): void
    {
        $path = public_path(HomeController::PROFILE_PHOTO);
        $this->assertFileDoesNotExist($path);

        @mkdir(dirname($path), 0777, true);
        $image = imagecreatetruecolor(120, 90);
        imagejpeg($image, $path);

        try {
            $hero = $this->hero($this->get('/')->getContent() ?: '');
        } finally {
            unlink($path);
        }

        $this->assertMatchesRegularExpression('#<img class="avatar" src="http://localhost/images/profile\.jpg\?v=\d+" width="120" height="90"#', $hero);
    }

    public function test_without_a_testimonial_the_card_lists_recent_client_work_only(): void
    {
        foreach (['Client One', 'Client Two', 'Client Three', 'Client Four'] as $i => $name) {
            Project::create(['name' => $name, 'client_name' => 'Acme '.$i, 'body' => '<p>x</p>', 'published' => true, 'sort_order' => $i + 1]);
        }
        Project::create(['name' => 'Side Tool', 'own_product' => true, 'body' => '<p>x</p>', 'published' => true, 'sort_order' => 0]);

        $hero = $this->hero($this->get('/')->getContent() ?: '');

        $this->assertStringContainsString('Recent client work', $hero);
        $this->assertStringContainsString('href="'.route('project.show', 'client-one').'">Client One</a>', $hero);
        $this->assertStringContainsString('Client Three', $hero);
        $this->assertStringNotContainsString('Client Four', $hero);
        $this->assertStringNotContainsString('Side Tool', $hero);
    }

    public function test_a_testimonial_replaces_the_client_work_list(): void
    {
        Project::create(['name' => 'Client One', 'body' => '<p>x</p>', 'published' => true, 'sort_order' => 0]);
        Testimonial::create(['quote' => 'Shipped on time.', 'author_name' => 'A', 'featured' => true]);

        $hero = $this->hero($this->get('/')->getContent() ?: '');

        $this->assertStringContainsString('Shipped on time.', $hero);
        $this->assertStringNotContainsString('Recent client work', $hero);
    }

    public function test_the_dutch_client_work_label_is_dutch(): void
    {
        Project::create(['name' => 'Client One', 'body' => '<p>x</p>', 'published' => true, 'sort_order' => 0]);

        $this->get('/');
        $this->assertStringContainsString('Recent klantwerk', $this->hero($this->get('/nl')->getContent() ?: ''));
    }

    public function test_a_home_cache_written_by_the_previous_release_is_not_read(): void
    {
        Cache::forever('home.page.data.en', ['profile' => [], 'skills' => [], 'projects' => [['name' => 'Old shape', 'slug' => 'x']], 'testimonials' => []]);

        $this->get('/')->assertOk()->assertDontSee('Old shape');
    }

    public function test_each_fact_appears_once_on_the_home_page(): void
    {
        Profile::current()->update(['available' => true, 'city' => 'Enschede']);

        $html = $this->get('/')->getContent() ?: '';

        $this->assertSame(1, substr_count($html, 'Available for new projects'));
        $this->assertSame(1, substr_count($html, 'Enschede, NL'));
        $this->assertSame(1, substr_count($html, 'Both, EU-wide'));
        $this->assertSame(1, substr_count($html, 'I reply within one working day.'));
        $this->assertStringNotContainsString('business day', $html);
    }
}
