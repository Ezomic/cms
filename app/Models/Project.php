<?php

namespace App\Models;

use App\Concerns\BustsHomeCache;
use App\Concerns\HasLocalizedContent;
use App\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Project extends Model
{
    use BustsHomeCache, HasLocalizedContent, LogsActivity, SoftDeletes;

    public const MIN_PROJECTS_FOR_INDEXED_TAG = 3;

    protected $fillable = [
        'name', 'image', 'image_alt', 'slug', 'github_url', 'client_name', 'year', 'description', 'outcome', 'body', 'published', 'featured', 'own_product', 'side_project', 'tags', 'sort_order', 'meta_title', 'meta_description',
        'description_nl', 'outcome_nl', 'body_nl', 'image_alt_nl', 'meta_title_nl', 'meta_description_nl',
    ];

    protected $casts = [
        'published' => 'boolean',
        'featured' => 'boolean',
        'own_product' => 'boolean',
        'side_project' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Project $project) {
            if (! $project->slug) {
                $project->slug = $project->uniqueSlugFrom($project->name);
            }
        });
    }

    /**
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('year');
    }

    /**
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    /**
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('featured', true);
    }

    /**
     * @return array<int, string>
     */
    public function tagList(): array
    {
        if (! $this->tags) {
            return [];
        }

        return array_map('trim', explode(',', $this->tags));
    }

    /**
     * Published projects sharing the most tags with this one, for the "more
     * work" section. Falls back to filling the remaining slots by sort_order
     * so a project with unique tags is not a dead end.
     *
     * @return Collection<int, Project>
     */
    public function relatedProjects(int $limit = 3): Collection
    {
        $candidates = static::published()->ordered()->where('id', '!=', $this->id)->get();
        $tags = $this->tagList();

        $scored = $candidates
            ->map(fn (Project $project): array => [
                'project' => $project,
                'shared' => count(array_intersect($tags, $project->tagList())),
            ])
            ->filter(fn (array $row): bool => $row['shared'] > 0)
            ->sortByDesc('shared')
            ->map(fn (array $row): Project => $row['project'])
            ->values();

        if ($scored->count() >= $limit) {
            return $scored->take($limit);
        }

        $filler = $candidates->reject(
            fn (Project $project): bool => $scored->contains(fn (Project $p): bool => $p->id === $project->id)
        );

        return $scored->concat($filler)->take($limit)->values();
    }

    /**
     * Not built for a client: an own product or a side project. These show a
     * kind instead of a client and get no "Start a similar project" button.
     */
    public function isOwnWork(): bool
    {
        return $this->own_product || $this->side_project;
    }

    /**
     * Who the work was for, as shown on the site: own products and side
     * projects get one translated label instead of whatever the client field
     * says.
     */
    public function clientLabel(): ?string
    {
        $label = __($this->side_project ? 'site.side_project_label' : 'site.own_product_label');

        return $this->isOwnWork() && is_string($label) ? $label : $this->client_name;
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    /**
     * Read from the file so the page can reserve the cover's space before it
     * loads. Null when there is no cover or the file is missing.
     *
     * @return array{width: int, height: int}|null
     */
    public function imageSize(): ?array
    {
        if (! $this->image) {
            return null;
        }

        $path = Storage::disk('public')->path($this->image);
        $size = is_file($path) ? getimagesize($path) : false;

        return $size === false ? null : ['width' => $size[0], 'height' => $size[1]];
    }

    public function imageAlt(): string
    {
        return $this->localized('image_alt') ?: $this->name;
    }

    /**
     * Named localizedX rather than description()/outcome()/body() — Eloquent's
     * __get() treats an undefined attribute access as a possible relationship
     * method call when a same-named method exists, which throws for models
     * missing that attribute (e.g. `new Project(['name' => 'X'])`).
     */
    public function localizedDescription(): ?string
    {
        return $this->localized('description');
    }

    public function localizedOutcome(): ?string
    {
        return $this->localized('outcome');
    }

    public function localizedBody(): ?string
    {
        return $this->localized('body');
    }

    /**
     * @return HasMany<ProjectImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order');
    }

    public function metaTitle(): string
    {
        return $this->localized('meta_title') ?: $this->name;
    }

    public function metaDescription(): string
    {
        if ($this->localized('meta_description')) {
            return $this->localized('meta_description');
        }

        if ($this->localizedDescription()) {
            return $this->localizedDescription();
        }

        return $this->localizedBody() ? Str::limit(trim(strip_tags($this->localizedBody())), 160) : '';
    }

    protected function uniqueSlugFrom(string $name): string
    {
        $base = Str::slug($name) ?: 'project';
        $slug = $base;
        $i = 2;

        // withTrashed: the slug column is uniquely indexed, and that index does
        // not honour the soft-delete scope. Without this, reusing a trashed
        // project's slug passes the check and then fails on insert.
        while (static::withTrashed()->where('slug', $slug)->where('id', '!=', $this->id ?? 0)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
