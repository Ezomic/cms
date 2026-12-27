<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * CMS-167: the draft of the case study about a client's re-integration
 * platform. Every statement comes from that platform's three repositories
 * (code, manifests, documents and commit history) as read on 2026-12-27, and
 * was checked against them a second time: sentences that said more than the
 * repositories show were reworded. The client and its product are not named,
 * here or anywhere on the site. The draft is unpublished: the owner corrects
 * it, adds the outcome and publishes it from the admin.
 */
class ReintegrationPlatformProjectSeeder extends Seeder
{
    public const SLUG = 'reintegration-platform';

    /**
     * Creates the draft once. A row with this slug is never overwritten, also
     * not a trashed one, so edits made in the admin survive a second run.
     */
    public function run(): void
    {
        if (Project::withTrashed()->where('slug', self::SLUG)->exists()) {
            return;
        }

        Project::create([
            'slug' => self::SLUG,
            'client_name' => 'Dutch re-integration platform',
            'year' => '2026',
            'tags' => 'Laravel, PHP, React, TypeScript, Inertia.js, PostgreSQL, PWA',
            'published' => false,
            'featured' => false,
            'sort_order' => (int) Project::withTrashed()->max('sort_order') + 1,
            ...$this->copy(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function copy(): array
    {
        return [
            'name' => 'Re-integration platform',
            'meta_title' => 'Re-integration platform: multi-tenant Laravel with React',
            'meta_description' => 'A multi-tenant Laravel and React platform for re-integration coaches, with portals for employers and service providers and a web app for candidates.',
            'description' => 'A platform for re-integration coaches in the Netherlands, with portals for employers and other service providers, a back office for the operator and a web app for candidates. I build it as the only developer, with AI coding agents, in small pull requests that are reviewed before they are merged.',
            'outcome' => 'Between 6 and 27 December 2026 the platform went from empty repositories to three applications with more than 10,000 automated tests, running on a test server. It is not live for customers yet.',
            'body' => $this->bodyEn(),
            'meta_title_nl' => 'Re-integratieplatform: multi-tenant Laravel met React',
            'meta_description_nl' => 'Een multi-tenant platform in Laravel en React voor re-integratiecoaches, met portalen voor werkgevers en ketenpartners en een webapp voor kandidaten.',
            'description_nl' => 'Een platform voor re-integratiecoaches in Nederland, met portalen voor werkgevers en ketenpartners, een backoffice voor de beheerder van het platform en een webapp voor kandidaten. Ik bouw het als enige developer, met AI-codeeragents, in kleine pull requests die worden beoordeeld voordat ze worden samengevoegd.',
            'outcome_nl' => 'Tussen 6 en 27 december 2026 ging het platform van lege repositories naar drie applicaties met meer dan 10.000 geautomatiseerde tests, die op een testserver draaien. Het is nog niet live voor klanten.',
            'body_nl' => $this->bodyNl(),
        ];
    }

    private function bodyEn(): string
    {
        return <<<'HTML'
        <h2>The challenge</h2>
        <p>The client is building a platform for re-integration coaches in the Netherlands. A coach keeps a candidate's file in it, plans the trajectory back to work, and brings in employers and other service providers. The data of each customer organisation has to stay strictly apart from the others. And because the data is about people, who may see what, and with whose consent, is part of the product itself.</p>
        <p>An earlier Laravel version had grown through changes that were too large to review. In December 2026 the build started again in new repositories, in small pull requests that are reviewed before they are merged.</p>
        <h2>My role</h2>
        <p>I work on this as a freelancer and I am the only developer. I build with AI coding agents: an agent picks up a work item and opens a pull request, and I review the pull requests before they are merged.</p>
        <h2>How it is built</h2>
        <p>Tests come first. For feature work, the first commit of a pull request holds only the failing tests, so the reviewer reads what will be built before any code. A second agent reviews the change, and then I do. Decisions are written down as they are made: the two Laravel repositories together hold more than 400 decision records.</p>
        <h2>What I built</h2>
        <ul>
            <li>Three applications. The customer application holds the portal for coaches, a portal for employers, a portal for other service providers and the API. The back office is for the operator of the platform. The candidate app is a web app that installs on a phone.</li>
            <li>Separation per customer: each customer organisation has its own database with its own database user, its own queue in Redis and its own storage bucket. The host name decides which customer a request belongs to.</li>
            <li>Case work for coaches and team leads: inviting candidates, their case files, trajectories with phases and steps, goals, appointments and the people involved.</li>
            <li>Sharing with consent: a coach proposes a candidate to an employer for a workplace, or asks a service provider for support. Consent is recorded for each share and can be withdrawn. Shared data is removed automatically: after a set period, or at once when consent is withdrawn.</li>
            <li>For the candidate: accepting an invitation, the planning for the week, the trajectory with its goals, and a screen that shows which data was shared with whom.</li>
            <li>For the operator: creating a customer step by step, setting up its separate environment, single sign-on per customer (Microsoft Entra, Google or another OpenID Connect provider) and approval by a second person for sensitive changes.</li>
            <li>Audit logs that can only be added to. The database itself refuses changes and deletions; only sign-in records older than twelve months may be removed.</li>
            <li>Occupations, skills and tasks from CompetentNL for workplace offers, and an import and search of the ESCO catalogue.</li>
            <li>AI inside the product under strict rules. It may order and summarise the tasks of a workplace offer and suggest a category for a company. The rule is that no personal data goes to it, and architecture tests limit which classes may call the AI service.</li>
            <li>Sign-in with a password and PIN, a passkey, or the customer's own identity provider.</li>
            <li>Automated checks: more than 10,000 Pest tests in the two Laravel applications, about 2,000 of them in a real browser with Playwright, component tests for the candidate app, and PHPStan at its strictest level.</li>
        </ul>
        <h2>Where it stands</h2>
        <p>In December 2026 the platform runs on a test server. It is not in production yet.</p>
        HTML;
    }

    private function bodyNl(): string
    {
        return <<<'HTML'
        <h2>De uitdaging</h2>
        <p>De opdrachtgever bouwt een platform voor re-integratiecoaches in Nederland. Een coach houdt er het dossier van een kandidaat in bij, plant het traject terug naar werk en betrekt er werkgevers en ketenpartners bij. De gegevens van elke klantorganisatie moeten strikt gescheiden blijven van die van de andere. En omdat de gegevens over mensen gaan, is wie wat mag zien, en met wiens toestemming, onderdeel van het product zelf.</p>
        <p>Een eerdere Laravel-versie was gegroeid met wijzigingen die te groot waren om te beoordelen. In december 2026 is de bouw opnieuw begonnen in nieuwe repositories, in kleine pull requests die worden beoordeeld voordat ze worden samengevoegd.</p>
        <h2>Mijn rol</h2>
        <p>Ik werk hieraan als freelancer en ben de enige developer. Ik bouw met AI-codeeragents: een agent pakt een werkitem op en opent een pull request, en ik beoordeel de pull requests voordat ze worden samengevoegd.</p>
        <h2>Hoe het wordt gebouwd</h2>
        <p>De tests komen eerst. Bij featurewerk bevat de eerste commit van een pull request alleen de falende tests, zodat de beoordelaar leest wat er gebouwd wordt voordat er code is. Een tweede agent beoordeelt de wijziging, en daarna doe ik dat. Beslissingen worden vastgelegd op het moment dat ze worden genomen: de twee Laravel-repositories bevatten samen meer dan 400 beslisdocumenten.</p>
        <h2>Wat ik heb gebouwd</h2>
        <ul>
            <li>Drie applicaties. De klantapplicatie bevat het portaal voor coaches, een portaal voor werkgevers, een portaal voor ketenpartners en de API. De backoffice is voor de beheerder van het platform. De kandidaten-app is een webapp die je op een telefoon installeert.</li>
            <li>Scheiding per klant: elke klantorganisatie heeft een eigen database met een eigen databasegebruiker, een eigen wachtrij in Redis en een eigen opslagbucket. De hostnaam bepaalt bij welke klant een verzoek hoort.</li>
            <li>Het werk van coaches en teamleiders: kandidaten uitnodigen, hun dossiers, trajecten met fasen en stappen, doelen, afspraken en de betrokken personen.</li>
            <li>Delen met toestemming: een coach stelt een kandidaat voor aan een werkgever voor een werkplek, of vraagt een ketenpartner om ondersteuning. Toestemming wordt per deling vastgelegd en kan worden ingetrokken. Gedeelde gegevens worden automatisch verwijderd: na een vaste termijn, of direct als de toestemming wordt ingetrokken.</li>
            <li>Voor de kandidaat: een uitnodiging accepteren, de planning van de week, het traject met de doelen, en een scherm dat laat zien welke gegevens met wie zijn gedeeld.</li>
            <li>Voor de beheerder van het platform: een klant stap voor stap aanmaken, de eigen omgeving van die klant inrichten, single sign-on per klant (Microsoft Entra, Google of een andere OpenID Connect-provider) en goedkeuring door een tweede persoon bij gevoelige wijzigingen.</li>
            <li>Auditlogs waar alleen aan kan worden toegevoegd. De database zelf weigert wijzigingen en verwijderingen; alleen inlogregels ouder dan twaalf maanden mogen worden verwijderd.</li>
            <li>Beroepen, vaardigheden en taken uit CompetentNL voor het werkplekaanbod, en een import van en zoekfunctie op de ESCO-catalogus.</li>
            <li>AI in het product onder strikte regels. Het mag de taken van een werkplekaanbod ordenen en samenvatten en een categorie voor een bedrijf voorstellen. De regel is dat er geen persoonsgegevens naartoe gaan, en architectuurtests beperken welke classes de AI-dienst mogen aanroepen.</li>
            <li>Inloggen met een wachtwoord en pincode, een passkey of de eigen identiteitsprovider van de klant.</li>
            <li>Geautomatiseerde controles: meer dan 10.000 Pest-tests in de twee Laravel-applicaties, waarvan ruim 2.000 in een echte browser met Playwright, componenttests voor de kandidaten-app en PHPStan op het strengste niveau.</li>
        </ul>
        <h2>Waar het staat</h2>
        <p>In december 2026 draait het platform op een testserver. Het is nog niet in productie.</p>
        HTML;
    }
}
