<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\Post;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ReportsPageViews;
use Tests\TestCase;

/**
 * CMS-169: the blog is back at /blog, in English and Dutch, and starts empty.
 */
class BlogTest extends TestCase
{
    use RefreshDatabase;
    use ReportsPageViews;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function blogPost(string $title, string $publishedAt = '2027-01-10 09:00:00', array $attributes = []): Post
    {
        return Post::create([
            'title' => $title,
            'excerpt' => 'Excerpt of '.$title,
            'body' => '<p>Body of '.$title.'</p>',
            'published' => true,
            'published_at' => Carbon::parse($publishedAt),
            ...$attributes,
        ]);
    }

    private function julyMigration(): Migration
    {
        $migration = require database_path('migrations/2026_12_27_150000_unpublish_the_july_2026_posts.php');
        $this->assertInstanceOf(Migration::class, $migration);

        return $migration;
    }

    public function test_the_list_shows_only_published_posts_newest_first(): void
    {
        $this->blogPost('Older Post', '2027-01-05 09:00:00');
        $this->blogPost('Newest Post', '2027-02-01 09:00:00');
        $this->blogPost('Middle Post', '2027-01-20 09:00:00');
        $this->blogPost('Draft Post', '2027-03-01 09:00:00', ['published' => false]);

        $this->get('/blog')
            ->assertOk()
            ->assertSeeInOrder(['Newest Post', 'Middle Post', 'Older Post'])
            ->assertSee('Excerpt of Newest Post')
            ->assertSee('href="'.route('blog.show', ['slug' => 'newest-post']).'"', false)
            ->assertSee('1 February 2027')
            ->assertDontSee('Draft Post')
            ->assertDontSee('noindex', false);
    }

    public function test_the_empty_blog_answers_in_both_languages_and_asks_not_to_be_indexed(): void
    {
        $this->get('/blog')
            ->assertOk()
            ->assertSee('<h1>From the blog.</h1>', false)
            ->assertSee('No posts yet.')
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get('/nl/blog')
            ->assertOk()
            ->assertSee('<html lang="nl">', false)
            ->assertSee('<h1>Uit het blog.</h1>', false)
            ->assertSee('Nog geen artikelen.');
    }

    public function test_a_post_has_its_own_page_with_title_date_and_meta_in_both_languages(): void
    {
        $this->blogPost('Handing Over A Project', '2027-01-10 09:00:00', [
            'meta_title' => 'Handover checklist',
            'meta_description' => 'What to check before a handover.',
            'title_nl' => 'Een project overdragen',
            'excerpt_nl' => 'Samenvatting in het Nederlands.',
            'body_nl' => '<p>Nederlandse tekst.</p>',
            'meta_title_nl' => 'Checklist voor een overdracht',
            'meta_description_nl' => 'Wat je controleert voor een overdracht.',
        ]);

        $this->get('/blog/handing-over-a-project')
            ->assertOk()
            ->assertSee('<h1>Handing Over A Project</h1>', false)
            ->assertSee('<title>Handover checklist · ', false)
            ->assertSee('<meta name="description" content="What to check before a handover.">', false)
            ->assertSee('<time datetime="2027-01-10">10 January 2027</time>', false)
            ->assertSee('<p>Body of Handing Over A Project</p>', false)
            ->assertSee('<link rel="canonical" href="'.route('blog.show', ['slug' => 'handing-over-a-project']).'">', false)
            ->assertSee('<link rel="alternate" hreflang="nl" href="'.route('nl.blog.show', ['slug' => 'handing-over-a-project']).'">', false)
            ->assertSee('"@type": "BlogPosting"', false)
            ->assertSee('"datePublished": "2027-01-10T09:00:00+00:00"', false);

        // Application::setLocale() writes app.locale, so Dutch requests go last.
        $this->get('/nl/blog/handing-over-a-project')
            ->assertOk()
            ->assertSee('<html lang="nl">', false)
            ->assertSee('<h1>Een project overdragen</h1>', false)
            ->assertSee('<title>Checklist voor een overdracht · ', false)
            ->assertSee('<meta name="description" content="Wat je controleert voor een overdracht.">', false)
            ->assertSee('<time datetime="2027-01-10">10 januari 2027</time>', false)
            ->assertSee('<p>Nederlandse tekst.</p>', false)
            ->assertSee('Samenvatting in het Nederlands.')
            ->assertDontSee('Body of Handing Over A Project');

        $this->get('/nl/blog')->assertSee('Een project overdragen')->assertSee('10 januari 2027');
    }

    public function test_without_meta_fields_the_title_and_excerpt_are_used(): void
    {
        $this->blogPost('Plain Post');

        $this->get('/blog/plain-post')
            ->assertSee('<title>Plain Post · ', false)
            ->assertSee('<meta name="description" content="Excerpt of Plain Post">', false);
    }

    public function test_a_dutch_page_without_dutch_text_shows_the_english_post(): void
    {
        $this->blogPost('English Only');

        $this->get('/nl/blog/english-only')->assertOk()->assertSee('<h1>English Only</h1>', false)->assertSee('Body of English Only');
    }

