<?php

namespace Tests\Feature;

use App\Http\Controllers\LandingController;
use App\Models\Project;
use App\Support\LandingPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_ai_note_appears_once_on_every_landing_page_except_linux(): void
    {
        foreach (LandingPages::keys() as $key) {
            $html = $this->get(route('landing.'.$key))->getContent() ?: '';

            $this->assertSame($key === 'linux' ? 0 : 1, substr_count($html, '<div class="ai-note">'), $key);
        }

        foreach (['landing.enschede', 'landing.remote', 'home'] as $route) {
            $this->assertSame(1, substr_count($this->get(route($route))->getContent() ?: '', '<div class="ai-note">'), $route);
        }
    }

    public function test_the_dutch_linux_page_has_no_ai_note_either(): void
    {
        $this->get(route('nl.landing.linux'))->assertOk()->assertDontSee('<div class="ai-note">', false);
    }

    public function test_enschede_and_remote_case_cards_reuse_the_agencies_copy(): void
    {
        foreach (LandingController::PROOF_SLUGS as $i => $slug) {
            Project::create([
                'name' => 'Name '.$slug,
                'slug' => $slug,
                'client_name' => 'Client '.$i,
                'outcome' => 'Outcome with verzuim and arbo jargon '.$i,
                'published' => true,
                'sort_order' => $i,
            ]);
        }

        foreach (['/laravel-developer-enschede', '/laravel-developer-remote'] as $url) {
            $response = $this->get($url);
            $response->assertSee(__('pages/agencies.proof_items.bluevi.body'));
            $response->assertSee(__('pages/agencies.proof_items.portal.body'));
            $response->assertSee(__('pages/agencies.proof_items.bioscape.body'));
            $response->assertDontSee('Outcome with verzuim');
        }

        $this->get('/nl/laravel-ontwikkelaar-enschede')
            ->assertSee('Langlopend werk aan een Nederlandse verzuimsoftware');
    }

    public function test_the_copy_dates_were_bumped_for_this_change(): void
    {
        $this->assertSame('2026-12-08', LandingController::COPY_UPDATED_AT);
        $this->assertSame('2026-12-08', LandingController::REMOTE_COPY_UPDATED_AT);
        $this->assertSame('2026-12-08', LandingPages::COPY_UPDATED_AT);
    }
}
