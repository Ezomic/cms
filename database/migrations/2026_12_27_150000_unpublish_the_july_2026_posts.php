<?php

use App\Models\Post;
use Illuminate\Database\Migrations\Migration;

// CMS-169: the blog comes back at /blog and starts empty. The five posts from
// July 2026 are still marked published, so they would go live again the moment
// the routes exist. Decided on 2026-12-27: none of them comes back. They are
// unpublished here, not deleted. Only a post that still carries its July 2026
// date is touched, so one that was republished on purpose later is left alone.
// The model is used so the cached "does the blog have posts" answer is cleared.
return new class extends Migration
{
    private const SLUGS = [
        'loop-prompts-and-why-they-are-great',
        'why-this-site-has-no-javascript-framework',
        'caching-a-laravel-page-without-caching-the-csrf-token',
        'what-i-actually-use-claude-code-for-on-client-projects',
        'a-freelancers-checklist-before-handing-off-a-laravel-project',
    ];

    public function up(): void
    {
        $this->setPublished(false);
    }

    public function down(): void
    {
        $this->setPublished(true);
    }

    private function setPublished(bool $published): void
    {
        Post::withTrashed()
            ->whereIn('slug', self::SLUGS)
            ->where('published', ! $published)
            ->whereBetween('published_at', ['2026-07-01 00:00:00', '2026-07-31 23:59:59'])
            ->get()
            ->each(fn (Post $post) => $post->update(['published' => $published]));
    }
};
