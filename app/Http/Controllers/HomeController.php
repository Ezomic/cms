<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\Testimonial;
use App\Support\PageViewToken;
use App\Support\TagSlugs;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\HeaderUtils;

class HomeController extends Controller
{
    public const PROFILE_PHOTO = 'images/profile.jpg';

    public function index(): View
    {
        // Cached as plain arrays rather than raw Eloquent instances: caching
        // model objects directly proved unreliable to unserialize reliably
        // across requests in this environment (__PHP_Incomplete_Class),
        // and caching the full rendered HTML isn't safe either since it
        // would bake one visitor's CSRF token into every other visitor's
        // page. Arrays cache and restore cleanly; we cast them back to
        // stdClass so the view's property access keeps working unchanged.
        //
        // Keyed per locale: translatable fields are resolved to the current
        // locale before caching, so each key holds one language's copy.
        $locale = app()->getLocale();

        $data = Cache::rememberForever("home.page.v2.{$locale}", fn (): array => $this->homePageData());

        return view('home', [
            'profile' => (object) $data['profile'],
            'skills' => collect($data['skills'])->map(fn ($items) => collect($items)->map(fn ($s) => (object) $s)),
            'projects' => collect($data['projects'])->map(fn ($p) => (object) $p),
            'testimonials' => collect($data['testimonials'])->map(fn ($t) => (object) $t),
            'photo' => $this->profilePhoto(),
            'pageViewToken' => PageViewToken::forRequest(request()),
        ]);
    }

    /**
     * The hero photo is a file dropped into public/images rather than an
     * upload field: one owner, one photo. Without it the hero card shows
     * initials instead.
     *
     * @return array{url: string, width: int, height: int}|null
     */
    private function profilePhoto(): ?array
    {
        $path = public_path(self::PROFILE_PHOTO);
        $size = is_file($path) ? getimagesize($path) : false;

        if ($size === false) {
            return null;
        }

        return [
            'url' => asset(self::PROFILE_PHOTO).'?v='.filemtime($path),
            'width' => $size[0],
            'height' => $size[1],
        ];
    }

    /**
     * @return array{
     *     profile: array<string, mixed>,
     *     skills: array<string, array<int, array<string, mixed>>>,
     *     projects: array<int, array<string, mixed>>,
     *     testimonials: array<int, array<string, mixed>>,
     * }
     */
    private function homePageData(): array
    {
        $profile = Profile::current();

        $skills = [];

        foreach (Skill::ordered()->get()->groupBy('category') as $category => $items) {
            $skills[(string) $category] = $items
                ->map(fn (Skill $skill): array => $this->stringKeyed($skill->toArray()))
                ->values()
                ->all();
        }

        return [
            'profile' => $this->stringKeyed([
                ...$profile->toArray(),
                'tagline' => $profile->localizedTagline(),
                'hero_headline' => $profile->heroHeadline(),
                'hero_subtext' => $profile->heroSubtext(),
                'meta_title' => $profile->metaTitle(),
                'meta_description' => $profile->metaDescription(),
            ]),
            'skills' => $skills,
            'projects' => $this->homeProjects()->map(fn (Project $project): array => $this->stringKeyed([
                ...$project->toArray(),
                'tag_list' => $project->tagList(),
                'image_url' => $project->imageUrl(),
                'image_alt' => $project->imageAlt(),
                'image_size' => $project->imageSize(),
                'description' => $project->localizedDescription(),
                'outcome' => $project->localizedOutcome(),
                'client_label' => $project->clientLabel(),
            ]))->values()->all(),
            'testimonials' => Testimonial::where('featured', true)->latest()->get()->map(fn (Testimonial $testimonial): array => $this->stringKeyed([
                ...$testimonial->toArray(),
                'quote' => $testimonial->localizedQuote(),
            ]))->values()->all(),
        ];
    }

    /**
     * Featured projects for the home page, falling back to every published
     * project when nothing is featured.
     *
     * The fallback is deliberate: an empty featured set is the state every
     * install starts in, and a home page with no work section reads as broken
     * rather than as unconfigured. /work always shows everything regardless.
     *
     * @return Collection<int, Project>
     */
    private function homeProjects(): Collection
    {
        $featured = Project::published()->featured()->ordered()->get();

        return $featured->isNotEmpty()
            ? $featured
            : Project::published()->ordered()->get();
    }

    public function docs(): View
    {
        return view('docs', [
            'profile' => Profile::current(),
            'skills' => Skill::ordered()->get()->groupBy('category'),
            'projects' => Project::published()->ordered()->get(),
            'pageViewToken' => PageViewToken::forRequest(request()),
        ]);
    }

    public function work(): View
    {
        return view('work', [
            'profile' => Profile::current(),
            'projects' => $this->publishedProjects(),
            'activeTag' => null,
            'pageViewToken' => PageViewToken::forRequest(request()),
        ]);
    }

