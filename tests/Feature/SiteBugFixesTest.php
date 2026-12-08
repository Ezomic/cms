<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteBugFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_case_study_info_row_is_labelled_client_and_year_in_each_locale(): void
    {
        Project::create(['name' => 'Acme', 'client_name' => 'Acme BV', 'year' => '2025', 'published' => true, 'body' => '<p>x</p>', 'sort_order' => 0]);

        $en = $this->get('/work/acme');
        $en->assertSee('<dt>Client</dt>', false);
        $en->assertSee('<dt>Year</dt>', false);
        $en->assertDontSee('<dt>Case studies</dt>', false);

        $nl = $this->get('/nl/work/acme');
        $nl->assertSee('<dt>Klant</dt>', false);
        $nl->assertSee('<dt>Jaar</dt>', false);
        $nl->assertDontSee('<dt>Year</dt>', false);
    }

    public function test_index_php_redirects_permanently_to_the_clean_url(): void
    {
        $this->get('/index.php')->assertMovedPermanently()->assertRedirect('http://localhost/');
        $this->get('/index.php/work')->assertMovedPermanently()->assertRedirect('http://localhost/work');
        $this->get('/index.php?ref=x')->assertMovedPermanently()->assertRedirect('http://localhost/?ref=x');
    }

    public function test_a_path_that_only_starts_with_index_php_is_not_redirected(): void
    {
        $this->get('/index.phpx')->assertNotFound();
    }

    public function test_security_headers_are_sent_once_each(): void
    {
        $response = $this->get('/');

        $this->assertSame(['DENY'], $response->headers->all('x-frame-options'));
        $this->assertSame(['nosniff'], $response->headers->all('x-content-type-options'));
    }

    public function test_the_ai_note_reads_as_one_grammatical_sentence(): void
    {
        $this->get('/')->assertSee('was live on day one, with login by emailed code and data import and export.');
    }

    public function test_the_day_rate_line_on_docs_links_to_the_contact_form(): void
    {
        $this->get('/docs')->assertSee('Rate on request: <a href="http://localhost#contact">', false);
        $this->get('/nl/docs')->assertSee('Tarief op aanvraag: <a href="http://localhost/nl#contact">', false);
    }

    public function test_dutch_budget_options_are_written_out_in_dutch(): void
    {
        $this->get('/nl')->assertSee('tot € 5.000')->assertDontSee('>&lt; €5k<', false);
    }
}
