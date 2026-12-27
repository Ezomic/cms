<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    private function proofProjects(): void
    {
        foreach (['bluevi' => 'BlueVi', 'data-exchange-portal' => 'Data-Exchange Portal', 'bioscape' => 'Bioscape'] as $slug => $name) {
            Project::create([
                'name' => $name,
                'slug' => $slug,
                'outcome' => "English outcome of {$name}.",
                'outcome_nl' => "Nederlandse uitkomst van {$name}.",
                'published' => true,
                'sort_order' => 0,
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

        return array_map(function (string $json): array {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            $this->assertIsArray($decoded);

            return $decoded;
        }, $matches[1]);
    }

    public function test_english_landing_page_renders_with_its_own_meta(): void
    {
        Profile::current()->update(['name' => 'Robbin Thijssen']);

        $response = $this->get('/laravel-developer-enschede');

        $response->assertOk();
        $response->assertSee('<html lang="en">', false);
        $response->assertSee('<title>App and Laravel developer in Enschede | Robbin Thijssen</title>', false);
        $response->assertSee('<link rel="canonical" href="'.route('landing.enschede').'">', false);
        $response->assertSee('<meta property="og:image" content="'.route('og.home').'">', false);
        $response->assertSee('<h1>Freelance app and Laravel developer in Enschede and Twente.</h1>', false);
        $response->assertSee('Hengelo');
        $response->assertSee('Almelo');
        $response->assertSee('Twente');
    }

    public function test_dutch_landing_page_renders_in_dutch_under_its_own_slug(): void
    {
        $response = $this->get('/nl/laravel-ontwikkelaar-enschede');

        $response->assertOk();
        $response->assertSee('<html lang="nl">', false);
        $response->assertSee('<title>App- en Laravel-ontwikkelaar in Enschede | Robbin Thijssen</title>', false);
        $response->assertSee('<link rel="canonical" href="'.route('nl.landing.enschede').'">', false);
        $response->assertSee('<meta property="og:locale" content="nl_NL">', false);
        $response->assertSee('<h1>Freelance app- en Laravel-ontwikkelaar in Enschede en Twente.</h1>', false);
    }

    public function test_the_address_block_shows_only_facts_from_the_profile(): void
    {
        Profile::current()->update(['city' => 'Enschede', 'kvk_number' => '87417863', 'email' => 'info@thijssensoftware.nl']);

        $this->get('/laravel-developer-enschede')
            ->assertSee('<address', false)
            ->assertSee('KVK 87417863');

        $this->get('/nl/laravel-ontwikkelaar-enschede')
            ->assertSee('<address', false)
            ->assertSee('Thijssen Software')
            ->assertSee('Robbin Thijssen')
            ->assertSee('KVK 87417863')
            ->assertSee('info@thijssensoftware.nl')
            ->assertSee('Enschede, Hengelo, Almelo, Twente')
            ->assertDontSee('Straat')
            ->assertDontSee('tel:', false);
    }

    public function test_the_address_block_leaves_out_what_the_profile_does_not_have(): void
    {
        Profile::current()->update(['kvk_number' => null, 'email' => null]);

        $this->get('/laravel-developer-enschede')
            ->assertOk()
            ->assertDontSee('KVK')
            ->assertDontSee('mailto:', false);
    }

    public function test_the_page_says_on_site_work_is_possible_in_both_languages(): void
    {
        $this->get('/laravel-developer-enschede')->assertSee('On site when it helps', false);
        $this->get('/nl/laravel-ontwikkelaar-enschede')->assertSee('Op locatie waar dat helpt', false);
    }

    public function test_the_service_schema_names_the_service_location(): void
    {
        Profile::current()->update(['city' => 'Enschede']);

        $service = $this->jsonLd($this->get('/laravel-developer-enschede')->getContent())[1]['@graph'][0];

        $this->assertSame('Enschede', $service['availableChannel']['serviceLocation']['address']['addressLocality']);
        $this->assertSame('NL', $service['availableChannel']['serviceLocation']['address']['addressCountry']);
    }

    public function test_each_locale_does_not_answer_on_the_other_locales_slug(): void
    {
        $this->get('/nl/laravel-developer-enschede')->assertNotFound();
        $this->get('/laravel-ontwikkelaar-enschede')->assertNotFound();
    }

    public function test_the_two_pages_point_at_each_other_with_hreflang(): void
    {
        foreach (['/laravel-developer-enschede', '/nl/laravel-ontwikkelaar-enschede'] as $path) {
            $response = $this->get($path);

            $response->assertSee('<link rel="alternate" hreflang="en" href="'.route('landing.enschede').'">', false);
            $response->assertSee('<link rel="alternate" hreflang="nl" href="'.route('nl.landing.enschede').'">', false);
            $response->assertSee('<link rel="alternate" hreflang="x-default" href="'.route('landing.enschede').'">', false);
        }
    }

    public function test_the_language_toggle_switches_between_the_two_slugs(): void
    {
        $this->get('/laravel-developer-enschede')->assertSee('href="'.route('nl.landing.enschede').'"', false);
        $this->get('/nl/laravel-ontwikkelaar-enschede')->assertSee('href="'.route('landing.enschede').'"', false);
    }

    public function test_proof_cards_link_to_the_case_studies_with_copy_written_for_buyers(): void
    {
        $this->proofProjects();

        $this->get('/laravel-developer-enschede')
            ->assertSee('href="'.route('project.show', 'bluevi').'"', false)
            ->assertSee('href="'.route('project.show', 'data-exchange-portal').'"', false)
            ->assertSee('href="'.route('project.show', 'bioscape').'"', false)
            ->assertSee('Long-running work on Dutch absence-management software')
            ->assertDontSee('English outcome of BlueVi.');

        $this->get('/nl/laravel-ontwikkelaar-enschede')
            ->assertSee('href="'.route('nl.project.show', 'bluevi').'"', false)
            ->assertSee('Langlopend werk aan een Nederlandse verzuimsoftware');
    }

    public function test_an_unpublished_proof_project_is_left_out(): void
    {
        $this->proofProjects();
        Project::where('slug', 'bioscape')->update(['published' => false]);

        $this->get('/laravel-developer-enschede')
            ->assertDontSee(route('project.show', 'bioscape'), false)
            ->assertSee(route('project.show', 'bluevi'), false);
    }

    public function test_the_call_to_action_links_to_the_existing_contact_form(): void
    {
        $this->get('/laravel-developer-enschede')->assertSee('href="'.route('home').'#contact"', false);
        $this->get('/nl/laravel-ontwikkelaar-enschede')->assertSee('href="'.route('nl.home').'#contact"', false);
    }

    public function test_home_and_footer_link_to_the_landing_page(): void
    {
        $this->get('/')->assertSee('href="'.route('landing.enschede').'"', false);
        $this->get('/work')->assertSee('href="'.route('landing.enschede').'"', false);
        // Application::setLocale() writes app.locale, so Dutch requests go last.
        $this->get('/nl')->assertSee('href="'.route('nl.landing.enschede').'"', false);
        $this->get('/nl/docs')->assertSee('href="'.route('nl.landing.enschede').'"', false);
    }

    public function test_the_copy_has_no_em_dashes_in_either_language(): void
    {
        foreach (['en', 'nl'] as $locale) {
            $copy = json_encode(trans('landing', [], $locale), JSON_UNESCAPED_UNICODE);
            $this->assertIsString($copy);
            $this->assertStringNotContainsString('—', $copy);
            $this->assertStringNotContainsString('–', $copy);
            $this->assertStringNotContainsString(' -- ', $copy);
        }
    }

    public function test_the_meta_title_fits_in_sixty_characters_and_the_description_in_a_snippet(): void
    {
        foreach (['en', 'nl'] as $locale) {
            $this->assertLessThanOrEqual(60, Str::length((string) trans('landing.meta_title', [], $locale)));
            $this->assertLessThanOrEqual(160, Str::length((string) trans('landing.meta_description', [], $locale)));
        }
    }

    public function test_the_landing_meta_differs_from_the_home_meta(): void
    {
        foreach (['en', 'nl'] as $locale) {
            $migration = file_get_contents(database_path('migrations/2026_10_13_100000_update_profile_copy_for_laravel_developer_enschede.php')) ?: '';

            $this->assertStringNotContainsString("'".trans('landing.meta_title', [], $locale)."'", $migration);
            $this->assertStringNotContainsString("'".trans('landing.meta_description', [], $locale)."'", $migration);
        }
    }

    public function test_both_languages_define_the_same_landing_keys(): void
    {
        $this->assertSame(
            array_keys(trans('landing', [], 'en')),
            array_keys(trans('landing', [], 'nl')),
        );
        $this->assertCount(count(trans('landing.build_items', [], 'en')), trans('landing.build_items', [], 'nl'));
    }

    public function test_the_landing_page_json_ld_is_valid_and_typed(): void
    {
        $blocks = $this->jsonLd($this->get('/laravel-developer-enschede')->getContent() ?: '');

        $this->assertCount(3, $blocks);

        $organization = $blocks[0];
        $this->assertSame('ProfessionalService', $organization['@type']);
        $this->assertSame(route('home').'#organization', $organization['@id']);

        $graph = $blocks[1]['@graph'];
        $this->assertSame('Service', $graph[0]['@type']);
        $this->assertSame('WebPage', $graph[1]['@type']);
        $this->assertSame($graph[0]['@id'], $graph[1]['about']['@id']);
        $this->assertSame($organization['@id'], $graph[0]['provider']['@id']);
        $this->assertSame(
            ['Enschede', 'Hengelo', 'Almelo', 'Twente', 'Netherlands', 'Belgium'],
            array_column($organization['areaServed'], 'name'),
        );
        $this->assertSame(
            array_column($organization['areaServed'], '@id'),
            array_column($graph[0]['areaServed'], '@id'),
        );
        $this->assertArrayNotHasKey('name', $graph[0]['areaServed'][0]);
        $this->assertCount(6, $graph[0]['hasOfferCatalog']['itemListElement']);
        $this->assertSame('BreadcrumbList', $blocks[2]['@type']);
    }

    public function test_the_business_node_is_defined_once_per_page_with_the_same_id_on_home_and_landing(): void
    {
        $ids = [];

        foreach (['/', '/laravel-developer-enschede'] as $path) {
            $services = array_values(array_filter(
                $this->jsonLd($this->get($path)->getContent() ?: ''),
                fn (array $block): bool => ($block['@type'] ?? null) === 'ProfessionalService',
            ));

            $this->assertCount(1, $services);
            $this->assertContains('Twente', array_column($services[0]['areaServed'], 'name'));
            $ids[] = $services[0]['@id'];
        }

        $this->assertSame($ids[0], $ids[1]);
    }

    public function test_the_dutch_landing_page_json_ld_declares_the_dutch_language(): void
    {
        $blocks = $this->jsonLd($this->get('/nl/laravel-ontwikkelaar-enschede')->getContent() ?: '');

        $this->assertSame('nl', $blocks[1]['@graph'][1]['inLanguage']);
        $this->assertSame(route('nl.landing.enschede'), $blocks[1]['@graph'][0]['url']);
    }

    public function test_the_home_person_offers_point_at_the_business_for_the_service_area(): void
    {
        $html = $this->get('/')->getContent() ?: '';
        $person = $this->jsonLd($html)[0];
        $this->assertSame(route('home').'#person', $person['@id']);

        $this->assertSame('Person', $person['@type']);
        $this->assertContains('Laravel', $person['knowsAbout']);

        foreach ($person['hasOfferCatalog']['itemListElement'] as $offer) {
            $this->assertSame('Offer', $offer['@type']);
            $this->assertSame(route('home').'#organization', $offer['offeredBy']['@id']);
            $this->assertArrayNotHasKey('areaServed', $offer);
            $this->assertArrayNotHasKey('areaServed', $offer['itemOffered']);
        }

        $this->assertSame(1, substr_count($html, '"name": "Hengelo"'));
    }
}
