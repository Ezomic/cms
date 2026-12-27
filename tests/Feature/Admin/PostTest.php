<?php

namespace Tests\Feature\Admin;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_post_admin_routes(): void
    {
        $post = Post::create(['title' => 'Test Post']);

        $this->get('/admin/posts')->assertRedirect('/admin/login');
        $this->get('/admin/posts/create')->assertRedirect('/admin/login');
        $this->get("/admin/posts/{$post->id}/edit")->assertRedirect('/admin/login');
        $this->post('/admin/posts', ['title' => 'X'])->assertRedirect('/admin/login');
        $this->delete("/admin/posts/{$post->id}")->assertRedirect('/admin/login');
    }

    public function test_admin_can_create_a_post_with_english_and_dutch_text(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/posts', [
            'title' => 'New Post',
            'excerpt' => 'An excerpt.',
            'body' => '<p>The body.</p>',
            'title_nl' => 'Nieuw artikel',
            'excerpt_nl' => 'Een samenvatting.',
            'body_nl' => '<p>De tekst.</p>',
            'meta_title' => 'Meta',
            'meta_description_nl' => 'Meta NL',
        ])->assertRedirect('/admin/posts');

        $post = Post::sole();
        $this->assertSame('new-post', $post->slug);
        $this->assertFalse($post->published);
        $this->assertNull($post->published_at);
        $this->assertSame('Nieuw artikel', $post->title_nl);
        $this->assertSame('<p>De tekst.</p>', $post->body_nl);
        $this->assertSame('Meta NL', $post->meta_description_nl);

        $this->get('/blog/new-post')->assertNotFound();
    }

    public function test_creating_a_post_requires_a_title(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/posts', ['title' => '', 'body' => 'x'])
            ->assertSessionHasErrors('title');

        $this->assertSame(0, Post::count());
    }

    public function test_admin_can_edit_publish_and_unpublish_a_post(): void
    {
        $user = User::factory()->create();
        $post = Post::create(['title' => 'Draft', 'body' => '<p>x</p>']);

        $this->travelTo(Carbon::parse('2027-01-10 09:00:00'));
        $this->actingAs($user)->put("/admin/posts/{$post->id}", ['title' => 'Now Live', 'body' => '<p>y</p>', 'published' => true])
            ->assertRedirect('/admin/posts');

        $post->refresh();
        $this->assertSame('Now Live', $post->title);
        $this->assertTrue($post->published);
        $this->assertSame('2027-01-10', $post->published_at?->toDateString());
        $this->get('/blog/draft')->assertOk()->assertSee('Now Live');

        $this->travelTo(Carbon::parse('2027-03-01 09:00:00'));
        $this->actingAs($user)->put("/admin/posts/{$post->id}", ['title' => 'Now Live', 'published' => false])->assertRedirect('/admin/posts');

        $this->assertFalse($post->refresh()->published);
        $this->get('/blog/draft')->assertNotFound();

        // Publishing again keeps the date of the first time.
        $this->actingAs($user)->put("/admin/posts/{$post->id}", ['title' => 'Now Live', 'published' => true]);
        $this->assertSame('2027-01-10', $post->refresh()->published_at?->toDateString());
    }

    public function test_the_body_is_sanitised_before_it_is_stored(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/posts', [
            'title' => 'Unsafe',
            'body' => '<p onclick="steal()">Hello</p><script>alert(1)</script><h2>Heading</h2>',
            'body_nl' => '<p>Hallo</p><iframe src="https://example.com"></iframe>',
            'published' => true,
        ]);

        $post = Post::sole();
        $this->assertStringNotContainsString('script', (string) $post->body);
        $this->assertStringNotContainsString('onclick', (string) $post->body);
        $this->assertStringContainsString('<h2>Heading</h2>', (string) $post->body);
        $this->assertStringNotContainsString('iframe', (string) $post->body_nl);

        $this->get('/blog/unsafe')->assertOk()->assertDontSee('alert(1)', false)->assertSee('<h2>Heading</h2>', false);
    }

    public function test_admin_can_delete_and_restore_a_post(): void
    {
        $user = User::factory()->create();
        $post = Post::create(['title' => 'To Delete', 'published' => true]);

        $this->actingAs($user)->delete("/admin/posts/{$post->id}")->assertRedirect();
        $this->assertSoftDeleted('posts', ['id' => $post->id]);
        $this->get('/blog/to-delete')->assertNotFound();

        $this->actingAs($user)->get('/admin/posts/trash')->assertInertia(
            fn (Assert $page) => $page->component('Posts/Trash')->count('posts', 1)->where('posts.0.title', 'To Delete')
        );

        $this->actingAs($user)->post("/admin/posts/{$post->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);

        $this->actingAs($user)->delete("/admin/posts/{$post->id}");
        $this->actingAs($user)->delete("/admin/posts/{$post->id}/force")->assertRedirect();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_the_list_shows_status_date_and_whether_the_dutch_version_exists(): void
    {
        Post::create(['title' => 'Alpha Live', 'body' => 'x', 'title_nl' => 'Alfa', 'body_nl' => 'y', 'published' => true, 'published_at' => Carbon::parse('2027-01-10 09:00:00')]);
        Post::create(['title' => 'Beta Draft']);

        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/posts')->assertInertia(
            fn (Assert $page) => $page
                ->component('Posts/Index')
                ->count('posts.data', 2)
                ->where('trashCount', 0)
                ->etc()
        );

        $this->actingAs($user)->get('/admin/posts?search=alpha')->assertInertia(
            fn (Assert $page) => $page
                ->count('posts.data', 1)
                ->where('posts.data.0.title', 'Alpha Live')
                ->where('posts.data.0.published', true)
                ->where('posts.data.0.published_at', '10 Jan 2027')
                ->where('posts.data.0.has_dutch', true)
                ->etc()
        );

        $this->actingAs($user)->get('/admin/posts?search=BETA')->assertInertia(
            fn (Assert $page) => $page->count('posts.data', 1)->where('posts.data.0.has_dutch', false)->etc()
        );
    }

    public function test_creating_a_post_titled_like_a_trashed_one_gets_a_unique_slug(): void
    {
        $user = User::factory()->create();
        Post::create(['title' => 'Same Title'])->delete();

        $this->actingAs($user)->post('/admin/posts', ['title' => 'Same Title'])->assertRedirect('/admin/posts');

        $this->assertSame('same-title-2', Post::sole()->slug);
    }

    public function test_manually_reusing_a_trashed_posts_slug_is_a_validation_error(): void
    {
        $user = User::factory()->create();
        Post::create(['title' => 'Taken', 'slug' => 'taken'])->delete();

        $this->actingAs($user)->post('/admin/posts', ['title' => 'Other', 'slug' => 'taken'])->assertSessionHasErrors('slug');
    }
}
