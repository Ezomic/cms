<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverImageSizeTest extends TestCase
{
    use RefreshDatabase;

    private function projectWithCover(): Project
    {
        Storage::fake('public');
        Storage::disk('public')->putFileAs('projects', UploadedFile::fake()->image('cover.png', 1600, 1000), 'cover.png');

        return Project::create(['name' => 'Acme', 'image' => 'projects/cover.png', 'body' => '<p>x</p>', 'published' => true, 'sort_order' => 0]);
    }

    public function test_covers_carry_their_dimensions_on_the_case_study_work_and_home_pages(): void
    {
        $this->projectWithCover();

        $cover = '#<img class="cover" src="'.preg_quote(asset('storage/projects/cover.png'), '#').'" alt="Acme"\s+width="1600" height="1000"\s+fetchpriority="high"#';
        $card = '#<img class="thumb" [^>]*width="1600" height="1000"\s+loading="lazy"#';

        $this->assertMatchesRegularExpression($cover, $this->get('/work/acme')->getContent() ?: '');
        $this->assertMatchesRegularExpression($card, $this->get('/work')->getContent() ?: '');
        $this->assertMatchesRegularExpression($card, $this->get('/')->getContent() ?: '');
    }

    public function test_a_missing_cover_file_renders_without_dimensions(): void
    {
        Storage::fake('public');
        Project::create(['name' => 'Acme', 'image' => 'projects/gone.png', 'body' => '<p>x</p>', 'published' => true, 'sort_order' => 0]);

        $html = $this->get('/work/acme')->assertOk()->getContent() ?: '';

        $this->assertMatchesRegularExpression('#<img class="cover" [^>]*alt="Acme"\s+fetchpriority="high"#', $html);
    }
}
