<?php

namespace App\Models;

use App\Concerns\BustsHomeCache;
use App\Concerns\HasLocalizedContent;
use App\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Post extends Model
{
    use BustsHomeCache, HasLocalizedContent, LogsActivity, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'published', 'published_at', 'meta_title', 'meta_description',
        'title_nl', 'excerpt_nl', 'body_nl', 'meta_title_nl', 'meta_description_nl',
    ];

    protected $casts = [
        'published' => 'boolean',
        'published_at' => 'datetime',
    ];

    /**
     * The five posts from July 2026 that were taken down when the blog came
     * back empty (CMS-169). Their old addresses redirect to the blog list for
     * as long as the post is not published again.
     *
     * @var list<string>
     */
    public const RETIRED_SLUGS = [
        'loop-prompts-and-why-they-are-great',
        'why-this-site-has-no-javascript-framework',
        'caching-a-laravel-page-without-caching-the-csrf-token',
        'what-i-actually-use-claude-code-for-on-client-projects',
        'a-freelancers-checklist-before-handing-off-a-laravel-project',
    ];

    private const HAS_PUBLISHED_CACHE_KEY = 'posts.has_published';

    /**
     * Whether the blog has anything to show. The public menu asks on every
     * page, so the answer is cached until a post changes.
     */
    public static function hasPublished(): bool
    {
        return (bool) Cache::rememberForever(self::HAS_PUBLISHED_CACHE_KEY, fn (): bool => static::published()->exists());
    }

    protected static function booted(): void
    {
        $forget = fn () => Cache::forget(self::HAS_PUBLISHED_CACHE_KEY);

        static::saved($forget);
        static::deleted($forget);
        static::restored($forget);

        static::saving(function (Post $post) {
            if (! $post->slug) {
                $post->slug = $post->uniqueSlugFrom($post->title);
            }

            if ($post->published && ! $post->published_at) {
                $post->published_at = now();
            }
        });
    }

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    /**
     * Named localizedX rather than title()/excerpt()/body() — Eloquent's
     * __get() treats an undefined attribute access as a possible relationship
     * method call when a same-named method exists, which throws for models
     * missing that attribute (e.g. `new Post(['title' => 'X'])`).
     */
    public function localizedTitle(): ?string
    {
        return $this->localized('title');
    }

    public function localizedExcerpt(): ?string
    {
        return $this->localized('excerpt');
    }

    public function localizedBody(): ?string
    {
        return $this->localized('body');
    }

    public function metaTitle(): string
    {
        return $this->localized('meta_title') ?: $this->localizedTitle() ?: $this->title;
    }

    public function metaDescription(): string
    {
        if ($metaDescription = $this->localized('meta_description')) {
            return $metaDescription;
        }

        if ($excerpt = $this->localizedExcerpt()) {
            return $excerpt;
        }

        $body = $this->localizedBody();

        return $body ? Str::limit(trim(strip_tags($body)), 160) : '';
    }

    protected function uniqueSlugFrom(string $title): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $i = 2;

        // withTrashed: the slug column is uniquely indexed, and that index does
        // not honour the soft-delete scope. Without this, reusing a trashed
        // post's slug passes the check and then fails on insert.
        while (static::withTrashed()->where('slug', $slug)->where('id', '!=', $this->id ?? 0)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
