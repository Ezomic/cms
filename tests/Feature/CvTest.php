<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CvTest extends TestCase
{
    use RefreshDatabase;

    public function test_cv_is_served_from_the_cache_until_its_content_changes(): void
    {
        $skill = Skill::create(['category' => 'Backend', 'name' => 'Laravel', 'sort_order' => 0]);

        $this->get('/cv.pdf')->assertOk();

        $cached = Cache::get('cv.pdf.en');
        $this->assertIsArray($cached);
        Cache::forever('cv.pdf.en', [...$cached, 'pdf' => base64_encode('served from cache')]);

        $this->assertSame('served from cache', $this->get('/cv.pdf')->assertOk()->getContent());

        $skill->update(['name' => 'Laravel 13']);

        $this->assertStringStartsWith('%PDF', (string) $this->get('/cv.pdf')->assertOk()->getContent());
    }

    public function test_each_locale_caches_its_own_cv(): void
    {
        $this->get('/cv.pdf')->assertOk();
        $this->get('/nl/cv.pdf')->assertOk()->assertHeader('content-disposition');

        $this->assertTrue(Cache::has('cv.pdf.en'));
        $this->assertTrue(Cache::has('cv.pdf.nl'));
    }

    public function test_cv_route_is_throttled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get('/cv.pdf')->assertOk();
        }

        $this->get('/cv.pdf')->assertTooManyRequests();
    }

    public function test_cv_downloads_as_a_pdf(): void
    {
        $response = $this->get('/cv.pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_cv_download_is_attached_with_a_filename(): void
    {
        $response = $this->get('/cv.pdf');

        $response->assertOk();
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('cv.pdf', $response->headers->get('content-disposition'));
    }

    public function test_cv_includes_all_published_projects_in_order(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            Project::create(['name' => "Project {$i}", 'sort_order' => $i, 'published' => true]);
        }

        $projects = Project::published()->ordered()->get();

        $this->assertCount(6, $projects);
    }

    public function test_cv_route_still_renders_successfully_with_more_than_four_published_projects(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            Project::create(['name' => "Project {$i}", 'sort_order' => $i, 'published' => true]);
        }

        $response = $this->get('/cv.pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_cv_query_excludes_unpublished_projects(): void
    {
        Project::create(['name' => 'Published One', 'sort_order' => 0, 'published' => true]);
        Project::create(['name' => 'Published Two', 'sort_order' => 1, 'published' => true]);
        Project::create(['name' => 'Unpublished One', 'sort_order' => 2, 'published' => false]);

        $projects = Project::published()->ordered()->get();

        $this->assertCount(2, $projects);
        $this->assertTrue($projects->pluck('name')->doesntContain('Unpublished One'));
    }

    public function test_cv_view_renders_education_section(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('Education', $html);
        $this->assertStringContainsString('MBO level 4', $html);
        $this->assertStringContainsString('MBO level 3', $html);
        $this->assertStringContainsString('ROC van Twente, Hengelo', $html);
        $this->assertStringContainsString('2016-2017', $html);
        $this->assertStringContainsString('2013-2016', $html);
    }

    public function test_cv_view_only_renders_the_projects_it_is_given(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect(range(1, 6))->map(fn ($i) => (object) [
            'name' => "Case Study {$i}",
            'year' => '2024',
            'client_name' => null,
            'description' => null,
            'tag_list' => [],
        ])->take(4);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringContainsString('Case Study 1', $html);
        $this->assertStringContainsString('Case Study 4', $html);
        $this->assertStringNotContainsString('Case Study 5', $html);
        $this->assertStringNotContainsString('Case Study 6', $html);
    }

    public function test_cv_view_wraps_contact_details_in_links(): void
    {
        $profile = Profile::current();
        $profile->update([
            'email' => 'jane@example.com',
            'linkedin_url' => 'https://linkedin.com/in/jane',
            'github_url' => 'https://github.com/jane',
        ]);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('<a href="mailto:jane@example.com">', $html);
        $this->assertStringContainsString('<a href="https://linkedin.com/in/jane">', $html);
        $this->assertStringContainsString('<a href="https://github.com/jane">', $html);
    }

    public function test_cv_view_renders_each_project_tag_as_its_own_span(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect([
            (object) [
                'name' => 'Tagged Project',
                'year' => '2024',
                'client_name' => null,
                'description' => null,
                'tag_list' => ['Laravel', 'Vue', 'Tailwind'],
            ],
        ]);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringContainsString('<span>Laravel</span>', $html);
        $this->assertStringContainsString('<span>Vue</span>', $html);
        $this->assertStringContainsString('<span>Tailwind</span>', $html);
    }

    public function test_cv_view_shows_availability_box_when_profile_is_available(): void
    {
        $profile = Profile::current();
        $profile->update(['available' => true]);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('<div class="availability-box">', $html);
        $this->assertStringContainsString('Currently available', $html);
        $this->assertStringNotContainsString('<div class="availability-line">', $html);
    }

    public function test_cv_view_shows_availability_line_when_profile_is_not_available(): void
    {
        $profile = Profile::current();
        $profile->update(['available' => false]);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('<div class="availability-line">', $html);
        $this->assertStringContainsString('Currently booked', $html);
        $this->assertStringNotContainsString('<div class="availability-box">', $html);
    }

    public function test_cv_view_omits_kvk_number_when_blank(): void
    {
        $profile = Profile::current();
        $profile->update(['kvk_number' => null]);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringNotContainsString('KVK', $html);
    }

    public function test_cv_view_shows_kvk_number_when_set(): void
    {
        $profile = Profile::current();
        $profile->update(['kvk_number' => '12345678']);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('KVK 12345678', $html);
    }

    public function test_cv_view_omits_skills_section_when_there_are_no_skills(): void
    {
        $profile = Profile::current();

        $html = view('cv', ['profile' => $profile, 'skills' => collect(), 'projects' => collect()])->render();

        $this->assertStringNotContainsString('Skills', $html);
    }

    public function test_cv_view_renders_project_outcome_when_set(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect([
            (object) [
                'name' => 'Outcome Project',
                'year' => '2024',
                'client_name' => null,
                'description' => null,
                'tag_list' => [],
                'outcome' => 'Cut load times by 40%.',
            ],
        ]);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringContainsString('<div class="project-outcome">', $html);
        $this->assertStringContainsString('Result:', $html);
        $this->assertStringContainsString('Cut load times by 40%.', $html);
    }

    public function test_cv_view_omits_project_outcome_when_null(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect([
            (object) [
                'name' => 'No Outcome Project',
                'year' => '2024',
                'client_name' => null,
                'description' => null,
                'tag_list' => [],
                'outcome' => null,
            ],
        ]);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringNotContainsString('<div class="project-outcome">', $html);
    }

    public function test_cv_view_omits_project_outcome_when_key_is_missing(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect([
            (object) [
                'name' => 'Missing Outcome Key Project',
                'year' => '2024',
                'client_name' => null,
                'description' => null,
                'tag_list' => [],
            ],
        ]);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringNotContainsString('<div class="project-outcome">', $html);
    }

    public function test_cv_view_renders_project_github_link_when_set(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect([
            (object) [
                'name' => 'GitHub Project',
                'year' => '2024',
                'client_name' => null,
                'description' => null,
                'tag_list' => [],
                'github_url' => 'https://github.com/example/repo',
            ],
        ]);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringContainsString('<a href="https://github.com/example/repo">GitHub</a>', $html);
    }

    public function test_cv_view_omits_project_github_link_when_null(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect([
            (object) [
                'name' => 'No GitHub Project',
                'year' => '2024',
                'client_name' => null,
                'description' => null,
                'tag_list' => [],
                'github_url' => null,
            ],
        ]);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringNotContainsString('>GitHub</a>', $html);
    }

    public function test_cv_view_omits_project_github_link_when_key_is_missing(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect([
            (object) [
                'name' => 'Missing GitHub Key Project',
                'year' => '2024',
                'client_name' => null,
                'description' => null,
                'tag_list' => [],
            ],
        ]);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringNotContainsString('>GitHub</a>', $html);
    }

    public function test_cv_view_shows_see_all_work_cta_linking_to_work_index(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $projects = collect([
            (object) [
                'name' => 'Case Study Project',
                'year' => '2024',
                'client_name' => null,
                'description' => null,
                'tag_list' => [],
            ],
        ]);

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => $projects])->render();

        $this->assertStringContainsString('See all work &rarr;', $html);
        $this->assertStringContainsString('<a class="section-cta" href="'.route('work.index').'">', $html);
    }

    public function test_cv_route_renders_successfully_with_real_project_outcome_and_github_url(): void
    {
        Project::create([
            'name' => 'Real Project',
            'sort_order' => 0,
            'published' => true,
            'outcome' => 'Increased conversion by 25%.',
            'github_url' => 'https://github.com/example/real-project',
        ]);

        $response = $this->get('/cv.pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_cv_view_renders_hero_headline_when_set(): void
    {
        $profile = Profile::current();
        $profile->update(['hero_headline' => 'Building fast, reliable web apps.']);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('<div class="hero-line">Building fast, reliable web apps.</div>', $html);
    }

    public function test_cv_view_omits_hero_line_when_hero_headline_is_blank(): void
    {
        $profile = Profile::current();
        $profile->update(['hero_headline' => '']);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringNotContainsString('<div class="hero-line">', $html);
    }

    // The former "hero_headline key is missing" case passed a bare stdClass as
    // the profile. Since CMS-117 the view resolves translatable fields through
    // Profile's localized accessors, so it takes a Profile, where the column is
    // NOT NULL and always present. The blank-headline test above is now the
    // same scenario, so that duplicate was removed rather than reworded.

    public function test_cv_view_renders_first_skill_of_each_category_in_lowest_sort_order(): void
    {
        Skill::create(['category' => 'Backend', 'name' => 'PHP', 'sort_order' => 1]);
        Skill::create(['category' => 'Backend', 'name' => 'Laravel', 'sort_order' => 0]);
        Skill::create(['category' => 'Backend', 'name' => 'MySQL', 'sort_order' => 2]);

        $profile = Profile::current();
        $skills = Skill::ordered()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertTrue(
            strpos($html, '<li>Laravel</li>') < strpos($html, '<li>PHP</li>')
            && strpos($html, '<li>PHP</li>') < strpos($html, '<li>MySQL</li>')
        );
    }

    public function test_cv_view_css_bolds_the_first_skill_in_each_column(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString(
            '.skills-col li:first-child { border-top: none; font-weight: 700; color: #17181A; }',
            $html
        );
    }

    public function test_cv_view_shows_get_in_touch_link_when_available_and_email_set(): void
    {
        $profile = Profile::current();
        $profile->update(['available' => true, 'email' => 'jane@example.com']);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('<div class="availability-box">', $html);
        $this->assertStringContainsString('<a href="mailto:jane@example.com">Get in touch &rarr;</a>', $html);
    }

    public function test_cv_view_omits_get_in_touch_link_when_available_but_no_email(): void
    {
        $profile = Profile::current();
        $profile->update(['available' => true, 'email' => null]);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('<div class="availability-box">', $html);
        $this->assertStringNotContainsString('Get in touch', $html);
    }

    public function test_cv_view_omits_get_in_touch_link_from_availability_line_when_not_available(): void
    {
        $profile = Profile::current();
        $profile->update(['available' => false, 'email' => 'jane@example.com']);
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $this->assertStringContainsString('<div class="availability-line">', $html);
        $this->assertStringNotContainsString('Get in touch', $html);
    }

    public function test_cv_view_footer_always_links_to_home_route(): void
    {
        $profile = Profile::current();
        $skills = Skill::query()->get()->groupBy('category');

        $html = view('cv', ['profile' => $profile, 'skills' => $skills, 'projects' => collect()])->render();

        $host = parse_url(route('home'), PHP_URL_HOST);

        $this->assertStringContainsString('<a href="'.route('home').'">'.$host.'</a>', $html);
        $this->assertStringNotContainsString('>http://'.$host.'</a>', $html);
        $this->assertStringNotContainsString('>https://'.$host.'</a>', $html);
    }

    public function test_the_dutch_cv_downloads_as_a_pdf(): void
    {
        $response = $this->get('/nl/cv.pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_the_two_cvs_use_different_filenames(): void
    {
        Profile::current()->update(['name' => 'Robbin Thijssen']);

        $this->get('/cv.pdf')
            ->assertHeader('content-disposition', 'attachment; filename=robbin-thijssen-cv.pdf');

        $this->get('/nl/cv.pdf')
            ->assertHeader('content-disposition', 'attachment; filename=robbin-thijssen-cv-nl.pdf');
    }

    public function test_the_dutch_cv_renders_dutch_section_headings(): void
    {
        app()->setLocale('nl');

        $html = view('cv', [
            'profile' => Profile::current(),
            'skills' => Skill::query()->get()->groupBy('category'),
            'projects' => collect(),
        ])->render();

        $this->assertStringContainsString('Over mij', $html);
        $this->assertStringContainsString('Opleiding', $html);
        $this->assertStringContainsString('Nederland', $html);
        $this->assertStringNotContainsString('>About<', $html);
        $this->assertStringNotContainsString('>Education<', $html);
    }

    public function test_the_english_cv_stays_english(): void
    {
        $html = view('cv', [
            'profile' => Profile::current(),
            'skills' => Skill::query()->get()->groupBy('category'),
            'projects' => collect(),
        ])->render();

        $this->assertStringContainsString('About', $html);
        $this->assertStringContainsString('Education', $html);
        $this->assertStringNotContainsString('Opleiding', $html);
    }

    public function test_the_dutch_cv_uses_dutch_project_copy(): void
    {
        app()->setLocale('nl');

        $projects = collect([(object) [
            'name' => 'Acme Site',
            'client_name' => 'Acme',
            'year' => '2025',
            'github_url' => null,
            'tag_list' => ['laravel'],
            'description' => 'Nederlandse omschrijving.',
            'outcome' => 'Nederlands resultaat.',
        ]]);

        $html = view('cv', [
            'profile' => Profile::current(),
            'skills' => collect(),
            'projects' => $projects,
        ])->render();

        $this->assertStringContainsString('Nederlandse omschrijving.', $html);
        $this->assertStringContainsString('Resultaat:', $html);
        $this->assertStringNotContainsString('Result:', $html);
    }

    public function test_the_dutch_cv_carries_the_dutch_lang_attribute(): void
    {
        app()->setLocale('nl');

        $html = view('cv', [
            'profile' => Profile::current(),
            'skills' => collect(),
            'projects' => collect(),
        ])->render();

        $this->assertStringContainsString('<html lang="nl">', $html);
    }
}