    public function workTag(string $slug): View|RedirectResponse
    {
        $allProjects = $this->publishedProjects();
        $tagSlugs = TagSlugs::from($this->tagsFrom($allProjects));
        $tag = $tagSlugs->tag($slug) ?? $tagSlugs->tagIgnoringCase($slug);

        abort_if($tag === null, 404);

        if ($tagSlugs->slug($tag) !== $slug) {
            return redirect(localized_route('work.tag', $tagSlugs->slug($tag)), 301);
        }

        $projects = $allProjects->filter(
            fn (\stdClass $p): bool => in_array($tag, is_array($p->tag_list) ? $p->tag_list : [], true)
        )->values();

        return view('work', [
            'profile' => Profile::current(),
            'projects' => $projects,
            'tagSlugs' => $tagSlugs,
            'activeTag' => $tag,
            'thinTag' => $projects->count() < Project::MIN_PROJECTS_FOR_INDEXED_TAG,
            'pageViewToken' => PageViewToken::forRequest(request()),
        ]);
    }

    /**
     * @return Collection<int, \stdClass>
     */
    private function publishedProjects(): Collection
    {
        return Project::published()->ordered()->get()->map(fn (Project $p): \stdClass => $this->listing($p));
    }

    private function listing(Project $p): \stdClass
    {
        return (object) [
            ...$p->toArray(),
            'tag_list' => $p->tagList(),
            'image_url' => $p->imageUrl(),
            'image_alt' => $p->imageAlt(),
            'image_size' => $p->imageSize(),
            'description' => $p->localizedDescription(),
            'outcome' => $p->localizedOutcome(),
            'client_label' => $p->clientLabel(),
        ];
    }

    /**
     * @param  Collection<int, \stdClass>  $projects
     * @return Collection<int, string>
     */
    private function tagsFrom(Collection $projects): Collection
    {
        return $projects
            ->flatMap(fn (\stdClass $p): array => is_array($p->tag_list) ? $p->tag_list : [])
            ->filter(fn (mixed $tag): bool => is_string($tag))
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * The rendered PDF is cached per locale next to a fingerprint of what it
     * was rendered from, so only a content or template change pays for dompdf.
     * One key per locale, overwritten in place, so no stale copies pile up.
     * Base64 for the same reason as the OG images: the MySQL cache store
     * rejects raw binary.
     */
    public function cv(): Response
    {
        $profile = Profile::current();
        $skills = Skill::ordered()->get()->groupBy('category')
            ->map(fn ($items) => $items->map(fn ($s) => (object) $s->toArray()));
        $projects = Project::published()->ordered()->get()->map(fn ($p) => (object) [
            ...$p->toArray(),
            'tag_list' => $p->tagList(),
            'description' => $p->localizedDescription(),
            'outcome' => $p->localizedOutcome(),
        ]);

        $locale = app()->getLocale();
        $fingerprint = hash('sha256', (string) json_encode([
            $profile->toArray(),
            $skills,
            $projects,
            @filemtime(resource_path('views/cv.blade.php')),
            @filemtime(lang_path("{$locale}/cv.php")),
        ]));

        $cacheKey = "cv.pdf.{$locale}";
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint && is_string($cached['pdf'] ?? null)) {
            $output = base64_decode($cached['pdf']);
        } else {
            $output = $this->renderCv(['profile' => $profile, 'skills' => $skills, 'projects' => $projects]);
            Cache::forever($cacheKey, ['fingerprint' => $fingerprint, 'pdf' => base64_encode($output)]);
        }

        // Locale suffix so a Dutch CV downloaded next to the English one does
        // not silently overwrite it in the reader's downloads folder.
        $suffix = $locale === 'nl' ? '-cv-nl.pdf' : '-cv.pdf';
        $filename = str($profile->name)->slug()->append($suffix)->toString();

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename),
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderCv(array $data): string
    {
        $pdf = Pdf::loadView('cv', $data)
            ->setPaper('a4');

        $fontMetrics = $pdf->getDomPDF()->getFontMetrics();
        $fontMetrics->registerFont(['family' => 'Space Grotesk', 'weight' => 'bold', 'style' => 'normal'], resource_path('fonts/SpaceGrotesk-Bold.ttf'));
        $fontMetrics->registerFont(['family' => 'Inter', 'weight' => 'normal', 'style' => 'normal'], resource_path('fonts/Inter-Regular.ttf'));
        $fontMetrics->registerFont(['family' => 'Inter', 'weight' => 'bold', 'style' => 'normal'], resource_path('fonts/Inter-Bold.ttf'));

        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->page_text(
            497, 812, 'Page {PAGE_NUM} of {PAGE_COUNT}', $fontMetrics->getFont('Inter', 'normal') ?? 'serif', 8, [0.66, 0.66, 0.66]
        );

        return $pdf->output();
    }

    public function project(Project $project): View
    {
        abort_unless($project->published, 404);

        return view('project', [
            'profile' => Profile::current(),
            'project' => $project,
            'pageViewToken' => PageViewToken::forRequest(request()),
        ]);
    }

    /**
     * The same case-study page for an unpublished project, reachable only
     * through a signed link from the admin. No page view token is issued: these
     * hits are the author checking their own draft, not an audience.
     */
    public function projectPreview(Project $project): View
    {
        return view('project', [
            'profile' => Profile::current(),
            'project' => $project,
            'preview' => true,
        ]);
    }

    /**
     * @param  array<mixed>  $row
     * @return array<string, mixed>
     */
    private function stringKeyed(array $row): array
    {
        $keyed = [];

        foreach ($row as $key => $value) {
            $keyed[(string) $key] = $value;
        }

        return $keyed;
    }
}