    public function test_an_unpublished_or_unknown_post_is_not_found(): void
    {
        $this->blogPost('Draft Post', '2027-01-10 09:00:00', ['published' => false]);
        $trashed = $this->blogPost('Trashed Post');
        $trashed->delete();

        $this->get('/blog/draft-post')->assertNotFound();
        $this->get('/blog/trashed-post')->assertNotFound();
        $this->get('/blog/does-not-exist')->assertNotFound();
        $this->get('/nl/blog/draft-post')->assertNotFound();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function julyPosts(): array
    {
        return array_map(fn (string $slug): array => [$slug], array_combine(Post::RETIRED_SLUGS, Post::RETIRED_SLUGS));
    }

    #[DataProvider('julyPosts')]
    public function test_the_address_of_a_july_post_redirects_permanently_to_the_list(string $slug): void
    {
        Post::create(['title' => 'Old '.$slug, 'slug' => $slug, 'published' => false, 'published_at' => Carbon::parse('2026-07-03 10:20:38')]);

        $this->get("/blog/{$slug}")->assertStatus(301)->assertRedirect(route('blog.index'));
        $this->get("/nl/blog/{$slug}")->assertStatus(301)->assertRedirect(route('nl.blog.index'));
    }

    public function test_there_are_five_july_posts_and_they_redirect_even_when_the_row_is_gone(): void
    {
        $this->assertCount(5, Post::RETIRED_SLUGS);

        $this->get('/blog/'.Post::RETIRED_SLUGS[0])->assertStatus(301)->assertRedirect(route('blog.index'));
    }

    public function test_a_july_post_that_is_published_again_shows_instead_of_redirecting(): void
    {
        $this->blogPost('Back On Purpose', '2027-02-01 09:00:00', ['slug' => Post::RETIRED_SLUGS[0]]);

        $this->get('/blog/'.Post::RETIRED_SLUGS[0])->assertOk()->assertSee('Back On Purpose');
    }

    public function test_the_migration_unpublishes_the_five_july_posts_and_nothing_else(): void
    {
        foreach (Post::RETIRED_SLUGS as $i => $slug) {
            Post::create(['title' => 'July '.$i, 'slug' => $slug, 'body' => '<p>x</p>', 'published' => true, 'published_at' => Carbon::parse('2026-07-0'.($i + 1).' 10:20:38')]);
        }

        $new = $this->blogPost('New Post');
        $this->get('/blog')->assertSee('July 0')->assertSee('New Post');

        $this->julyMigration()->up();

        $this->assertSame(['new-post'], Post::published()->pluck('slug')->all());
        $this->assertSame(6, Post::count(), 'the July posts are kept, only unpublished');
        $this->assertTrue($new->refresh()->published);
        $this->get('/blog')->assertDontSee('July 0')->assertSee('New Post');

        $this->julyMigration()->down();

        $this->assertSame(6, Post::published()->count());
    }

    public function test_the_migration_leaves_a_july_slug_alone_that_was_published_again_later(): void
    {
        $this->blogPost('Back On Purpose', '2027-02-01 09:00:00', ['slug' => Post::RETIRED_SLUGS[1]]);

        $this->julyMigration()->up();

        $this->assertTrue(Post::where('slug', Post::RETIRED_SLUGS[1])->firstOrFail()->published);
    }

    public function test_the_menu_has_a_blog_item_only_while_a_post_is_published(): void
    {
        $link = '>Blog</a>';

        $this->get('/')->assertDontSee($link, false);
        $this->get('/blog')->assertDontSee('href="'.route('blog.index').'">Blog</a>', false);

        $post = $this->blogPost('First Post');

        $this->get('/')->assertSee('href="'.route('blog.index').'">Blog</a>', false);
        $this->get('/work')->assertSee('href="'.route('blog.index').'">Blog</a>', false);
        $this->get('/blog/first-post')->assertSee('class="link on" href="'.route('blog.index').'"', false);

        $post->update(['published' => false]);
        $this->get('/')->assertDontSee($link, false);

        $post->update(['published' => true]);
        $this->get('/docs')->assertSee($link, false);

        $post->delete();
        $this->get('/')->assertDontSee($link, false);

        $post->restore();
        // Application::setLocale() writes app.locale, so Dutch requests go last.
        $this->get('/nl')->assertSee('href="'.route('nl.blog.index').'">Blog</a>', false);
    }

    public function test_the_sitemap_lists_the_blog_only_when_it_has_published_posts(): void
    {
        $this->blogPost('Draft Post', '2027-01-10 09:00:00', ['published' => false]);

        $empty = (string) $this->get('/sitemap.xml')->getContent();
        $this->assertStringNotContainsString('/blog', $empty);

        $this->blogPost('First Post');

        $xml = (string) $this->get('/sitemap.xml')->getContent();

        foreach ([route('blog.index'), route('nl.blog.index'), route('blog.show', ['slug' => 'first-post']), route('nl.blog.show', ['slug' => 'first-post'])] as $loc) {
            $this->assertSame(1, preg_match('#<url>\s*<loc>'.preg_quote($loc, '#').'</loc>.*?</url>#s', $xml, $match), "No <url> for {$loc}");
            $this->assertStringContainsString('<lastmod>', $match[0]);
            $this->assertStringContainsString('hreflang="nl"', $match[0]);
        }

        $this->assertStringNotContainsString('draft-post', $xml);
    }

    public function test_blog_pages_are_counted_like_other_public_pages(): void
    {
        $this->blogPost('First Post');

        $this->visitAsPerson('/blog');
        $this->visitAsPerson('/blog/first-post');
        $this->visitAsPerson('/nl/blog/first-post');

        $this->assertSame(['/blog', '/blog/first-post', '/nl/blog/first-post'], PageView::orderBy('id')->pluck('path')->all());
    }

    public function test_the_post_page_marks_its_contact_button(): void
    {
        $this->blogPost('First Post');

        $this->get('/blog/first-post')->assertSee('<a data-cta="get_in_touch" class="btn pri" href="'.route('home').'#contact">', false);
    }

    public function test_post_slug_is_generated_from_title(): void
    {
        $post = Post::create(['title' => 'Loop Prompts Are Great', 'published' => true]);

        $this->assertSame('loop-prompts-are-great', $post->slug);
        $this->assertNotNull($post->published_at);
    }
}
